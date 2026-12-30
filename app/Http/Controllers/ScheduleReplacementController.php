<?php

namespace App\Http\Controllers;

use App\Models\Crane;
use App\Models\Part;
use App\Models\Warehouse;
use App\Models\ScheduleReplacement;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ScheduleReplacementInventoryPostingService;
use App\Services\ScheduleReplacementService;
use App\Services\ScheduleReplacementWorkflowService;
use App\Models\ScheduleReplacementItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScheduleReplacementController extends Controller
{
    public function __construct(
        private ScheduleReplacementService $replacementService,
        private ScheduleReplacementWorkflowService $workflowService,
        private ScheduleReplacementInventoryPostingService $inventoryPostingService,
    ) {}

    /*
    | Index
    */

    public function index(Request $request)
    {
        $query = ScheduleReplacement::query()
            ->with([
                'vehicle',
                'crane',
                'performedBy',
                'reviewedBy',
            ]);

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('schedule_replacement_no', 'like', "%{$search}%")
                    ->orWhere('general_notes', 'like', "%{$search}%")
                    ->orWhereHas('performedBy', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('asset_type')) {
            $query->where('asset_type', $request->asset_type);
        }

        $scheduleReplacements = $query
            ->latest('performed_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view(
                'schedule-replacements.partials.table',
                compact('scheduleReplacements')
            );
        }

        return view(
            'schedule-replacements.index',
            compact('scheduleReplacements')
        );
    }

    /*
    | Create
    */

    public function create(Request $request)
    {
        $vehicles = Vehicle::query()
            ->orderBy('vehicle_code')
            ->get();

        $parts = Part::query()
            ->orderBy('name')
            ->get();

        $warehouses = Warehouse::query()
            ->orderBy('name')
            ->get();

        $assetId = $request->query('asset_id');

        $asset = null;
        $checklistItems = collect();

        if ($assetId) {
            $asset = Vehicle::query()->find($assetId);

            if (! $asset) {
                return redirect()
                    ->route('schedule-replacements.create')
                    ->withErrors([
                        'asset_id' => 'Please select a valid vehicle.',
                    ]);
            }

            $checklistItems = ScheduleReplacementItem::query()
                ->where('asset_type', ScheduleReplacement::ASSET_TYPE_VEHICLE)
                ->whereNull('crane_type')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name']);
        }

        $oldResults = old('results', []);

        return view('schedule-replacements.create', compact(
            'vehicles',
            'asset',
            'assetId',
            'checklistItems',
            'parts',
            'warehouses',
            'oldResults',
        ));
    }

    /*
    | Store
    */

    public function store(Request $request)
    {
        $data = $this->validateReplacement($request, creating: true);

        $asset = $this->resolveAsset($data);

        $replacement = $this->replacementService->create(
            $asset,
            $request->user(),
            $data
        );

        return redirect()
            ->route('schedule-replacements.show', $replacement)
            ->with('success', 'Schedule Replacement created successfully.');
    }

    /*
    | Show
    */

    public function show(ScheduleReplacement $scheduleReplacement)
    {
        $scheduleReplacement->load([
            'inspection',
            'vehicle',
            'crane',
            'performedBy',
            'reviewedBy',
            'results.item',
            'results.parts.part',
            'results.parts.warehouse',
            'inventoryTransactions.items',
        ]);

        return view(
            'schedule-replacements.show',
            compact('scheduleReplacement')
        );
    }

    /*
    | Edit
    */

    public function edit(ScheduleReplacement $scheduleReplacement)
    {
        $this->authorizeEdit($scheduleReplacement, request()->user());

        abort_unless($scheduleReplacement->isEditable(), 403);

        $scheduleReplacement->load([
            'vehicle',
            'crane',
            'results.item',
            'results.parts.part',
            'results.parts.warehouse',
        ]);

        $asset = $scheduleReplacement->vehicle ?? $scheduleReplacement->crane;

        $editResults = $scheduleReplacement->results
            ->mapWithKeys(function ($result) {
                return [
                    (string) $result->id => [
                        'id' => $result->id,
                        'item_id' => $result->schedule_replacement_item_id,
                        'name' => $result->item_name_snapshot,
                        'is_completed' => (bool) $result->is_completed,
                        'other' => $result->other ?? '',

                        'parts' => $result->parts->map(function ($part) {
                            return [
                                'id' => $part->id,
                                'is_customer_part' => (bool) $part->is_customer_part,
                                'part_id' => $part->part_id,
                                'warehouse_id' => $part->warehouse_id,
                                'part_code' => $part->part_code_snapshot,
                                'part_name' => $part->part_name_snapshot,
                                'warehouse_name' => $part->warehouse_name_snapshot,
                                'quantity' => $part->quantity,
                            ];
                        })->values()->all(),
                    ],
                ];
            })->all();

        $vehicles = Vehicle::query()->get();

        $cranes = Crane::query()->get();

        $checklistItems = collect();

        $parts = Part::query()->get();

        $warehouses = Warehouse::query()->get();

        return view('schedule-replacements.edit', compact(
            'scheduleReplacement',
            'vehicles',
            'cranes',
            'checklistItems',
            'parts',
            'warehouses',
            'editResults',
            'asset'
        ));
    }

    /*
    | Update
    */

    public function update(
        Request $request,
        ScheduleReplacement $scheduleReplacement
    ) {
        $this->authorizeEdit($scheduleReplacement, request()->user());

        abort_unless($scheduleReplacement->isEditable(), 403);

        $data = $this->validateReplacement($request);

        $replacement = $this->replacementService->update(
            $scheduleReplacement,
            $data
        );

        return redirect()
            ->route('schedule-replacements.show', $replacement)
            ->with('success', 'Schedule Replacement updated successfully.');
    }

    /*
    | Submit
    */

    public function submit(
        ScheduleReplacement $scheduleReplacement,
        Request $request
    ) {
        $replacement = $this->workflowService->submit(
            $scheduleReplacement,
            $request->user()
        );

        return redirect()
            ->route('schedule-replacements.show', $replacement)
            ->with('success', 'Schedule Replacement submitted for review.');
    }

    /*
    | Review
    */

    public function review(
        Request $request,
        ScheduleReplacement $scheduleReplacement
    ) {
        $data = $request->validate([
            'decision' => [
                'required',
                Rule::in(['approve', 'return']),
            ],
            'review_notes' => [
                'nullable',
                'string',
                'max:5000',
                Rule::requiredIf(
                    fn() => $request->input('decision') === 'return'
                ),
            ],
        ]);

        $replacement = $this->workflowService->review(
            $scheduleReplacement,
            $request->user(),
            $data['decision'],
            $data['review_notes'] ?? null
        );

        return redirect()
            ->route('schedule-replacements.show', $replacement)
            ->with(
                'success',
                $data['decision'] === 'approve'
                    ? 'Schedule Replacement approved successfully.'
                    : 'Schedule Replacement returned successfully.'
            );
    }

    /*
    | Post Inventory
    */

    public function postInventory(
        ScheduleReplacement $scheduleReplacement,
        Request $request
    ) {
        $replacement = $this->inventoryPostingService->post(
            $scheduleReplacement,
            $request->user()
        );

        return redirect()
            ->route('schedule-replacements.show', $replacement)
            ->with('success', 'Schedule Replacement inventory posted successfully.');
    }

    /*
    | Validation
    */

    private function validateReplacement(
        Request $request,
        bool $creating = false
    ): array {
        $rules = [
            'performed_at' => [
                'required',
                'date',
            ],

            'general_notes' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'results' => [
                'required',
                'array',
                'min:1',
            ],

            'results.*.is_completed' => [
                'required',
                'boolean',
            ],

            'results.*.other' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'results.*.parts' => [
                'nullable',
                'array',
            ],

            'results.*.parts.*.is_customer_part' => [
                'required',
                'boolean',
            ],

            'results.*.parts.*.part_id' => [
                'nullable',
                'integer',
                'exists:parts,id',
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

            'results.*.parts.*.warehouse_id' => [
                'nullable',
                'integer',
                'exists:warehouses,id',
            ],

            'results.*.parts.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],
        ];

        if ($creating) {
            $rules = array_merge($rules, [
                'asset_type' => [
                    'required',
                    Rule::in([
                        ScheduleReplacement::ASSET_TYPE_VEHICLE,
                        ScheduleReplacement::ASSET_TYPE_CRANE,
                    ]),
                ],

                'vehicle_id' => [
                    'nullable',
                    'required_if:asset_type,vehicle',
                    'exists:vehicles,id',
                ],

                'crane_id' => [
                    'nullable',
                    'required_if:asset_type,crane',
                    'exists:cranes,id',
                ],
            ]);
        }

        $data = $request->validate($rules);

        if ($creating) {
            $hasVehicle = !empty($data['vehicle_id']);
            $hasCrane = !empty($data['crane_id']);

            if ($hasVehicle === $hasCrane) {
                throw ValidationException::withMessages([
                    'asset_type' => 'Select exactly one vehicle or crane.',
                ]);
            }
        }

        return $data;
    }

    /*
    | Resolve Asset
    */

    private function resolveAsset(array $data): Vehicle|Crane
    {
        return match ($data['asset_type']) {
            ScheduleReplacement::ASSET_TYPE_VEHICLE =>
            Vehicle::query()->findOrFail($data['vehicle_id']),

            ScheduleReplacement::ASSET_TYPE_CRANE =>
            Crane::query()->findOrFail($data['crane_id']),

            default => throw ValidationException::withMessages([
                'asset_type' => 'Invalid asset type.',
            ]),
        };
    }

    private function authorizeEdit(
        ScheduleReplacement $replacement,
        User $user
    ): void {
        if (
            (int) $replacement->performed_by !== (int) $user->id
            && $user->role?->value !== 'admin'
        ) {
            abort(403, 'You are not allowed to edit this Schedule Replacement.');
        }
    }
}
