<?php

namespace App\Http\Controllers;

use App\Models\AfterInspection;
use App\Models\Crane;
use App\Models\Part;
use App\Models\Vehicle;
use App\Models\Warehouse;
use App\Services\AfterInspectionService;
use App\Services\AfterInspectionWorkflowService;
use App\Services\AfterInspectionInventoryPostingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AfterInspectionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'in:draft,in_progress,submitted,returned,approved',
            ],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        /*
        | Base Query - Vehicle After Inspections Only
        */

        $query = AfterInspection::query()
            ->where('asset_type', 'vehicle')
            ->with([
                'vehicle',
                'performer',
                'reviewer',
            ]);

        /*
        | Search
        */

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('after_inspection_no', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                        $vehicleQuery->where(function ($assetQuery) use ($search) {
                            $assetQuery
                                ->where('vehicle_code', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%")
                                ->orWhere('registration_number', 'like', "%{$search}%");
                        });
                    });
            });
        }

        /*
        | Status Filter
        */

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        /*
        | Date Filters
        */

        if (!empty($filters['date_from'])) {
            $query->whereDate('performed_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('performed_at', '<=', $filters['date_to']);
        }

        /*
        | Results and Pagination
        */

        $afterInspections = $query
            ->orderByDesc('performed_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        /* Normalize Filter Values for Blade */

        $filters = [
            'search' => $filters['search'] ?? '',
            'status' => $filters['status'] ?? '',
            'date_from' => $filters['date_from'] ?? '',
            'date_to' => $filters['date_to'] ?? '',
        ];

        return view('after-inspections.index', compact(
            'afterInspections',
            'filters'
        ));
    }
    public function create(Request $request, AfterInspectionService $service)
    {
        $vehicles = Vehicle::orderBy('vehicle_code')->get();

        $asset = null;
        $assetId = $request->input('asset_id');
        $assetType = 'vehicle';
        $checklistItems = collect();

        if ($assetId) {
            $asset = Vehicle::findOrFail($assetId);

            $checklistItems = $service->getChecklistItems($asset);
        }

        $parts = Part::orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get();

        return view('after-inspections.create', compact(
            'vehicles',
            'asset',
            'assetId',
            'assetType',
            'checklistItems',
            'parts',
            'warehouses'
        ));
    }

    public function store(
        Request $request,
        AfterInspectionService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'asset_type' => ['required', 'in:vehicle,crane'],
            'asset_id' => ['required', 'integer', 'min:1'],
            'performed_at' => ['required', 'date'],
            'general_notes' => ['nullable', 'string', 'max:5000'],

            'results' => ['required', 'array'],
            'results.*.is_completed' => ['required', 'boolean'],
            'results.*.other' => ['nullable', 'string', 'max:2000'],

            'results.*.parts' => ['nullable', 'array'],
            'results.*.parts.*.is_customer_part' => [
                'required',
                'boolean',
            ],
            'results.*.parts.*.part_id' => [
                'nullable',
                'integer',
                'exists:parts,id',
            ],
            'results.*.parts.*.warehouse_id' => [
                'nullable',
                'integer',
                'exists:warehouses,id',
            ],
            'results.*.parts.*.part_code' => [
                'nullable',
                'string',
                'max:50',
            ],
            'results.*.parts.*.part_name' => [
                'nullable',
                'string',
                'max:150',
            ],
            'results.*.parts.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'results.*.attachment_token' => [
                'required',
                'uuid',
            ],
        ]);

        $asset = $validated['asset_type'] === 'vehicle'
            ? Vehicle::findOrFail($validated['asset_id'])
            : Crane::findOrFail($validated['asset_id']);

        $afterInspection = $service->create(
            $asset,
            $request->user(),
            $validated
        );

        return redirect()
            ->route('after-inspections.show', $afterInspection)
            ->with(
                'success',
                "After Inspection {$afterInspection->after_inspection_no} created successfully."
            );
    }

    public function show(AfterInspection $afterInspection): View
    {
        $afterInspection->load([
            'vehicle',
            'crane',
            'performer',
            'reviewer',
            'results.parts',
            'inventoryTransactions',
            'results.attachments',
            'results.attachments.uploader',
        ]);

        return view('after-inspections.show', compact('afterInspection'));
    }

    public function edit(AfterInspection $afterInspection): View
    {
        $afterInspection->load([
            'vehicle',
            'performer',
            'results.parts',
            'results.attachments',
        ]);

        $parts = Part::query()
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::query()
            ->orderBy('name')
            ->get();

        return view('after-inspections.edit', compact(
            'afterInspection',
            'parts',
            'warehouses'
        ));
    }
    public function update(
        Request $request,
        AfterInspection $afterInspection,
        AfterInspectionService $service
    ): RedirectResponse {
        abort_unless($afterInspection->isEditable(), 403);

        $validated = $request->validate([
            'performed_at' => ['required', 'date'],
            'general_notes' => ['nullable', 'string', 'max:5000'],

            'results' => ['required', 'array'],
            'results.*.is_completed' => ['required', 'boolean'],
            'results.*.other' => ['nullable', 'string', 'max:2000'],

            'results.*.parts' => ['nullable', 'array'],
            'results.*.parts.*.is_customer_part' => [
                'required',
                'boolean',
            ],
            'results.*.parts.*.part_id' => [
                'nullable',
                'integer',
                'exists:parts,id',
            ],
            'results.*.parts.*.warehouse_id' => [
                'nullable',
                'integer',
                'exists:warehouses,id',
            ],
            'results.*.parts.*.part_code' => [
                'nullable',
                'string',
                'max:50',
            ],
            'results.*.parts.*.part_name' => [
                'nullable',
                'string',
                'max:150',
            ],
            'results.*.parts.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'results.*.attachment_token' => [
                'required',
                'uuid',
            ],
        ]);

        $afterInspection = $service->update(
            $afterInspection,
            $request->user(),
            $validated
        );

        return redirect()
            ->route('after-inspections.show', $afterInspection)
            ->with(
                'success',
                "After Inspection {$afterInspection->after_inspection_no} updated successfully."
            );
    }

    /**
     * Submit an After Inspection for admin review.
     */
    public function submit(
        Request $request,
        AfterInspection $afterInspection,
        AfterInspectionWorkflowService $workflowService
    ): RedirectResponse {
        $workflowService->submit(
            $afterInspection,
            $request->user()
        );

        return redirect()
            ->route('after-inspections.show', $afterInspection)
            ->with('success', 'After Inspection submitted successfully for review.');
    }

    /**
     * Admin review: approve or return an After Inspection.
     */
    public function review(
        Request $request,
        AfterInspection $afterInspection,
        AfterInspectionWorkflowService $workflowService
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => [
                'required',
                'in:approve,return',
            ],
            'review_notes' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:decision,return',
            ],
        ]);

        $workflowService->review(
            $afterInspection,
            $request->user(),
            $validated['decision'],
            $validated['review_notes'] ?? null
        );

        $message = $validated['decision'] === 'approve'
            ? 'After Inspection approved successfully.'
            : 'After Inspection returned for correction.';

        return redirect()
            ->route('after-inspections.show', $afterInspection)
            ->with('success', $message);
    }

    public function postInventory(
        Request $request,
        AfterInspection $afterInspection,
        AfterInspectionInventoryPostingService $postingService
    ): RedirectResponse {
        $postingService->post(
            $afterInspection,
            $request->user()
        );

        return redirect()
            ->route('after-inspections.show', $afterInspection)
            ->with('success', 'After Inspection inventory posted successfully.');
    }
}
