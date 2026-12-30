<?php

namespace App\Services\Inventory;

use App\Models\Part;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class InventoryStockOverviewService
{
    public function getOverview(array $filters = []): array
    {
        $warehouseId = isset($filters['warehouse_id'])
            && $filters['warehouse_id'] !== ''
                ? (int) $filters['warehouse_id']
                : null;

        $search = trim($filters['search'] ?? '');
        $stockStatus = $filters['stock_status'] ?? 'all';

        /*
         * 1. Aggregate FIFO stock by part.
         *
         * FIFO layers are the authoritative source of stock quantity
         * and stock valuation.
         *
         * Only positive remaining quantities are included.
         * Warehouse selection applies to both summary and listing.
         */
        $fifoStock = DB::table('inventory_fifo_layers')
            ->select('part_id')
            ->selectRaw(
                'SUM(remaining_quantity) AS total_quantity'
            )
            ->selectRaw(
                'SUM(remaining_quantity * unit_cost) AS stock_value'
            )
            ->where('remaining_quantity', '>', 0)
            ->when(
                $warehouseId !== null,
                fn ($query) => $query->where(
                    'warehouse_id',
                    $warehouseId
                )
            )
            ->groupBy('part_id');

        /*
         * 2. Calculate summary.
         *
         * Summary is independent of search, stock status,
         * and pagination.
         *
         * Total Parts:
         * Number of stock-tracked spare-part types.
         *
         * Parts In Stock:
         * Number of part types with available stock.
         *
         * Parts Out Of Stock:
         * Number of part types with zero available stock.
         *
         * Total Value:
         * Total FIFO value of remaining stock.
         */
        $summary = Part::query()
            ->where('parts.is_stock_tracked', true)
            ->leftJoinSub(
                $fifoStock,
                'stock',
                fn ($join) => $join->on(
                    'parts.id',
                    '=',
                    'stock.part_id'
                )
            )
            ->selectRaw('COUNT(*) AS total_parts')
            ->selectRaw(
                'COALESCE(
                    SUM(
                        CASE
                            WHEN COALESCE(stock.total_quantity, 0) > 0
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS parts_in_stock'
            )
            ->selectRaw(
                'COALESCE(
                    SUM(
                        CASE
                            WHEN COALESCE(stock.total_quantity, 0) <= 0
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS parts_out_of_stock'
            )
            ->selectRaw(
                'COALESCE(
                    SUM(COALESCE(stock.stock_value, 0)),
                    0
                ) AS total_value'
            )
            ->first();

        /*
         * 3. Build stock listing query.
         *
         * Search and stock-status filters apply only to the table.
         */
        $baseQuery = Part::query()
            ->where('parts.is_stock_tracked', true)
            ->leftJoinSub(
                $fifoStock,
                'stock',
                fn ($join) => $join->on(
                    'parts.id',
                    '=',
                    'stock.part_id'
                )
            );

        // Search by spare-part name or barcode.
        if ($search !== '') {
            $baseQuery->where(function (Builder $query) use ($search) {
                $query->where(
                    'parts.name',
                    'like',
                    "%{$search}%"
                )->orWhere(
                    'parts.barcode',
                    'like',
                    "%{$search}%"
                );
            });
        }

        // Filter by stock availability.
        if ($stockStatus === 'in_stock') {
            $baseQuery->whereRaw(
                'COALESCE(stock.total_quantity, 0) > 0'
            );
        } elseif ($stockStatus === 'out_of_stock') {
            $baseQuery->whereRaw(
                'COALESCE(stock.total_quantity, 0) <= 0'
            );
        }

        /*
         * 4. Retrieve stock records.
         *
         * Quantity and average unit cost are displayed using
         * each part's own unit of measurement.
         */
        $stocks = $baseQuery
            ->select('parts.*')
            ->selectRaw(
                'COALESCE(stock.total_quantity, 0) AS total_quantity'
            )
            ->selectRaw(
                'COALESCE(stock.stock_value, 0) AS stock_value'
            )
            ->selectRaw(
                'CASE
                    WHEN COALESCE(stock.total_quantity, 0) > 0
                    THEN COALESCE(stock.stock_value, 0)
                         / stock.total_quantity
                    ELSE 0
                END AS average_unit_cost'
            )
            ->with([
                'category',
                'partUnit',
            ])
            ->orderBy('parts.name')
            ->orderBy('parts.id')
            ->paginate(15)
            ->withQueryString();

        return [
            'stocks' => $stocks,
            'summary' => $summary,
        ];
    }
}
