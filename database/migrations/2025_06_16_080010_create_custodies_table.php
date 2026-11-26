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
        if (Schema::hasTable('custodies') && Schema::hasTable('project_units')) {
            DB::statement('ALTER TABLE custodies ENGINE=InnoDB');
            DB::statement('ALTER TABLE project_units ENGINE=InnoDB');
        }

        $this->addForeignKey('custodies', 'project_unit_id', 'project_units', 'cascade');
    }

    public function down(): void
    {
        if (!Schema::hasTable('custodies')) {
            return;
        }

        Schema::table('custodies', function ($table) {
            if ($this->foreignKeyExists('custodies', 'custodies_project_unit_id_foreign')) {
                $table->dropForeign('custodies_project_unit_id_foreign');
            }
        });
    }
};
