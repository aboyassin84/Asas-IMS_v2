<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\WarehouseProductStockController;
use App\Http\Controllers\WarehouseTransferController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ProductComponentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProjectUnitController;
use App\Http\Controllers\PurchaseRequestController;
use App\Http\Controllers\UserWarehouseController;
use App\Http\Controllers\ProjectRequirementsController;
use App\Http\Controllers\CustodyController;
use App\Http\Controllers\CustodyMovementController;
use App\Http\Controllers\DamagedItemsController;
use App\Http\Controllers\GeneralReportController;
use App\Http\Controllers\TransferRequestController;
use App\Http\Controllers\StockMovementReportController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\ProjectDispatchController;
use App\Http\Controllers\ProjectDispatchReturnController;
use App\Http\Controllers\ProjectUnitTransferController;
use App\Http\Controllers\ProjectReportController;
use App\Http\Controllers\ProjectMultiDispatchController;
use App\Http\Controllers\SupplierQuotationController;
use App\Http\Controllers\BalanceMigrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductPriceFixController;
use App\Http\Controllers\StockMovementPrintController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\ScaffoldController;




use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| التوجيهات العامة (غير محمية)
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| التوجيهات المحمية بتسجيل الدخول (متاحة لجميع المستخدمين المسجلين)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {
    /*
    |-----------------------
    | إدارة الموردين
    |-----------------------
    */
    Route::resource('suppliers', SupplierController::class)
        ->middleware('permission:إضافة الموردين|إدارة الموردين');
        Route::get('reports', [SupplierController::class, 'reports'])->name('reports')
        ->middleware('permission:إضافة الموردين|إدارة الموردين');


 /*
|-----------------------
| إدارة المنتجات
|-----------------------
*/


  // ✅ صفحة مركزية لعرض كل التغييرات
    Route::get('/products/history', [ProductController::class, 'historyIndex'])
        ->name('products.history.index')
        ->middleware('permission:مدير المخزن');
    
    
    Route::get('/products/price-report', [ProductController::class, 'priceReport'])->name('products.price.report')
        ->middleware('permission:مقارنة سعر التكلفة');

Route::middleware('permission:إضافة الأصناف')->group(function () {
    Route::resource('products', ProductController::class);
    Route::get('/product-calculator', [ProductController::class, 'calculator'])->name('product.calculator');
    Route::post('/products/suggest-barcode', [ProductController::class, 'suggestBarcode'])->name('products.suggestBarcode');
    Route::get('/products/{id}/edit-data', [ProductController::class, 'getEditData']);
    Route::get('/products-data', [ProductController::class, 'getData'])->name('products.data');
});





Route::middleware('permission:مدير المخزن')->group(function () {
    Route::get('/fix-product-price', [ProductPriceFixController::class, 'index'])->name('fix.product.price');
    Route::post('/fix-product-price', [ProductPriceFixController::class, 'update'])->name('fix.product.price.update');
    Route::get('/fix-product-price/{productId}/data', [ProductPriceFixController::class, 'getProductData']);
});


// ✅ صفحة عرض فواتير الشراء فقط (الجديدة)
Route::get('/product-invoices', [ProductPriceFixController::class, 'invoices'])->name('product.invoices')
    ->middleware('permission:حركة مشتريات الصنف');

Route::get('/price-change-report', [ProductPriceFixController::class, 'priceChangeReport'])->name('price.change.report')
    ->middleware('permission:تقرير تغير أسعار الشراء');

    /*
|--------------------------------------------------------------------------
| التوجيهات المحمية بتسجيل الدخول و Purchase Manager Middleware
|--------------------------------------------------------------------------
*/

    Route::get('/123', function () {
        abort(404);
    })->name('123');

    /*
    |-----------------------
    | إدارة الملف الشخصي
    |-----------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |-----------------------
    | إدارة الأذونات
    |-----------------------
    */
    // ============================
// إدارة الصلاحيات
// ============================
Route::middleware(['auth', 'permission:الصلاحيات'])->group(function () {
    // صفحة الصلاحيات الرئيسية
    Route::get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
    
    // جلب صلاحيات مستخدم معين (AJAX)
    Route::get('/permissions/user/{user}', [PermissionController::class, 'getUserPermissions'])->name('permissions.user');
    
    // ✅ تحديث صلاحيات المستخدم - أضف هذا الراوت
    Route::put('/permissions/user/{user}/update', [PermissionController::class, 'updateUserPermissions'])->name('permissions.update-user');
});

    /*
    |-----------------------
    | إدارة النشط وغير نشط
    |-----------------------
    */
    Route::middleware('permission:مدير المخزن')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users/{id}/status', [UserController::class, 'updateStatus'])->name('users.updateStatus');
    });

    /*
    |-----------------------
    | إدارة الفئات
    |-----------------------
    */
    Route::resource('categories', CategoryController::class)
        ->middleware('permission:إضافة الفئات');

    /*
    |-----------------------
    | إدارة المنتجات المجمعة
    |-----------------------
    */
    Route::resource('composite_products', ProductComponentController::class)
        ->middleware('permission:إضافة الأصناف');

    /*
    |-----------------------
    | إدارة المخازن
    |-----------------------
    */
    Route::resource('warehouses', WarehouseController::class)
        ->middleware('permission:إضافة المخازن');
    /*
    |-----------------------
    | إدارة وحدات المشاريع
    |-----------------------
    */


    Route::resource('project_units', ProjectUnitController::class)
        ->middleware('permission:إضافة المخازن');

/*
|-----------------------
| إدارة حركات المخزون
|-----------------------
*/

