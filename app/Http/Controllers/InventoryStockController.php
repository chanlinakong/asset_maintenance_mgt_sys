<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Services\Inventory\InventoryStockOverviewService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InventoryStockController extends Controller
{
    public function __construct(
        protected InventoryStockOverviewService $stockOverviewService
    ) {}

    public function index(Request $request): View|Response
    {
        $filters = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'warehouse_id' => [
                'nullable',
                'integer',
                Rule::exists('warehouses', 'id')
                    ->where('is_active', true),
            ],
            'stock_status' => [
                'nullable',
                'in:all,in_stock,out_of_stock',
            ],
        ]);

        // Only active, non-deleted warehouses are displayed.
        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedWarehouseId = $filters['warehouse_id'] ?? null;

        $selectedStockStatus = $filters['stock_status'] ?? 'all';

        $data = $this->stockOverviewService->getOverview([
            'search' => $filters['search'] ?? '',
            'warehouse_id' => $selectedWarehouseId,
            'stock_status' => $selectedStockStatus,
        ]);

        $data['warehouses'] = $warehouses;

        $data['filters'] = [
            'search' => $filters['search'] ?? '',
            'warehouse_id' => $selectedWarehouseId,
            'stock_status' => $selectedStockStatus,
        ];

        if ($request->ajax()) {
            return response()->view(
                'inventory.stock.partials.results',
                $data
            );
        }

        return view('inventory.stock.index', $data);
    }
}
