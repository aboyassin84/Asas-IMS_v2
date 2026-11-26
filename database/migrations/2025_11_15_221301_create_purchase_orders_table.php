<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseOrdersTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            
            // المعلومات الأساسية
            $table->string('order_number')->unique();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests');
            $table->foreignId('quotation_id')->nullable()->constrained('quotations');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('warehouse_id')->constrained('warehouses');
            
            // التواريخ
            $table->date('order_date');
            $table->date('expected_delivery_date')->nullable();
            
            // الحالة
            $table->enum('status', ['pending', 'approved', 'partially_received', 'fully_received', 'cancelled'])
                  ->default('pending');
            
            // الأولوية - العمود المضافة الجديد
            $table->enum('priority', ['normal', 'high'])
                  ->default('normal')
                  ->comment('أولوية أمر التوريد (normal = عادي, high = هام)');
            
            // رقم طلبية الموقع - العمود المضافة الجديد
            $table->string('site_order_number')
                  ->nullable()
                  ->unique()
                  ->comment('رقم طلبية الموقع - غير مكررة');
            
            $table->string('original_currency', 10)->default('LYD');
            $table->decimal('exchange_rate', 10, 4)->default(1.0000);
            $table->decimal('total_amount_lyd', 12, 3);
            
            // المعلومات المالية
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('final_amount', 15, 2)->default(0);
            
            // الملاحظات
            $table->json('quotation_notes')->nullable();
            $table->text('terms')->nullable(); // شروط الشراء
            
            //  الأعمدة الجديدة:
                $table->json('additional_costs')->nullable()->comment('مصاريف إضافية مثل النقل، التركيب، إلخ');
                
                $table->enum('discount_type', ['none', 'percentage', 'fixed'])->default('none')->comment('نوع الخصم: none=لا يوجد, percentage=نسبة, fixed=مبلغ ثابت');
                
                $table->decimal('discount_value', 10, 2)->nullable()->comment('قيمة الخصم (نسبة أو مبلغ حسب النوع)');
            
            // التتبع
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            
            $table->timestamps();
            
            // indexes
            $table->index('order_number');
            $table->index('status');
            $table->index('order_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_orders');
    }
}