// ===== Resource Controller =====
Route::middleware('permission:الحركات المخزنية')->group(function () {
    Route::resource('stock_movements', StockMovementController::class);
    Route::get('/initial_balance', [StockMovementController::class, 'initialBalance'])
        ->name('stock_movements.initial_balance');
    Route::post('get-stock_movements', [StockMovementController::class, 'storeStock_movements'])
        ->name('stock_movements.store_stock_movements');
    Route::prefix('stock-movements')->group(function () {
        Route::get('/warehouse-units/{warehouseId}', [StockMovementController::class, 'getWarehouseUnits'])
            ->name('stock_movements.warehouse.units');
        Route::get('/unit-stock/{productId}/{projectUnitId}', [StockMovementController::class, 'getUnitStock'])
            ->name('stock_movements.unit.stock');
        Route::get('/total-stock/{warehouseId}/{productId}', [StockMovementController::class, 'getTotalStock'])
            ->name('stock_movements.total.stock');
        Route::get('/units-stock-batch/{warehouseId}/{productId}', [StockMovementController::class, 'getUnitsStockBatch'])
            ->name('stock_movements.units.stock.batch');
    });
    Route::get('/stock-movements/unit-consumption-report', [StockMovementController::class, 'unitConsumptionReport'])
        ->name('stock_movements.unit-consumption-report');
    Route::get('/get-warehouse-units/{warehouseId}', [StockMovementController::class, 'getWarehouseUnits']);
});

Route::get('/get-products/{warehouse_id}/{category_id?}', [StockMovementController::class, 'getProducts'])
    ->middleware('permission:الحركات المخزنية|إدارة طلب المواد|أذن صرف خامات|إضافة العهد|طلبات التحويل|التحويل بين المخازن')
    ->name('get.products');

    /*
    |-----------------------
    | إدارة رصيد المنتجات في المخازن
    |-----------------------
    */
    Route::resource('products_stock', WarehouseProductStockController::class)
        ->middleware('permission:رصيد المخازن');
    Route::get('/get-stock/{warehouse_id}/{product_id}', function ($warehouse_id, $product_id) {
        $userWarehouseIds = auth()->user()->warehouses->pluck('id');
        if (!$userWarehouseIds->contains((int) $warehouse_id)) {
            abort(403, 'ليس لديك صلاحية الوصول إلى هذا المخزن');
        }
        $stock = \App\Models\WarehouseProductStock::where('warehouse_id', $warehouse_id)
            ->where('product_id', $product_id)
            ->value('stock') ?? 0;
        return response()->json(['stock' => $stock]);
    })->middleware('permission:رصيد المخازن|الحركات المخزنية|إدارة طلب المواد|طلبات التحويل|التحويل بين المخازن|إضافة العهد|أذن صرف خامات');

    /*
    |-----------------------
    | إدارة تنبيهات الأرصدة في المخازن
    |-----------------------
    */
    Route::get('/minimum-stock', [ReportsController::class, 'minimumStock'])->name('minimum_stock');
    Route::post('/minimum-stock/update', [ReportsController::class, 'updateMinimumStock'])->name('minimum_stock.update');
    Route::get('/get-warehouse-stocks', [ReportsController::class, 'getWarehouseStocks'])->name('get_warehouse_stocks');
    Route::get('/stock-alerts', [ReportsController::class, 'stockAlerts'])->name('stock_alerts');





    Route::resource('user_warehouses', UserWarehouseController::class)->only(['index', 'edit', 'update'])
        ->middleware('permission:مدير المخزن');
    /*
    |-----------------------
    | إدارة التقارير
    |-----------------------
    */
    
    
    Route::get('/reports/purchase-dispatch', [GeneralReportController::class, 'purchaseDispatchReport'])->name('reports.purchase_dispatch')
        ->middleware('permission:تقرير عام');
Route::post('/reports/fetch-purchase-dispatch-data', [GeneralReportController::class, 'fetchPurchaseDispatchData'])->name('fetch_purchase_dispatch_data')
        ->middleware('permission:تقرير عام');
  Route::get('/project-units/{warehouse_id}', [GeneralReportController::class, 'getProjectUnits'])->name('get.project.units')
        ->middleware('permission:إدارة طلب المواد|أذن صرف خامات|مرتجع صرف خامات|تحويل بين الوحدات|إضافة العهد|تقرير عام');
// إضافة هذا المسار الجديد
Route::get('products/by-category', function (Request $request) {
    $categoryId = $request->input('category_id');
    if (!$categoryId) {
        return response()->json(['error' => 'Category ID is required'], 400);
    }
    
    // جلب الأصناف مع التأكد من اختيار المخزن (لعرض الأصناف المتاحة فقط في المخزن)
    $products = Product::where('category_id', $categoryId)
        ->when($request->has('warehouse_id'), function ($q) use ($request) {
            $q->whereHas('warehouseStocks', function ($q) use ($request) {
                $q->where('warehouse_id', $request->input('warehouse_id'));
            });
        })
        ->get(['id', 'name']);
    
    return response()->json($products);
})->name('get.products.by.category');



    Route::get('/stock-report', [ReportsController::class, 'stockReport'])->name('stock_report');
    Route::post('/fetch-stock-data', [ReportsController::class, 'fetchStockData'])->name('fetch_stock_data');
    Route::get('total-minimum-stock', [ReportsController::class, 'totalMinimumStock'])->name('total_minimum_stock');
    Route::post('total-minimum-stock/update', [ReportsController::class, 'updateTotalMinimumStock'])->name('total_minimum_stock.update');



