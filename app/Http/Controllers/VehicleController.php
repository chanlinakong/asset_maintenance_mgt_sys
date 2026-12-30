<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use App\Models\Customer;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $status = $request->string('status')->trim()->toString();

        $vehicles = Vehicle::query()
            ->with('customer:id,customer_code,name,phone')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('vehicle_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('model', 'like', "%{$search}%")
                        ->orWhere(
                            'registration_number',
                            'like',
                            "%{$search}%"
                        );
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('vehicles.partials.table', compact('vehicles'));
        }

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'search' => $search,
            'status' => $status,
            'statuses' => VehicleStatus::cases(),
        ]);
    }

    public function create(): View
    {
        $vehicle = new Vehicle();
        return view('vehicles.create', [
            'vehicle' => $vehicle,
            'statuses' => VehicleStatus::cases(),
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(StoreVehicleRequest $request): RedirectResponse
    {
        Vehicle::create($request->validated());

        return redirect()
            ->route('vehicles.index')
            ->with('success', 'Vehicle created successfully.');
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load([
            'customer',
            'attachments',
            'maintenanceRecords' => function ($query) {
                $query->latest('reported_at');
            },
            'assetDefects' => function ($query) {
                $query->with('defectType')
                    ->latest('reported_at');
            },
        ]);

        return view('vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle): View
    {
        $vehicle->load([
            'attachments',
            'customer',
        ]);

        $customers = Customer::query()
            ->where(function ($query) use ($vehicle) {
                $query->where('is_active', true);

                // Keep the currently assigned customer selectable
                // even if that customer has become inactive.
                if ($vehicle->customer_id) {
                    $query->orWhere('id', $vehicle->customer_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('vehicles.edit', [
            'vehicle' => $vehicle,
            'statuses' => VehicleStatus::cases(),
            'customers' => $customers,
        ]);
    }

    public function update(
        UpdateVehicleRequest $request,
        Vehicle $vehicle
    ): RedirectResponse {

        $data = $request->validated();

        // Prevent kilometer readings from decreasing.
        if (
            $vehicle->current_kilometers !== null
            && isset($data['current_kilometers'])
            && (int) $data['current_kilometers'] < $vehicle->current_kilometers
        ) {
            return back()
                ->withInput()
                ->withErrors([
                    'current_kilometers' =>
                    'The current kilometer reading cannot be lower than the previous reading.',
                ]);
        }

        $vehicle->update($data);

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        if ($vehicle->status === VehicleStatus::Maintenance) {
            return redirect()
                ->route('vehicles.index')
                ->with('error', 'This vehicle cannot be deleted while maintenance is in progress.');
        }

        $vehicle->delete();

        return redirect()
            ->route('vehicles.index')
            ->with('success', 'Vehicle deleted successfully.');
    }
}
