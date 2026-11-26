<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_dispatch_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_dispatch_item_id')
                  ->constrained('project_dispatch_items')
                  ->onDelete('cascade');
            
            // أضفنا العمود الناقص
            $table->foreignId('product_id')
                  ->constrained('products')
                  ->onDelete('restrict');
            
            $table->foreignId('project_unit_id')
                  ->constrained('project_units')
                  ->onDelete('restrict');
            
            $table->decimal('quantity', 15, 3);
            $table->string('movement_type')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes مهمة للأداء
            $table->index(['product_id', 'project_unit_id']);     // الأهم للرصيد المتاح
            $table->index('project_unit_id');
            $table->index('project_dispatch_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_dispatch_distributions');
    }
};