/*
    |-----------------------
    | إدارة الداشبورد
    |-----------------------
    */
    
    
    
    Route::get('/', [DashboardController ::class, 'dashboard'])->name('dashboard');
    // تقرير الرواكد
Route::get('/dormant-products-report', [DashboardController::class, 'dormantReport'])
    ->name('dormant_products.report')
    ->middleware('permission:إدارة الرواكد');


    
    
    
    
// ==================== إذونات صرف المشاريع (Project Dispatches) ====================

Route::prefix('project-dispatches')->name('project-dispatches.')->middleware(['auth', 'permission:أذن صرف خامات'])->group(function () {

    // عرض قائمة إذونات الصرف
    Route::get('/', [ProjectDispatchController::class, 'index'])
        ->name('index');

    // إنشاء إذن صرف جديد ()
    Route::get('/create', [ProjectDispatchController::class, 'create'])
        ->name('create');

    // حفظ إذن صرف جديد ()
    Route::post('/store', [ProjectDispatchController::class, 'store'])
        ->name('store');

    // عرض تفاصيل إذن صرف
    Route::get('/{id}', [ProjectDispatchController::class, 'show'])
        ->name('show')
        ->where('id', '[0-9]+');

    Route::delete('/{id}', [ProjectDispatchController::class, 'destroy'])
        ->name('destroy')
        ->where('id', '[0-9]+');

    // API: جلب الوحدات المتاحة للصرف لصنف معين في مخزن معين (للنظام القديم)
    Route::get('/available-units/{productId}/{warehouseId}', [ProjectDispatchController::class, 'getAvailableUnits'])
        ->name('available-units');

    // API: جلب وحدات المشروع لمخزن معين (للنظام الجديد)
    Route::get('/warehouse-units/{warehouseId}', [ProjectDispatchController::class, 'getWarehouseUnits'])
        ->name('warehouse-units');

    // API: جلب الكمية المتاحة لصنف في وحدة مشروع (للنظام الجديد)
    Route::get('/product-availability/{productId}/{projectUnitId}', [ProjectDispatchController::class, 'getProductAvailability'])
        ->name('product-availability');
});

// ==================== إذونات صرف المشاريع المجمعة (Project Multi Dispatches) ====================

Route::prefix('project-multi-dispatches')->name('project-multi-dispatches.')->middleware(['auth', 'permission:أذن صرف خامات'])->group(function () {

    // عرض قائمة إذونات الصرف المجمعة (مشترك مع النظام العادي)
    Route::get('/', [ProjectMultiDispatchController::class, 'index'])
        ->name('index');

    // إنشاء إذن صرف مجمع جديد
    Route::get('/create', [ProjectMultiDispatchController::class, 'create'])
        ->name('create');

    // حفظ إذن صرف مجمع جديد
    Route::post('/store', [ProjectMultiDispatchController::class, 'store'])
        ->name('store');

    // عرض تفاصيل إذن صرف مجمع
    Route::get('/{id}', [ProjectMultiDispatchController::class, 'show'])
        ->name('show')
        ->where('id', '[0-9]+');

    Route::delete('/{id}', [ProjectMultiDispatchController::class, 'destroy'])
        ->name('destroy')
        ->where('id', '[0-9]+');

    // API: جلب وحدات المشروع لمخزن معين (نفس الـ endpoint للنظام العادي)
    Route::get('/warehouse-units/{warehouseId}', [ProjectMultiDispatchController::class, 'getWarehouseUnits'])
        ->name('warehouse-units');

    // API: جلب الكمية المتاحة لصنف في وحدة مشروع (نفس الـ endpoint للنظام العادي)
    Route::get('/product-availability/{productId}/{projectUnitId}', [ProjectMultiDispatchController::class, 'getProductAvailability'])
        ->name('product-availability');
});


// في web.php
Route::middleware('permission:مرتجع صرف خامات')->group(function () {
Route::get('/project-dispatch-returns/create-direct-simple', [ProjectDispatchReturnController::class, 'createDirectSimple'])
    ->name('project-dispatch-returns.create-direct-simple');

Route::post('/project-dispatch-returns/store-direct-simple', [ProjectDispatchReturnController::class, 'storeDirectSimple'])
    ->name('project-dispatch-returns.store-direct-simple');
    
// Routes للمرتجع
Route::prefix('project-dispatch-returns')->name('project-dispatch-returns.')->group(function () {
    Route::get('/', [ProjectDispatchReturnController::class, 'index'])->name('index');
    Route::get('/create', [ProjectDispatchReturnController::class, 'create'])->name('create');
    Route::post('/', [ProjectDispatchReturnController::class, 'store'])->name('store');
    Route::get('/{id}', [ProjectDispatchReturnController::class, 'show'])->name('show');
    Route::get('/{id}/print', [ProjectDispatchReturnController::class, 'print'])->name('print');
    
    // AJAX routes
    Route::get('/warehouse-units/{warehouseId}', [ProjectDispatchReturnController::class, 'getWarehouseUnits'])
        ->name('warehouse-units');
    Route::get('/returnable-products/{projectUnitId}', [ProjectDispatchReturnController::class, 'getReturnableProducts'])
        ->name('returnable-products');
    Route::get('/product-info/{productId}/{projectUnitId}', [ProjectDispatchReturnController::class, 'getProductInfo'])
        ->name('product-info');
});
});




