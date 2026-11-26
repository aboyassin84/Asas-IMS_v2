    <?php
    
    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;
    
    return new class extends Migration {
        public function up()
        {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('category_id');
                $table->string('name');
                $table->text('description')->nullable();
                $table->json('barcodes')->nullable(); // مصفوفة لتخزين أكثر من باركود
                $table->decimal('price', 10, 3);
                $table->decimal('purchase_price', 10, 3);
                $table->decimal('foreign_purchase_price', 10, 3);
                $table->decimal('base_foreign_purchase_price', 10, 3)->nullable();
                $table->integer('stock')->default(0);
                $table->string('unit', 50)->nullable();
    
                // نوع المنتج
                $table->string('type')->default('is_normal'); // 'is_normal' أو 'is_composite'
                $table->boolean('is_commodity')->default(true); // حقل جديد لتحديد إذا كان الصنف سلعيًا أو غير سلعي
                $table->boolean('status')->default(1);
                $table->boolean('is_active')->default(1);
    
                // المستخدم الذي أنشأ أو حذف الصنف
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('deleted_by')->nullable();
    
                // ✅ إضافة آخر مورد
                $table->unsignedBigInteger('last_supplier_id')->nullable();
    
                $table->timestamps();
                $table->softDeletes(); // دعم الحذف الناعم
    
                // مفاتيح خارجية
                $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('deleted_by')->references('id')->on('users')->onDelete('set null');
                $table->foreign('last_supplier_id')->references('id')->on('suppliers')->onDelete('set null'); // مفتاح أجنبي للمورد
            });
        }
    
    
        public function down()
        {
            Schema::dropIfExists('products');
        }
    };