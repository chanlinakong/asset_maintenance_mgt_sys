
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('parts')
            ->select('id', 'category', 'unit')
            ->orderBy('id')
            ->chunk(500, function ($parts) {
                foreach ($parts as $part) {
                    $categoryName = trim((string) $part->category);

                    if ($categoryName !== '') {
                        DB::table('part_categories')->insertOrIgnore([
                            'name' => $categoryName,
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $categoryId = DB::table('part_categories')
                            ->where('name', $categoryName)
                            ->value('id');

                        DB::table('parts')
                            ->where('id', $part->id)
                            ->update([
                                'category_id' => $categoryId,
                            ]);
                    }

                    $unitName = trim((string) $part->unit);

                    if ($unitName !== '') {
                        DB::table('part_units')->insertOrIgnore([
                            'name' => $unitName,
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        $unitId = DB::table('part_units')
                            ->where('name', $unitName)
                            ->value('id');

                        DB::table('parts')
                            ->where('id', $part->id)
                            ->update([
                                'unit_id' => $unitId,
                            ]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Deliberately preserve the migrated master data.
        // Removing category_id and unit_id is handled by
        // the add_inventory_fields_to_parts migration.
    }
};