// عروض الموردين
Route::middleware('permission:عروض الأسعار')->prefix('quotations/{quotation}')->group(function () {
    // صفحة واحدة لإدخال جميع العروض
    Route::get('/supplier-offers', [SupplierQuotationController::class, 'index'])
        ->name('supplier-quotations.index');
    
    // حفظ جميع العروض دفعة واحدة
    Route::post('/supplier-offers', [SupplierQuotationController::class, 'store'])
        ->name('supplier-quotations.store');
    
    // حذف عرض مورد
    Route::delete('/supplier-offers/{supplier}', [SupplierQuotationController::class, 'destroy'])
        ->name('supplier-quotations.destroy');
    
    // صفحة المقارنة
    Route::get('/supplier-offers/compare', [SupplierQuotationController::class, 'compare'])
        ->name('supplier-quotations.compare');
    
    // إغلاق المقارنة
    Route::post('/supplier-offers/close-comparison', [SupplierQuotationController::class, 'closeComparison'])
        ->name('supplier-quotations.close-comparison');
});

// تقرير المقارنات
Route::get('/supplier-quotations/comparisons-report', [SupplierQuotationController::class, 'comparisonsReport'])
    ->middleware('permission:تقرير مقارنة العروض')
    ->name('supplier-quotations.comparisons-report');
    
/*
    |-----------------------
    | تحويل توزيعات الأصناف
    |-----------------------
    */
Route::prefix('project-unit-transfers')->middleware('permission:تحويل بين الوحدات')->group(function () {
    Route::get('/', [ProjectUnitTransferController::class, 'index'])->name('project-unit-transfers.index');
    Route::get('/create', [ProjectUnitTransferController::class, 'create'])->name('project-unit-transfers.create');
    Route::post('/', [ProjectUnitTransferController::class, 'store'])->name('project-unit-transfers.store');
    
   
    
    Route::get('/available-quantity', [ProjectUnitTransferController::class, 'getAvailableQuantity'])
        ->name('project-unit-transfers.available-quantity');
         // عرض تحويل معين
    Route::get('/{transfer}', [ProjectUnitTransferController::class, 'show'])
        ->name('project-unit-transfers.show');
        
        // routes/web.php

Route::get('/warehouse-transfers/print-categories', [ProjectUnitTransferController::class, 'printCategories'])
    ->name('warehouse_transfers.print_categories');
});

// تقارير مخزون المشاريع
// تقارير مخزون المشاريع
Route::prefix('project-stocks-reports')->name('project-stocks-reports.')->middleware('permission:التقرير الشامل|حركة صنف|توزيعات المخزون|تقرير توزيعات الأصناف')->group(function () {
    Route::get('/', [ProjectReportController::class, 'index'])->name('index');
    Route::get('/distributions/{productId}', [ProjectReportController::class, 'getProductDistributions'])->name('distributions');

Route::get('categories-by-project', [ProjectReportController::class, 'getCategoriesByProject'])
    ->name('categories-by-project');

Route::get('products-by-project', [ProjectReportController::class, 'getProductsByProject'])
    ->name('products-by-project');
    
    

    Route::get('/products-by-category', [ProjectReportController::class, 'getProductsByCategory'])->name('products-by-category');

  Route::get('/units-by-project', [ProjectReportController::class, 'getUnitsByProject'])->name('units-by-project');
    
    
    // إضافة هذه الروتات لتجنب التعارض
    Route::get('/products/list', [ProjectReportController::class, 'getProductsList'])->name('products.list');


    // ===== النظام الثاني: تقرير مخزون الوحدة =====
    Route::get('/unit-stocks', [ProjectReportController::class, 'unitIndex'])->name('unit-stocks')
        ->middleware('permission:توزيعات المخزون');
    Route::get('/unit-products/{unitId}', [ProjectReportController::class, 'getUnitProducts'])->name('unit-products');
    Route::get('/units/list', [ProjectReportController::class, 'getUnitsList'])->name('units.list');
    Route::get('reports/product-movement', [ProjectReportController::class, 'productMovement'])->name('product-movement')
        ->middleware('permission:حركة صنف');
    
    
         // 🔴 التقرير المصفوفي الجديد
    Route::get('/matrix', [ProjectReportController::class, 'comprehensiveMatrix'])
        ->name('matrix')
        ->middleware('permission:التقرير الشامل');
    
    Route::get('/matrix/data', [ProjectReportController::class, 'getMatrixData'])
        ->name('matrix.data')
        ->middleware('permission:التقرير الشامل');
    
    // رابط لجلب الوحدات حسب المخزن
    Route::get('/units-by-category', [ProjectReportController::class, 'getUnitsByCategory'])
        ->name('units-by-category');
});


// ============================================
// 🔴 تقارير مقارنة المخازن مع الوحدات - التقرير الجديد
// ============================================
Route::prefix('reports/project-stocks/compare')->name('project-stocks-reports.compare.')->middleware('permission:مقارنة أرصدة المخازن مع الوحدات')->group(function () {
    // 1. صفحة عرض التقرير الرئيسية
    Route::get('/', [ProjectReportController::class, 'compareStocks'])
        ->name('stocks');
    
    // 2. جلب بيانات التقرير (لـ Ajax)
    Route::get('/data', [ProjectReportController::class, 'getCompareStocksData'])
        ->name('data');
    
    // 3. تصدير التقرير إلى Excel
    Route::get('/export', [ProjectReportController::class, 'exportCompareStocks'])
        ->name('export');
    
    // 4. جلب قائمة المنتجات للفلتر (اختياري)
    Route::get('/products-list', [ProjectReportController::class, 'getProductsList'])
        ->name('products.list');
});

// ============================================
// روابط سريعة للوصول (اختياري)
// ============================================
Route::get('/compare-stocks', function () {
    return redirect()->route('project-stocks-reports.compare.stocks');
})->name('compare.stocks.quick');
// في web.php، أضف:
Route::get('/simple-net-transfers', [ProjectReportController::class, 'simpleNetTransfers'])
    ->middleware('permission:التحويلات النشطة')
    ->name('reports.simple-net-transfers');

