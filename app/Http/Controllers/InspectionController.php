<?php

namespace App\Http\Controllers;

use App\Enums\InspectionDecision;
use App\Http\Requests\ReviewInspectionRequest;
use App\Http\Requests\StoreInspectionRequest;
use App\Http\Requests\UpdateInspectionRequest;
use App\Models\AssetDefect;
use App\Models\DefectType;
use App\Models\Inspection;
use App\Models\Vehicle;
use App\Services\InspectionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Enums\InspectionStatus;
use App\Enums\InspectionType;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

class InspectionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly InspectionService $inspectionService
    ) {
    }


    public function index(Request $request): View
    {
        $this->authorize('viewAny', Inspection::class);

        $query = Inspection::query()
            ->with(['vehicle', 'inspector'])
            ->withCount('findings');

        $search = $request->string('search')->trim()->toString();
        $status = $request->input('status');
        $inspectionType = $request->input('inspection_type');
        $from = $request->input('from');
        $to = $request->input('to');
        $inspectorId = $request->input('inspector_id');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('inspection_no', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                        $vehicleQuery->where('vehicle_code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($inspectionType) {
            $query->where('inspection_type', $inspectionType);
        }

        if ($from) {
            $query->whereDate('inspection_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('inspection_date', '<=', $to);
        }

        if ($inspectorId) {
            $query->where('inspected_by', $inspectorId);
        }

        $inspections = $query
            ->latest('inspection_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Summary cards use global counts, not filtered table counts.
        $summary = [
            'total' => Inspection::count(),
            'draft' => Inspection::where('status', InspectionStatus::Draft->value)->count(),
            'submitted' => Inspection::where('status', InspectionStatus::Submitted->value)->count(),
            'returned' => Inspection::where('status', InspectionStatus::Returned->value)->count(),
            'maintenance_required' => Inspection::where(
                'status',
                InspectionStatus::MaintenanceRequired->value
            )->count(),
        ];

        $inspectionTypes = InspectionType::cases();
        $statuses = InspectionStatus::cases();

        $inspectors = User::query()
            ->whereHas('inspections')
            ->orderBy('name')
            ->get(['id', 'name']);

        $filters = compact(
            'search',
            'status',
            'inspectionType',
            'from',
            'to',
            'inspectorId'
        );

        // Return only the table when the browser requests AJAX.
        if ($request->ajax()) {
            return view('inspections.partials.table', compact(
                'inspections'
            ));
        }

        return view('inspections.index', compact(
            'inspections',
            'summary',
            'inspectionTypes',
            'statuses',
            'inspectors',
            'filters'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Inspection::class);

        $vehicles = Vehicle::query()
            ->orderBy('vehicle_code')
            ->get();

        $defectTypes = DefectType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inspections.create', compact(
            'vehicles',
            'defectTypes'
        ));
    }

    public function store(StoreInspectionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $this->validateFindingPhotoCounts(
            new Inspection(),
            $validated['findings'] ?? []
        );

        $inspection = $this->inspectionService->createDraft(
            $validated,
            $request->user()
        );

        $newFindingIds = $inspection->findings()
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->storeFindingPhotos(
            $inspection,
            $validated['findings'] ?? [],
            $request->user()->id,
            $newFindingIds
        );

        if ($request->boolean('submit_for_review')) {
            $this->authorize('submit', $inspection);

            $inspection = $this->inspectionService->submit($inspection);
        }

        return redirect()
            ->route('inspections.show', $inspection)
            ->with(
                'success',
                $request->boolean('submit_for_review')
                ? 'Inspection submitted for review successfully.'
                : 'Inspection draft saved successfully.'
            );
    }

    public function update(
        UpdateInspectionRequest $request,
        Inspection $inspection
    ): RedirectResponse {
        $validated = $request->validated();

        $this->validateFindingPhotoCounts(
            $inspection,
            $validated['findings'] ?? [],
            true
        );

        $previousFindingIds = $inspection->findings()
            ->pluck('id')
            ->all();

        $inspection = $this->inspectionService->updateDraft(
            $inspection,
            $validated,
            $request->user()
        );

        $newFindingIds = $inspection->findings()
            ->whereNotIn('id', $previousFindingIds)
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $this->storeFindingPhotos(
            $inspection,
            $validated['findings'] ?? [],
            $request->user()->id,
            $newFindingIds
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection draft updated successfully.');
    }

    public function show(Inspection $inspection): View
    {
        $this->authorize('view', $inspection);

        $inspection->load([
            'vehicle',
            'inspector',
            'findings.defectType',
            'findings.assetDefect',
            'findings.previousDefect',
            'findings.attachments.uploader',
            'reviews.reviewer',
            'maintenanceRecord',
        ]);

        return view('inspections.show', compact('inspection'));
    }

    public function edit(Inspection $inspection): View
    {
        $this->authorize('update', $inspection);

        $inspection->load([
            'vehicle',
            'findings.defectType',
            'findings.assetDefect',
            'findings.previousDefect',
            'findings.attachments',
        ]);

        $vehicles = Vehicle::query()
            ->orderBy('vehicle_code')
            ->get();

        $defectTypes = DefectType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inspections.edit', compact(
            'inspection',
            'vehicles',
            'defectTypes'
        ));
    }
    public function submit(
        Request $request,
        Inspection $inspection
    ): RedirectResponse {
        $this->authorize('submit', $inspection);

        $inspection = $this->inspectionService->submit($inspection);

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection submitted for review.');
    }

    public function review(
        ReviewInspectionRequest $request,
        Inspection $inspection
    ): RedirectResponse {
        $decision = InspectionDecision::from(
            $request->validated('decision')
        );

        $inspection = $this->inspectionService->review(
            $inspection,
            $request->user(),
            $decision,
            $request->validated('remark')
        );

        return redirect()
            ->route('inspections.show', $inspection)
            ->with('success', 'Inspection review recorded successfully.');
    }

    public function availableDefects(
        Request $request,
        Inspection $inspection
    ) {
        $this->authorize('view', $inspection);

        $vehicleId = $request->query('vehicle_id', $inspection->vehicle_id);

        abort_unless(
            (int) $vehicleId === (int) $inspection->vehicle_id,
            422,
            'The selected vehicle does not match this inspection.'
        );

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicleId)
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicleId)
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->get();

        return response()->json([
            'existing_defects' => $openDefects,
            'resolved_defects' => $resolvedDefects,
        ]);
    }

    public function destroy(Inspection $inspection): RedirectResponse
    {
        $this->authorize('delete', $inspection);

        $inspection->delete();

        return redirect()
            ->route('inspections.index')
            ->with('success', 'Inspection deleted successfully.');
    }

    //a new inspection does not have an inspection ID yet, so the create form cannot use an endpoint that requires an existing inspection.
    public function vehicleDefects(Vehicle $vehicle)
    {
        $this->authorize('create', Inspection::class);

        $openDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicle->id)
            ->whereIn('status', ['open', 'in_progress'])
            ->latest('reported_at')
            ->get();

        $resolvedDefects = AssetDefect::query()
            ->with('defectType')
            ->where('vehicle_id', $vehicle->id)
            ->where('status', 'resolved')
            ->latest('resolved_at')
            ->get();

        return response()->json([
            'existing_defects' => $openDefects,
            'resolved_defects' => $resolvedDefects,
        ]);
    }

    /**
     * Store photographs and associate them with their inspection findings.
     * This method saves the uploaded image files and creates their database records in inspection_attachments
     * Existing findings are matched by their database ID.
     * Newly created findings are matched in the same order as the submitted data.
     */
    private function storeFindingPhotos(
        Inspection $inspection,
        array $findingsData,
        int $uploadedBy,
        array $newFindingIds = []
    ): void {
        $newFindingIds = array_values($newFindingIds);
        $newFindingIndex = 0;

        foreach (array_values($findingsData) as $findingData) {
            // Find an existing finding belonging to this inspection.
            if (!empty($findingData['id'])) {
                $finding = $inspection->findings()
                    ->whereKey($findingData['id'])
                    ->first();
            } else {
                // Match newly created findings in their original submission order.
                $newFindingId = $newFindingIds[$newFindingIndex] ?? null;
                $newFindingIndex++;

                $finding = $newFindingId
                    ? $inspection->findings()
                        ->whereKey($newFindingId)
                        ->first()
                    : null;
            }

            $photos = $findingData['photos'] ?? [];

            // Do not silently discard files if a finding cannot be matched.
            if (!$finding && count($photos) > 0) {
                throw new \RuntimeException(
                    'Unable to associate uploaded photographs with an inspection finding.'
                );
            }

            if (!$finding) {
                continue;
            }

            foreach ($photos as $photo) {
                if (!$photo instanceof UploadedFile || !$photo->isValid()) {
                    throw new \RuntimeException(
                        'An inspection photograph could not be uploaded successfully.'
                    );
                }

                // Store the physical image on Laravel's public disk.
                $path = $photo->store(
                    "inspection-attachments/{$inspection->id}",
                    'public'
                );

                try {
                    // Save the image metadata against the correct finding.
                    $finding->attachments()->create([
                        'uploaded_by' => $uploadedBy,
                        'file_name' => $photo->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $photo->getMimeType(),
                        'file_size' => $photo->getSize(),
                        'attachment_type' => 'photo',
                    ]);
                } catch (\Throwable $exception) {
                    // Remove the physical file if its database record cannot be created.
                    Storage::disk('public')->delete($path);

                    throw $exception;
                }
            }
        }
    }

    private function validateFindingPhotoCounts(
        Inspection $inspection,
        array $findings,
        bool $isUpdate = false
    ): void {
        foreach ($findings as $index => $findingData) {
            $findingId = $findingData['id'] ?? null;

            $existingCount = 0;

            if ($isUpdate && $findingId) {
                $finding = $inspection->findings()
                    ->whereKey($findingId)
                    ->first();

                if (!$finding) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "findings.{$index}.id" => 'The selected finding does not belong to this inspection.',
                    ]);
                }

                $existingCount = $finding->attachments()
                    ->where('attachment_type', 'photo')
                    ->count();
            }

            $newCount = count($findingData['photos'] ?? []);

            if (($existingCount + $newCount) > 5) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "findings.{$index}.photos" => 'Each finding can have a maximum of 5 photographs, including previously uploaded photographs.',
                ]);
            }
        }
    }


}
