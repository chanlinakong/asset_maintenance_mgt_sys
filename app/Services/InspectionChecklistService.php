<?php

namespace App\Services;

use App\Enums\InspectionType as InspectionTypeEnum;
use App\Enums\InspectionType;
use App\Models\Crane;
use App\Models\InspectionType as InspectionTypeModel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InspectionChecklistService
{
    /**
     * Load checklist titles for the selected asset type.
     *
     * Vehicle:
     * - Preserve the existing behavior.
     * - Load all vehicle checklist titles.
     *
     * Crane:
     * - Filter by FCC or TCC.
     * - Filter by the selected inspection type.
     */

    public function getChecklist(
        string $assetType,
        ?string $craneType = null,
        InspectionType|string|null $inspectionType = null
    ): array {
        $inspectionType = $inspectionType instanceof InspectionType
            ? $inspectionType->value
            : $inspectionType;
        $query = DB::table('asset_defects as ad')
            ->join('defect_types as dt', 'dt.id', '=', 'ad.defect_type_id')
            ->select([
                'dt.id as defect_type_id',
                'dt.name as defect_type_name',
                'ad.title',
            ])
            ->distinct();

        /*
        | Vehicle Checklist
        */

        if ($assetType === 'vehicle') {
            // Keep the existing vehicle checklist behavior unchanged.
            $query
                ->whereNotNull('ad.vehicle_id')
                ->whereNull('ad.crane_id');
        }

        /*
        | Crane Checklist
        */ elseif ($assetType === 'crane') {
            if (!in_array($craneType, Crane::CRANE_TYPES, true)) {
                throw new InvalidArgumentException(
                    'A valid crane type (FCC or TCC) is required.'
                );
            }

            $validInspectionTypes = array_map(
                fn(InspectionTypeEnum $type) => $type->value,
                InspectionTypeEnum::cases()
            );

            if (!in_array($inspectionType, $validInspectionTypes, true)) {
                throw new InvalidArgumentException(
                    'A valid crane inspection type is required.'
                );
            }

            // Resolve the enum code to its database lookup record.
            $inspectionTypeRecord = InspectionTypeModel::query()
                ->where('code', $inspectionType)
                ->where('is_active', true)
                ->first();

            if (!$inspectionTypeRecord) {
                throw new InvalidArgumentException(
                    'The selected inspection type is unavailable or inactive.'
                );
            }

            $query
                ->join('cranes as c', 'c.id', '=', 'ad.crane_id')
                ->whereNull('ad.vehicle_id')
                ->whereNotNull('ad.crane_id')

                // Separate FCC and TCC checklist records.
                ->where('c.crane_type', $craneType)

                // Separate checklist records by inspection type.
                ->where(
                    'ad.inspection_type_id',
                    $inspectionTypeRecord->id
                );
        } else {
            throw new InvalidArgumentException(
                'Unsupported inspection asset type.'
            );
        }

        /*
        | Retrieve and Group Checklist Items
        */

        $records = $query
            ->orderBy('dt.name')
            ->orderBy('ad.title')
            ->get();

        return $records
            ->groupBy('defect_type_id')
            ->map(function (Collection $items) {
                $first = $items->first();

                return [
                    'id' => (int) $first->defect_type_id,
                    'name' => $first->defect_type_name,

                    'items' => $items
                        ->map(fn($item) => [
                            'title' => $item->title,
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }
}