Route::get('/get-simple-net-transfers', [ProjectReportController::class, 'getSimpleNetTransfers'])
    ->middleware('permission:التحويلات النشطة')
    ->name('reports.get-simple-net-transfers');
    
    
 
    
    
    
    
// جلب قائمة المنتجات للتقارير
Route::get('/products/list', function() {
    $products = \App\Models\Product::select('id', 'name', 'barcodes')
        ->orderBy('name')
        ->get()
        ->map(function($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'barcodes' => $product->barcodes
            ];
        });
    
    return response()->json(['products' => $products]);
})->name('products.list');
    /*
    |-----------------------
    | إدارة أذونات الصرف
    |-----------------------
    */

    Route::get('/get/project/units/{warehouse_id}', [ProjectDispatchController::class, 'getWarehouseUnits'])->name('get.project.units')
        ->middleware('permission:أذن صرف خامات|مرتجع صرف خامات|إدارة طلب المواد|تحويل بين الوحدات|إضافة العهد');

   /*
|--------------------------------------------------------------------------
| إدارة نقل المخزون بين المخازن والوحدات
|--------------------------------------------------------------------------
*/
    Route::get('/warehouse_transfers/categories-data', [WarehouseTransferController::class, 'getCategoriesData'])->name('warehouse_transfers.categories_data')
        ->middleware('permission:التحويل بين المخازن|تنبيهات التحويلات');


Route::middleware('permission:التحويل بين المخازن|تنبيهات التحويلات')->group(function () {
// الروت الأساسية
Route::resource('warehouse_transfers', WarehouseTransferController::class);
// صفحة قائمة التحويلات
Route::get('transfers', [WarehouseTransferController::class, 'Transfers'])
    ->name('warehouse_transfers.Transfers');
// دوال AJAX الجديدة (تستخدم query parameters)
Route::get('/warehouse-transfers/ajax/get-units', [WarehouseTransferController::class, 'getUnitsByWarehouse'])
    ->name('warehouse_transfers.get_units');
    
Route::get('/warehouse-transfers/ajax/get-available-products', [WarehouseTransferController::class, 'getAvailableProducts'])
    ->name('warehouse_transfers.get_available_products');
    
Route::get('/warehouse-transfers/ajax/get-product-stock', [WarehouseTransferController::class, 'getProductStock'])
    ->name('warehouse_transfers.get_product_stock');

// دوال AJAX القديمة (للتوافق)
Route::get('/warehouse-transfers/ajax/get-products', [WarehouseTransferController::class, 'getProductsByWarehouse'])
    ->name('warehouse_transfers.get_products');
    
Route::get('/warehouse-transfers/ajax/get-stock', [WarehouseTransferController::class, 'getStock'])
    ->name('warehouse_transfers.get_stock');

// التحكم بالحالة
Route::post('warehouse_transfers/{transfer}/approve', [WarehouseTransferController::class, 'approve'])
    ->name('warehouse_transfers.approve');
    
Route::post('warehouse_transfers/{transfer}/reject', [WarehouseTransferController::class, 'reject'])
    ->name('warehouse_transfers.reject');

// تحديث الحالة (للمسؤولين)
Route::patch('warehouse_transfers/{transfer}/update-status', [WarehouseTransferController::class, 'updateStatus'])
    ->name('warehouse_transfers.update_status');

// الإرسال والاستلام
Route::patch('warehouse_transfers/{transfer}/dispatch', [WarehouseTransferController::class, 'dispatch'])
    ->name('warehouse_transfers.dispatch');
    
Route::patch('warehouse_transfers/{transfer}/receive', [WarehouseTransferController::class, 'receive'])
    ->name('warehouse_transfers.receive');

// التقارير والطباعة
Route::get('warehouse_transfers/{transfer}/print', [WarehouseTransferController::class, 'print'])
    ->name('warehouse_transfers.print');
    
Route::get('warehouse_transfers/report', [WarehouseTransferController::class, 'report'])
    ->name('warehouse_transfers.report');

// الإحصائيات
Route::get('/warehouse-transfers/ajax/dashboard-stats', [WarehouseTransferController::class, 'getDashboardStats'])
    ->name('warehouse_transfers.dashboard_stats');

// الاستعادة والحذف النهائي
Route::post('/warehouse_transfers/{transfer}/restore', [WarehouseTransferController::class, 'restore'])
    ->name('warehouse_transfers.restore');
    
Route::delete('/warehouse_transfers/{transfer}/force-delete', [WarehouseTransferController::class, 'forceDelete'])
    ->name('warehouse_transfers.force_delete');
    // جلب البيانات التفصيلية للتبويب الثاني
Route::get('/warehouse-transfers/details-data', [WarehouseTransferController::class, 'getDetailsData'])
    ->name('warehouse_transfers.details_data');
    
    Route::get('/warehouse-transfers/print-categories-report', [WarehouseTransferController::class, 'printCategoriesReport'])
    ->name('warehouse_transfers.print_categories_report');
});
    
    /*
    |-----------------------
    | تغيير اللغة
    |-----------------------
    */
    Route::get('/change-language/{lang}', function ($lang) {
        if (in_array($lang, ['en', 'ar'])) {
            session(['locale' => $lang]);
        }
        return redirect()->back();
    })->name('change.language');

    /*
    |-----------------------
    | إدارة فواتير الشراء (محلية وأجنبية)
    |-----------------------
    */
// ============================================
// إدارة العهد
// ============================================

