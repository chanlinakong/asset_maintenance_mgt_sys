<?php

namespace Database\Seeders;

use App\Enums\InspectionType as InspectionTypeEnum;
use App\Models\InspectionType;
use Illuminate\Database\Seeder;

class InspectionTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (InspectionTypeEnum::cases() as $type) {
            InspectionType::updateOrCreate(
                ['code' => $type->value],
                [
                    'name' => $type->label(),
                    'is_active' => true,
                ]
            );
        }
    }
}