<?php

namespace App\Services;

use App\Models\Inspection;
use Illuminate\Support\Facades\DB;

class InspectionNumberService
{
    public function generate(): string
    {
        $year = now()->format('y');
        $prefix = "IN{$year}-";

        return DB::transaction(function () use ($prefix) {
            $latestNumber = Inspection::query()
                ->where('inspection_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('inspection_no');

            $nextNumber = 1;

            if ($latestNumber) {
                $lastSequence = (int) substr(
                    $latestNumber,
                    strlen($prefix)
                );

                $nextNumber = $lastSequence + 1;
            }

            return $prefix . str_pad(
                (string) $nextNumber,
                4,
                '0',
                STR_PAD_LEFT
            );
        });
    }
}
