<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\Warehouse;
use App\Models\WarehousePartSetting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehousePartSettingController extends Controller
{
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $warehouseId = $request->input('warehouse_id');

        $query = WarehousePartSetting::query()
            ->with([
                'warehouse',
                'part',
            ]);

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->whereHas('warehouse', function ($warehouseQuery) use ($search) {
                    $warehouseQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('warehouse_code', 'like', "%{$search}%");
                })->orWhereHas('part', function ($partQuery) use ($search) {
                    $partQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('part_code', 'like', "%{$search}%");
                });
            });
        }

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $settings = $query
            ->orderBy('warehouse_id')
            ->orderBy('part_id')
            ->paginate(10)
            ->withQueryString();

        $warehouses = Warehouse::query()
            ->orderBy('name')
            ->get();

        if ($request->ajax()) {
            return view(
                'warehouse-part-settings.partials.table',
                compact('settings')
            );
        }

        return view(
            'warehouse-part-settings.index',
            compact('settings', 'warehouses', 'search', 'warehouseId')
        );
    }

    public function create()
    {
        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $parts = Part::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view(
            'warehouse-part-settings.create',
            compact('warehouses', 'parts')
        );
    }

    public function store(Request $request)
    {
        $data = $this->validateSetting($request);

        WarehousePartSetting::create($data);

        return redirect()
            ->route('warehouse-part-settings.index')
            ->with('success', 'Warehouse part settings created successfully.');
    }

    public function edit(WarehousePartSetting $warehousePartSetting)
    {
        $setting = $warehousePartSetting->load([
            'warehouse',
            'part',
        ]);

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $parts = Part::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Keep the currently assigned inactive warehouse available
        // so an existing setting can still be edited.
        if (
            $setting->warehouse &&
            !$setting->warehouse->is_active &&
            !$warehouses->contains('id', $setting->warehouse_id)
        ) {
            $warehouses->push($setting->warehouse);
        }

        // Apply the same rule to inactive parts.
        if (
            $setting->part &&
            !$setting->part->is_active &&
            !$parts->contains('id', $setting->part_id)
        ) {
            $parts->push($setting->part);
        }

        return view(
            'warehouse-part-settings.edit',
            compact('setting', 'warehouses', 'parts')
        );
    }

    public function update(
        Request $request,
        WarehousePartSetting $warehousePartSetting
    ) {
        $data = $this->validateSetting($request, $warehousePartSetting);

        $warehousePartSetting->update($data);

        return redirect()
            ->route('warehouse-part-settings.index')
            ->with('success', 'Warehouse part settings updated successfully.');
    }

    public function destroy(WarehousePartSetting $warehousePartSetting)
    {
        $warehousePartSetting->delete();

        return redirect()
            ->route('warehouse-part-settings.index')
            ->with('success', 'Warehouse part settings deleted successfully.');
    }

    private function validateSetting(
        Request $request,
        ?WarehousePartSetting $setting = null
    ): array {
        $currentWarehouseId = $setting?->warehouse_id;
        $currentPartId = $setting?->part_id;

        // Allow active warehouses, or the warehouse already assigned
        // to this setting if it has since become inactive.
        $warehouseRule = Rule::exists('warehouses', 'id')
            ->where(function ($query) use ($currentWarehouseId) {
                $query->whereNull('deleted_at')
                    ->where(function ($query) use ($currentWarehouseId) {
                        $query->where('is_active', true);

                        if ($currentWarehouseId) {
                            $query->orWhere('id', $currentWarehouseId);
                        }
                    });
            });

        // Allow active parts, or the currently assigned inactive part.
        $partRule = Rule::exists('parts', 'id')
            ->where(function ($query) use ($currentPartId) {
                $query->where('is_active', true);

                if ($currentPartId) {
                    $query->orWhere('id', $currentPartId);
                }
            });

        $uniqueRule = Rule::unique('warehouse_part_settings')
            ->where(function ($query) use ($request) {
                $query->where('warehouse_id', $request->input('warehouse_id'));
            });

        if ($setting) {
            $uniqueRule->ignore($setting->id);
        }

        $maximumStockRules = [
            'nullable',
            'numeric',
            'min:0',
            'gte:minimum_stock',
        ];

        $reorderLevelRules = [
            'required',
            'numeric',
            'min:0',
        ];

        if ($request->filled('maximum_stock')) {
            $reorderLevelRules[] = 'lte:maximum_stock';
        }

        return $request->validate([
            'warehouse_id' => [
                'required',
                'integer',
                $warehouseRule,
            ],

            'part_id' => [
                'required',
                'integer',
                $partRule,
                $uniqueRule,
            ],

            'minimum_stock' => [
                'required',
                'numeric',
                'min:0',
            ],

            'maximum_stock' => $maximumStockRules,

            'reorder_level' => $reorderLevelRules,

            'reorder_quantity' => [
                'required',
                'numeric',
                'min:0',
            ],

            'lead_time_days' => [
                'nullable',
                'integer',
                'min:0',
                'max:65535',
            ],
        ], [
            'part_id.unique' => 'This part already has settings for the selected warehouse.',
            'maximum_stock.gte' => 'Maximum stock must be greater than or equal to minimum stock.',
            'reorder_level.lte' => 'Reorder level cannot exceed maximum stock.',
        ]);
    }
}