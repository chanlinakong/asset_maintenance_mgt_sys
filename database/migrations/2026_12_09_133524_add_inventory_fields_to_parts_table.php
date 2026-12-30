<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Category relationship
        $this->addForeignId(
            column: 'category_id',
            referencedTable: 'part_categories',
            after: 'category'
        );

        // 2. Unit relationship
        $this->addForeignId(
            column: 'unit_id',
            referencedTable: 'part_units',
            after: 'unit'
        );

        // 3. Part type relationship
        $this->addForeignId(
            column: 'part_type_id',
            referencedTable: 'part_types',
            after: 'unit_id'
        );

        // 4. Single barcode
        if (!Schema::hasColumn('parts', 'barcode')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->string('barcode', 100)->nullable();
            });
        }

        if (!$this->hasUniqueIndex('barcode')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->unique('barcode');
            });
        }

        // 5. Stock tracking
        if (!Schema::hasColumn('parts', 'is_stock_tracked')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->boolean('is_stock_tracked')
                    ->default(true);
            });
        }

        if (!$this->hasIndex('is_stock_tracked')) {
            Schema::table('parts', function (Blueprint $table) {
                $table->index('is_stock_tracked');
            });
        }
    }

    /**
     * Add a nullable foreign ID column and its foreign key.
     */
    private function addForeignId(
        string $column,
        string $referencedTable,
        ?string $after = null
    ): void {
        if (!Schema::hasTable($referencedTable)) {
            throw new RuntimeException(
                "Referenced table [{$referencedTable}] does not exist."
            );
        }

        if (!Schema::hasColumn($referencedTable, 'id')) {
            throw new RuntimeException(
                "Referenced table [{$referencedTable}] has no id column."
            );
        }

        // Add column only if it does not already exist.
        if (!Schema::hasColumn('parts', $column)) {
            Schema::table('parts', function (Blueprint $table) use ($column, $after) {
                $definition = $table->unsignedBigInteger($column)->nullable();

                if ($after !== null && Schema::hasColumn('parts', $after)) {
                    $definition->after($after);
                }
            });
        }

        // Check whether the correct foreign key already exists.
        $foreignKeyExists = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'parts')
            ->where('COLUMN_NAME', $column)
            ->where('REFERENCED_TABLE_NAME', $referencedTable)
            ->where('REFERENCED_COLUMN_NAME', 'id')
            ->exists();

        if (!$foreignKeyExists) {
            Schema::table('parts', function (Blueprint $table) use ($column, $referencedTable) {
                $table->foreign($column)
                    ->references('id')
                    ->on($referencedTable)
                    ->restrictOnDelete();
            });
        }
    }

    /**
     * Check whether an index exists on a column.
     */
    private function hasIndex(string $column): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'parts')
            ->where('COLUMN_NAME', $column)
            ->exists();
    }

    /**
     * Check whether a unique index exists on a column.
     */
    private function hasUniqueIndex(string $column): bool
    {
        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'parts')
            ->where('COLUMN_NAME', $column)
            ->where('NON_UNIQUE', 0)
            ->exists();
    }

    public function down(): void
    {
        /*
         * IMPORTANT:
         * Only remove columns introduced by this migration.
         * If category_id or unit_id existed before this migration,
         * preserve them. See the note below.
         */

        // Remove part type relationship.
        $this->dropForeignIdIfExists('part_type_id');

        // Remove unit relationship.
        $this->dropForeignIdIfExists('unit_id');

        // Remove category relationship.
        $this->dropForeignIdIfExists('category_id');

        // Remove barcode.
        if (Schema::hasColumn('parts', 'barcode')) {
            if ($this->hasUniqueIndex('barcode')) {
                Schema::table('parts', function (Blueprint $table) {
                    $table->dropUnique(['barcode']);
                });
            }

            Schema::table('parts', function (Blueprint $table) {
                $table->dropColumn('barcode');
            });
        }

        // Remove stock tracking.
        if (Schema::hasColumn('parts', 'is_stock_tracked')) {
            if ($this->hasIndex('is_stock_tracked')) {
                Schema::table('parts', function (Blueprint $table) {
                    $table->dropIndex(['is_stock_tracked']);
                });
            }

            Schema::table('parts', function (Blueprint $table) {
                $table->dropColumn('is_stock_tracked');
            });
        }
    }

    /**
     * Drop an existing foreign key and its column.
     */
    private function dropForeignIdIfExists(string $column): void
    {
        if (!Schema::hasColumn('parts', $column)) {
            return;
        }

        $foreignKeyExists = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'parts')
            ->where('COLUMN_NAME', $column)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->exists();

        if ($foreignKeyExists) {
            Schema::table('parts', function (Blueprint $table) use ($column) {
                $table->dropForeign([$column]);
            });
        }

        Schema::table('parts', function (Blueprint $table) use ($column) {
            $table->dropColumn($column);
        });
    }
};