Route::get('/custodies/statement', [CustodyController::class, 'statementPage'])
    ->middleware('permission:كشف حساب العهد')
    ->name('custodies.statement_page');
Route::get('/custodies/holders-report', [CustodyController::class, 'holdersReport'])
    ->middleware('permission:تقرير حاملي العهد')
    ->name('custodies.holders_report');

Route::middleware('permission:إضافة العهد')->group(function () {
    Route::get('/custodies/get-products-by-warehouse', [CustodyController::class, 'getProductsByWarehouse'])
        ->name('custodies.get_products_by_warehouse');
    Route::get('/custodies/get-units/{warehouseId}', [CustodyController::class, 'getUnitsByWarehouse'])
        ->name('custodies.get_units_by_warehouse');
    Route::post('/custodies/store-custody-holder', [CustodyController::class, 'storeCustodyHolder'])
        ->name('custodies.store_custody_holder');
    Route::get('/custodies/{custody}/print', [CustodyController::class, 'print'])
        ->name('custodies.print');
    Route::resource('custodies', CustodyController::class)->except(['edit', 'update', 'destroy']);
});

Route::get('/impersonation', [ImpersonationController::class, 'index'])->name('impersonation.index');
Route::post('/impersonation/stop', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
Route::post('/impersonation/{user}', [ImpersonationController::class, 'start'])->name('impersonation.start');

Route::middleware('permission:إدارة السقالات')->group(function () {
    Route::get('/scaffolds', [ScaffoldController::class, 'index'])->name('scaffolds.index');
    Route::post('/scaffolds', [ScaffoldController::class, 'store'])->name('scaffolds.store');
    Route::put('/scaffolds/{id}', [ScaffoldController::class, 'update'])->name('scaffolds.update');
    Route::delete('/scaffolds/{id}', [ScaffoldController::class, 'destroy'])->name('scaffolds.destroy');
    Route::post('/scaffolds/update-balance', [ScaffoldController::class, 'updateBalance'])->name('scaffolds.update-balance');
    Route::post('/scaffolds/transfer', [ScaffoldController::class, 'transfer'])->name('scaffolds.transfer');
    Route::get('/scaffolds/get-balance/{scaffoldId}/{warehouseId}', [ScaffoldController::class, 'getBalance'])->name('scaffolds.get-balance');
    Route::get('/scaffolds/report', [ScaffoldController::class, 'report'])->name('scaffolds.report');
    Route::get('/scaffolds/report-with-assemblies', [ScaffoldController::class, 'reportWithAssemblies'])->name('scaffolds.report.assemblies');
    Route::get('/scaffolds/assemblies', [ScaffoldController::class, 'assembliesIndex'])->name('scaffolds.assemblies.index');
    Route::post('/scaffolds/assemblies/store', [ScaffoldController::class, 'assembliesStore'])->name('scaffolds.assemblies.store');
    Route::put('/scaffolds/assemblies/update/{id}', [ScaffoldController::class, 'assembliesUpdate'])->name('scaffolds.assemblies.update');
    Route::delete('/scaffolds/assemblies/delete/{id}', [ScaffoldController::class, 'assembliesDestroy'])->name('scaffolds.assemblies.destroy');
    Route::get('/scaffolds/assemblies/{id}/json', [ScaffoldController::class, 'getAssemblyJson'])->name('scaffolds.assemblies.json');
    Route::get('/scaffolds/{id}/movements', [ScaffoldController::class, 'movements'])->name('scaffolds.movements');
});

Route::middleware('permission:استرجاع العهد')->group(function () {
    Route::get('/custody-movements', [CustodyMovementController::class, 'index'])->name('custody_returns.index');
    Route::get('/custody-movements/create', [CustodyMovementController::class, 'create'])->name('custody_returns.create');
    Route::post('/custody-movements', [CustodyMovementController::class, 'store'])->name('custody_returns.store');
    Route::get('/custody-damages', [CustodyMovementController::class, 'damagesReport'])->name('custody_damages.report');
    Route::get('/custody-movements/{movement}', [CustodyMovementController::class, 'show'])->name('custody_returns.show');
});



        Route::get('damaged_items/report', [DamagedItemsController::class, 'report'])->name('damaged_items.report');
        Route::get('damaged_items/available-products/{warehouseId}', [DamagedItemsController::class, 'getAvailableProducts'])
            ->name('damaged_items.available_products');
    Route::resource('damaged_items', DamagedItemsController::class);

    
  

    
        Route::middleware('permission:منظومة')->group(function () {
        Route::get('project_requirements/get-project-units/{warehouse_id}', [ProjectRequirementsController::class, 'getProjectUnits'])->name('project_requirements.getProjectUnits');
        Route::get('project_requirements/get-products-by-category/{category_id}', [ProjectRequirementsController::class, 'getProductsByCategory'])->name('project_requirements.getProductsByCategory');
        Route::get('project_requirements/get-requirements-by-category/{warehouse_id}/{project_unit_id?}/{category_id?}', [ProjectRequirementsController::class, 'getRequirementsByCategory'])->name('project_requirements.getRequirementsByCategory');
        Route::get('project_requirements', [ProjectRequirementsController::class, 'index'])->name('project_requirements.index');
        Route::get('project_requirements/create', [ProjectRequirementsController::class, 'create'])->name('project_requirements.create');
        Route::post('project_requirements', [ProjectRequirementsController::class, 'store'])->name('project_requirements.store');
        Route::get('project_requirements/{warehouse_id}/{project_unit_id?}', [ProjectRequirementsController::class, 'showItems'])->name('project_requirements.showItems');
        Route::post('project_requirements/{warehouse_id}/{project_unit_id?}', [ProjectRequirementsController::class, 'updateItems'])->name('project_requirements.updateItems');
        Route::delete('project_requirements/{id}', [ProjectRequirementsController::class, 'destroy'])->name('project_requirements.destroy');
        });
    
    // طلبات الشراء الداخلى و الخارجي


// إزالة الروت القديم للنوع (داخلي/خارجي)
Route::middleware('permission:إدارة طلب المواد')->group(function () {
Route::get('/purchase-requests/create/{type}', [PurchaseRequestController::class, 'create']);

// إضافة الروت الجديد بدون نوع
Route::get('/purchase-requests/create', [PurchaseRequestController::class, 'create'])->name('purchase_requests.create');

// الروت الجديد لتاريخ الحالات
Route::get('/purchase-requests/{id}/status-history', [PurchaseRequestController::class, 'getStatusHistory'])->name('purchase_requests.status_history');

// في routes/web.php
Route::get('/get-product-stock', [PurchaseRequestController::class, 'getProductStock'])->name('get.product.stock');


Route::get('/purchase-requests/project-units', [PurchaseRequestController::class, 'getProjectUnits'])
     ->name('purchase_requests.project_units');
     
     
     Route::get('/products-by-category', [PurchaseRequestController::class, 'getProductsByCategory'])->name('products.by.category');
     
// باقي الروتس تبقى كما هي
Route::get('/purchase-requests', [PurchaseRequestController::class, 'index'])->name('purchase_requests.index');
Route::post('/purchase-requests', [PurchaseRequestController::class, 'store'])->name('purchase_requests.store');
Route::get('/purchase-requests/{id}', [PurchaseRequestController::class, 'show'])->name('purchase_requests.show');
Route::get('/purchase-requests/{id}/edit', [PurchaseRequestController::class, 'edit'])->name('purchase_requests.edit');
Route::put('/purchase-requests/{id}', [PurchaseRequestController::class, 'update'])->name('purchase_requests.update');
Route::delete('/purchase-requests/{id}', [PurchaseRequestController::class, 'destroy'])->name('purchase_requests.destroy');
Route::post('/purchase-requests/{id}/update-status', [PurchaseRequestController::class, 'updateStatus'])->name('purchase_requests.updateStatus');
// Update existing purchase requests routes to include procurement
Route::prefix('purchase-requests')->name('purchase_requests.')->group(function () {
    
    // New route for procurement
    Route::get('/{id}/procure', [PurchaseRequestController::class, 'showProcurement'])->name('procurement');
});

Route::get('purchase-requests/{id}/export-excel', [PurchaseRequestController::class, 'exportExcel'])
     ->name('purchase_requests.export.excel');
});

// طلبات التحويل بين النخازن

Route::prefix('transfer-requests')->name('transfer-requests.')->middleware('permission:طلبات التحويل')->group(function () {
    
    // AJAX
    Route::get('/get-stock', [TransferRequestController::class, 'getStock'])->name('get-stock');
    Route::get('/get-products', [TransferRequestController::class, 'getProducts'])->name('get-products');
    
    Route::get('/', [TransferRequestController::class, 'index'])->name('index');
    Route::get('/create', [TransferRequestController::class, 'create'])->name('create');
    Route::post('/', [TransferRequestController::class, 'store'])->name('store');
    Route::get('/{id}', [TransferRequestController::class, 'show'])->name('show');
    Route::post('/{id}/approve', [TransferRequestController::class, 'approve'])->name('approve');
    Route::get('/{id}/edit', [TransferRequestController::class, 'edit'])->name('edit');
    Route::put('/{id}', [TransferRequestController::class, 'update'])->name('update');
    Route::delete('/{id}', [TransferRequestController::class, 'destroy'])->name('destroy');

});

    // تقرير عام الحركة المخزنية
    Route::get('/stock-movements-report', [StockMovementReportController::class, 'index'])->name('stock_movements_report.index')
        ->middleware('permission:تقرير عام');



// Routes for Goods Receipts
    Route::prefix('goods-receipts')->name('goods-receipts.')->group(function () {
        Route::middleware('permission:إضافة أذن إستلام خامات')->group(function () {
            Route::get('/', [GoodsReceiptController::class, 'index'])->name('index');
            Route::get('/create/{order}', [GoodsReceiptController::class, 'create'])->name('create');
            Route::post('/store/{order}', [GoodsReceiptController::class, 'store'])->name('store');
        });
        Route::middleware('permission:قائمة أذون الإستلام|إضافة أذن إستلام خامات')->group(function () {
            Route::get('/list', [GoodsReceiptController::class, 'list'])->name('list');
            Route::get('/track/{order}', [PurchaseOrderController::class, 'trackReceipt'])->name('track');
            Route::get('/{id}/print', [GoodsReceiptController::class, 'print'])->name('print');
            Route::get('/{id}/export-excel', [GoodsReceiptController::class, 'exportExcel'])->name('export.excel');
            Route::get('/{receipt}', [GoodsReceiptController::class, 'show'])->name('show');
            Route::delete('/{receipt}', [GoodsReceiptController::class, 'destroy'])->name('destroy');
        });
});

// تقارير الاستلامات (خارج المجموعة لتجنب التعارض)
Route::prefix('goods-receipts/reports')->name('goods_receipts.reports.')->group(function () {
    Route::get('/order-receipt-mix', [GoodsReceiptController::class, 'reportByOrderAndReceipt'])->name('order-receipt-mix')
        ->middleware('permission:تقرير التوريدات العام');
    Route::get('/by-warehouse', [GoodsReceiptController::class, 'reportByWarehouse'])->name('by-warehouse')
        ->middleware('permission:تقرير الاستلام بالمخزن');
    Route::get('/by-warehouse/print', [GoodsReceiptController::class, 'printReportByWarehouse'])->name('by-warehouse.print')
        ->middleware('permission:تقرير الاستلام بالمخزن');
    Route::get('/by-product', [GoodsReceiptController::class, 'reportByProduct'])->name('by-product')
        ->middleware('permission:تقرير الاستلام بالصنف');
    Route::get('/by-product/print', [GoodsReceiptController::class, 'printReportByProduct'])->name('by-product.print')
        ->middleware('permission:تقرير الاستلام بالصنف');
});

// ⚠️ Routes مؤقتة - سيتم حذفها بعد الانتهاء
Route::prefix('temp')->middleware('permission:مدير المخزن')->group(function () {
    Route::get('/balance-migration', [BalanceMigrationController::class, 'index'])
        ->name('temp.balance.index');
    
    Route::get('/get-units/{projectId}', [BalanceMigrationController::class, 'getUnits'])
        ->name('temp.get.units');
    
    Route::get('/get-products/{categoryId}', [BalanceMigrationController::class, 'getProducts'])
        ->name('temp.get.products');
    
    Route::post('/balance-migrate', [BalanceMigrationController::class, 'migrate'])
        ->name('temp.balance.migrate');
});



// Purchase Orders Routes
Route::prefix('purchase-orders')->name('purchase_orders.')->middleware('permission:إدارة التوريدات')->group(function () {
    
    // Main routes
    Route::get('/', [PurchaseOrderController::class, 'index'])->name('index');
    Route::get('/create', [PurchaseOrderController::class, 'create'])->name('create');
    Route::post('/', [PurchaseOrderController::class, 'store'])->name('store');
    Route::get('/{id}', [PurchaseOrderController::class, 'show'])->name('show');
    Route::get('/{id}/print', [PurchaseOrderController::class, 'print'])->name('print');
    
    // Status update
    Route::post('/{id}/update-status', [PurchaseOrderController::class, 'updateStatus'])->name('update-status');
    
    // AJAX routes
    Route::get('/pending-items/{purchaseRequestId}', [PurchaseOrderController::class, 'getPendingItems'])->name('pending-items');
    Route::get('/last-price/{productId}/{supplierId}', [PurchaseOrderController::class, 'getLastPrice'])->name('last-price');
    
    // ✅ **الـ Routes الجديدة للأسعار**
    Route::get('/quotation/{quotation}/supplier/{supplier}/item/{item}/price', 
        [PurchaseOrderController::class, 'getItemPrice'])->name('get-item-price');
    
    Route::get('/quotation/{quotation}/supplier/{supplier}/prices',
        [PurchaseOrderController::class, 'getSupplierPrices'])->name('get-supplier-prices');
});
Route::get('/exchange-rate/{fromCurrency}/{toCurrency}', 
    [PurchaseOrderController::class, 'getExchangeRate'])
    ->middleware('permission:إدارة التوريدات|عروض الأسعار')
    ->name('exchange-rate.get');
    
        // متابعة استلام أمر توريد
Route::get('/purchase-orders/{id}/track-receipt', [PurchaseOrderController::class, 'trackReceipt'])
    ->middleware('permission:إدارة التوريدات|إضافة أذن إستلام خامات|قائمة أذون الإستلام')
    ->name('purchase_orders.track_receipt');
    
       Route::get('/purchase-orders/{id}/edit', [PurchaseOrderController::class, 'edit'])
        ->middleware('permission:إدارة التوريدات')
        ->name('purchase_orders.edit');
    
    Route::put('/purchase-orders/{id}', [PurchaseOrderController::class, 'update'])
        ->middleware('permission:إدارة التوريدات')
        ->name('purchase_orders.update');
        
        // ضمن مجموعة routes المحمية بالمصادقة (Route::middleware('auth'))
Route::delete('purchase_orders/{purchase_order}', [PurchaseOrderController::class, 'destroy'])
    ->middleware('permission:إدارة التوريدات')
    ->name('purchase_orders.destroy');
    
    

// إضافة Route جديدة لجلب أسعار المورد لأمر التوريد
Route::post('/purchase-orders/get-supplier-prices', [PurchaseOrderController::class, 'getSupplierPricesForOrder'])
    ->middleware('permission:إدارة التوريدات')
    ->name('purchase_orders.get_supplier_prices');
        
        
        
// Quotations Routes
Route::middleware('permission:عروض الأسعار')->group(function () {
Route::resource('quotations', QuotationController::class);
Route::get('quotations/{id}/print', [QuotationController::class, 'print'])->name('quotations.print');
Route::post('quotations/{id}/mark-sent', [QuotationController::class, 'markAsSent'])->name('quotations.mark-sent');
Route::get('quotations/{quotationId}/available-items', [QuotationController::class, 'getAvailableItems'])->name('quotations.available-items');
Route::get('quotations/available/list', [QuotationController::class, 'getAvailableQuotations'])->name('quotations.available-list');
Route::delete('quotations/{quotation}', [QuotationController::class, 'destroy'])->name('quotations.destroy');
});


});


Route::middleware(['auth', 'permission:تقرير بالحركات المخزنية'])->group(function () {
    Route::get('/stock-movements-report-print',
        [StockMovementPrintController::class, 'index'])
        ->name('stock_movements_report_print.index');
});
/*
|--------------------------------------------------------------------------
| تضمين ملف توجيهات المصادقة
| يتم تعطيله لأننا عرفنا مسارات تسجيل الدخول يدويًا
|--------------------------------------------------------------------------
*/
require __DIR__ . '/auth.php';