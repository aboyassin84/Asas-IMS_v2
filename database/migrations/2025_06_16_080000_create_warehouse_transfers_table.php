<?php

require_once __DIR__.'/Concerns/GuardsSchema.php';

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use GuardsSchema;

    public function up()
    {
        if (!Schema::hasTable('warehouse_transfers') || !Schema::hasTable('project_units')) {
            return;
        }

        DB::statement('ALTER TABLE warehouse_transfers ENGINE=InnoDB');
        DB::statement('ALTER TABLE project_units ENGINE=InnoDB');

        $this->addForeignKey('warehouse_transfers', 'from_project_unit_id', 'project_units', 'set null');
        $this->addForeignKey('warehouse_transfers', 'to_project_unit_id', 'project_units', 'set null');
    }

    public function down(): void
    {
        if (!Schema::hasTable('warehouse_transfers')) {
            return;
        }

        Schema::table('warehouse_transfers', function ($table) {
            if ($this->foreignKeyExists('warehouse_transfers', 'warehouse_transfers_from_project_unit_id_foreign')) {
                $table->dropForeign('warehouse_transfers_from_project_unit_id_foreign');
            }
            if ($this->foreignKeyExists('warehouse_transfers', 'warehouse_transfers_to_project_unit_id_foreign')) {
                $table->dropForeign('warehouse_transfers_to_project_unit_id_foreign');
            }
        });
    }
};
