<?php

namespace App\Services\Inventory;
use Illuminate\Support\Str;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
class InventoryTransactionNumberGenerator
{
    public function next(): string
    {
        return DB::transaction(function () {
            $prefix = 'INV-' . now()->format('ymd') . '-';

            $lastTransaction = InventoryTransaction::query()
                ->where('transaction_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('transaction_number')
                ->first();

            $nextNumber = $lastTransaction
                ? ((int) substr($lastTransaction->transaction_number, -3)) + 1
                : 1;

            return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
        });
    }
}

