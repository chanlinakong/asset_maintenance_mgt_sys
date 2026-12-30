<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCraneRequest;
use App\Http\Requests\UpdateCraneRequest;
use App\Models\Crane;
use App\Models\Customer;
use Illuminate\Http\Request;
use App\Enums\MaintenanceStatus;
use App\Models\AssetDefect;
use Illuminate\Http\JsonResponse;

class CraneController extends Controller
{
    /**
     * Display a listing of cranes.
     */
    public function index(Request $request)
    {
        $query = Crane::query()
            ->with('customer');

        // Search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('crane_code', 'like', "%{$search}%")
                    ->orWhere('crane_name', 'like', "%{$search}%")
                    ->orWhere('manufacturer', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        // Filter by crane type
        if ($request->filled('crane_type')) {
            $query->where('crane_type', $request->crane_type);
        }

        // Filter by customer
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $cranes = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // AJAX table response
        if ($request->ajax()) {
            return view('cranes.partials.table', compact('cranes'));
        }

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'customer_code', 'is_active']);

        return view('cranes.index', compact('cranes', 'customers'));
    }

    /**
     * Show the form for creating a new crane.
     */
    public function create()
    {
        $crane = new Crane();

        $customers = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'customer_code', 'is_active']);

        return view('cranes.create', compact('crane', 'customers'));
    }

    /**
     * Store a newly created crane.
     */
    public function store(StoreCraneRequest $request)
    {
        $data = $request->validated();

        $data['status'] = Crane::STATUS_ACTIVE;

        Crane::create($data);

        return redirect()
            ->route('cranes.index')
            ->with('success', 'Crane created successfully.');
    }

    /**
     * Display the specified crane.
     */
    public function show(Crane $crane)
    {
        $crane->load([
            'customer',
            'attachments' => fn($query) => $query->latest(),
        ]);

        return view('cranes.show', compact('crane'));
    }

    /**
     * Show the form for editing the specified crane.
     */
    public function edit(Crane $crane)
{
    $crane->load('attachments');

    $customers = Customer::query()
        ->where(function ($query) use ($crane) {
            $query->where('is_active', true)
                ->orWhere('id', $crane->customer_id);
        })
        ->orderBy('name')
        ->get(['id', 'name', 'customer_code', 'is_active']);

    return view('cranes.edit', compact('crane', 'customers'));
}

    /**
     * Update the specified crane.
     */
    public function update(UpdateCraneRequest $request, Crane $crane)
    {
        if ($crane->status === Crane::STATUS_MAINTENANCE) {
            return back()
                ->with('error', 'Crane cannot be updated while maintenance is active.')
                ->withInput();
        }

        $crane->update($request->validated());

        return redirect()
            ->route('cranes.show', $crane)
            ->with('success', 'Crane updated successfully.');
    }

    /**
     * Soft delete the specified crane.
     */
    public function destroy(Crane $crane)
    {
        if ($crane->status === Crane::STATUS_MAINTENANCE) {
            return back()->with(
                'error',
                'This crane cannot be deleted while maintenance is active.'
            );
        }

        $crane->delete();

        return redirect()
            ->route('cranes.index')
            ->with('success', 'Crane deleted successfully.');
    }

    /**
     * Return registered defects belonging to the selected crane.
     */
    public function availableDefects(Crane $crane): JsonResponse
    {
        $defects = AssetDefect::query()
            ->where('crane_id', $crane->id)
            ->with('defectType:id,name')
            ->withCount([
                'maintenanceRecordDefects as occurrences_count',
            ])
            ->withCount([
                'maintenanceRecordDefects as unresolved_occurrences_count' => function ($query) {
                    $query
                        ->where(function ($query) {
                            $query->whereNull('repair_outcome')
                                ->orWhere('repair_outcome', '!=', 'resolved');
                        })
                        ->whereHas('maintenanceRecord', function ($maintenanceQuery) {
                            $maintenanceQuery->whereIn('status', [
                                MaintenanceStatus::Pending->value,
                                MaintenanceStatus::InProgress->value,
                            ]);
                        });
                },
            ])
            ->orderBy('defect_type_id')
            ->orderBy('title')
            ->get([
                'id',
                'crane_id',
                'defect_type_id',
                'title',
                'description',
                'status',
                'reported_at',
            ]);

        return response()->json(
            $defects->map(fn($defect) => [
                'id' => $defect->id,
                'title' => $defect->title,
                'description' => $defect->description,
                'status' => $defect->status,
                'reported_at' => $defect->reported_at?->format('d M Y'),

                'defect_type_id' => $defect->defect_type_id,
                'defect_type' => $defect->defectType?->name,

                'occurrences_count' => (int) $defect->occurrences_count,
                'unresolved_occurrences_count' => (int) $defect->unresolved_occurrences_count,

                'has_unresolved_occurrence' =>
                $defect->unresolved_occurrences_count > 0,
            ])
        );
    }
}
