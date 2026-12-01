<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private string $table = 'p_p_d_b_registrations';

    public function up(): void
    {
        if ($this->hasIndex('ppdb_reg_number_unique')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropUnique('ppdb_reg_number_unique');
            });
        }

        $driver = Schema::getConnection()->getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            if (! Schema::hasColumn($this->table, 'registration_number_active')) {
                Schema::table($this->table, function (Blueprint $table) {
                    $table->string('registration_number_active', 30)
                        ->nullable()
                        ->storedAs('if(deleted_at is null, registration_number, null)');
                });
            }

            if (! $this->hasIndex('ppdb_reg_number_active_unique')) {
                Schema::table($this->table, function (Blueprint $table) {
                    $table->unique('registration_number_active', 'ppdb_reg_number_active_unique');
                });
            }

            return;
        }

        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS ppdb_reg_number_active_unique ON {$this->table} (registration_number) WHERE deleted_at IS NULL");
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('ppdb_reg_number_active_unique')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropUnique('ppdb_reg_number_active_unique');
            });
        }

        if (Schema::hasColumn($this->table, 'registration_number_active')) {
            Schema::table($this->table, function (Blueprint $table) {
                $table->dropColumn('registration_number_active');
            });
        }
    }

    private function hasIndex(string $name): bool
    {
        foreach (Schema::getIndexes($this->table) as $index) {
            if (($index['name'] ?? null) === $name) {
                return true;
            }
        }

        return false;
    }
};
