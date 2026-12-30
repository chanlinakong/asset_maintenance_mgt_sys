<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $search = trim($request->input('search', ''));
        $status = $request->input('status', '');

        $warehouses = Warehouse::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('warehouse_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('manager_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                $query->where('is_active', $status === 'active');
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('warehouses.partials.table', compact('warehouses'));
        }

        return view('warehouses.index', compact(
            'warehouses',
            'search',
            'status'
        ));
    }

    public function create()
    {
        return view('warehouses.create', ['isEdit' => false]);
    }

    public function store(Request $request)
    {
        $data = $this->validateWarehouse($request);

        $warehouseCode = $data['warehouse_code'] ?: null;
        unset($data['warehouse_code']);

        $warehouse = DB::transaction(function () use ($data, $warehouseCode) {
            $warehouse = Warehouse::create([
                ...$data,
                'warehouse_code' => $warehouseCode
                    ?? 'TMP-' . Str::random(20),
                'is_active' => true,
            ]);

            if ($warehouseCode === null) {
                $warehouse->update([
                    'warehouse_code' => $this->generateWarehouseCode(
                        $warehouse->id
                    ),
                ]);
            }

            return $warehouse;
        });

        return redirect()
            ->route('warehouses.index')
            ->with(
                'success',
                "Warehouse {$warehouse->name} was created successfully."
            );
    }

    public function edit(Warehouse $warehouse)
    {
        return view('warehouses.edit', [
            'warehouse' => $warehouse,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $data = $this->validateWarehouse($request, $warehouse);

        // An empty code on edit means retain the existing code.
        if (empty($data['warehouse_code'])) {
            unset($data['warehouse_code']);
        }

        $warehouse->update($data);

        return redirect()
            ->route('warehouses.index')
            ->with(
                'success',
                "Warehouse {$warehouse->name} was updated successfully."
            );
    }

    public function toggleActive(Warehouse $warehouse)
    {
        $warehouse->update([
            'is_active' => !$warehouse->is_active,
        ]);

        return redirect()
            ->route('warehouses.index')
            ->with(
                'success',
                $warehouse->is_active
                ? 'Warehouse activated successfully.'
                : 'Warehouse deactivated successfully.'
            );
    }

    /**
     * Keep this protection if a delete route is introduced later.
     *
     * WarehousePartSetting is configuration, not stock. We still
     * preserve warehouses that have settings so their configuration
     * is not accidentally removed.
     */
    public function destroy(Warehouse $warehouse)
    {
        if ($warehouse->partSettings()->exists()) {
            return redirect()
                ->route('warehouses.index')
                ->with(
                    'error',
                    'This warehouse cannot be deleted because it has warehouse part settings. Deactivate it instead.'
                );
        }

        $warehouse->delete();

        return redirect()
            ->route('warehouses.index')
            ->with('success', 'Warehouse deleted successfully.');
    }

    private function validateWarehouse(
        Request $request,
        ?Warehouse $warehouse = null
    ): array {
        $request->merge([
            'warehouse_code' => trim(
                (string) $request->input('warehouse_code')
            ) ?: null,
        ]);

        $warehouseCodeRule = Rule::unique('warehouses', 'warehouse_code');

        if ($warehouse) {
            $warehouseCodeRule->ignore($warehouse->id);
        }

        return $request->validate([
            'warehouse_code' => [
                'nullable',
                'string',
                'max:30',
                $warehouseCodeRule,
            ],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string'],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function generateWarehouseCode(int $warehouseId): string
    {
        $number = $warehouseId;

        do {
            $code = 'WH-' . str_pad(
                (string) $number,
                6,
                '0',
                STR_PAD_LEFT
            );

            // Include soft-deleted warehouses to avoid reusing codes.
            $exists = Warehouse::withTrashed()
                ->where('warehouse_code', $code)
                ->exists();

            $number++;
        } while ($exists);

        return $code;
    }
}
