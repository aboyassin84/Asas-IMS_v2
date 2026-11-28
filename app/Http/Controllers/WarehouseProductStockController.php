<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\Category;
use App\Models\CustodyItem;
use App\Models\WarehouseProductStock;
use Illuminate\Http\Request;
use App\Helpers\DecimalHelper;
use Illuminate\Support\Facades\DB;

class WarehouseProductStockController extends Controller
{
    /**
     * عرض مخزون المنتجات للمخازن المعينة للمستخدم
     */
    public function index(Request $request)
{
    
    $categories = Category::all();
    $userWarehouses = Warehouse::all();

    $stocks = WarehouseProductStock::query()
        ->whereIn('warehouse_id', $userWarehouses->pluck('id'));

    // فلترة حسب المخزن
    if ($request->has('warehouse_id') && $request->warehouse_id !== 'all') {
        $stocks->where('warehouse_id', $request->warehouse_id);
        if (!$userWarehouses->pluck('id')->contains($request->warehouse_id)) {
            return redirect()->route('warehouse_product_stocks.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }
    }

    // فلترة حسب الفئة
    if ($request->has('category_id') && $request->category_id !== 'all') {
        $stocks->whereHas('product', function ($query) use ($request) {
            $query->where('category_id', $request->category_id);
        });
    }

    // جلب البيانات مع العلاقات - هذا هو الجزء المعدل
    $stocks = $stocks->with([
        'product' => function ($query) {
            $query->select('id', 'name', 'barcodes', 'category_id', 'unit');
        },
        'product.category', // تحميل علاقة الفئة مع المنتج
        'warehouse'
    ])->get();

    $this->attachOpenCustodyQuantities($stocks, $userWarehouses->pluck('id'));

    if ($userWarehouses->isEmpty()) {
        return view('Products_Stock', compact('stocks', 'userWarehouses', 'categories'))
            ->with('error', 'لم يتم تعيين أي مخازن لك.');
    }

    return view('Products_Stock', compact('stocks', 'userWarehouses', 'categories'));
}

    /**
     * عرض نموذج إضافة مخزون جديد
     */
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses; // المخازن المعينة للمستخدم
        $products = \App\Models\Product::all(); // جلب جميع المنتجات
        $categories = Category::all(); // جلب جميع الفئات

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('warehouse_product_stocks.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        return view('warehouse_product_stocks.create', compact('userWarehouses', 'products', 'categories'));
    }

    /**
     * تخزين مخزون جديد
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'stock' => 'required|numeric|min:0|decimal:0,3',
            'minimum_stock' => 'required|numeric|min:0|decimal:0,3',
            'batch_number' => 'nullable|string',
            'expiry_date' => 'nullable|date',
            'last_incoming_stock' => 'numeric|min:0|decimal:0,3',
            'last_outgoing_stock' => 'numeric|min:0|decimal:0,3',
            'stock_status' => 'required|in:in_stock,low_stock,out_of_stock',
        ]);

        if (!auth()->user()->warehouses->pluck('id')->contains($validated['warehouse_id'])) {
            return back()->withErrors(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.']);
        }

        WarehouseProductStock::create($validated);
        

        return redirect()->route('warehouse_product_stocks.index')->with('success', 'تمت إضافة المخزون بنجاح');
    }

    /**
     * عرض تفاصيل سجل المخزون
     */
    public function show(WarehouseProductStock $warehouseProductStock)
    {
        // التحقق من أن المخزن معين للمستخدم
        if (!auth()->user()->warehouses->pluck('id')->contains($warehouseProductStock->warehouse_id)) {
            return redirect()->route('warehouse_product_stocks.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        return view('warehouse_product_stocks.show', compact('warehouseProductStock'));
    }

    /**
     * عرض نموذج تعديل سجل المخزون
     */
    public function edit(WarehouseProductStock $warehouseProductStock)
    {
        // التحقق من أن المخزن معين للمستخدم
        if (!auth()->user()->warehouses->pluck('id')->contains($warehouseProductStock->warehouse_id)) {
            return redirect()->route('warehouse_product_stocks.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        $userWarehouses = auth()->user()->warehouses; // المخازن المعينة للمستخدم
        $products = \App\Models\Product::all(); // جلب جميع المنتجات
        $categories = Category::all(); // جلب جميع الفئات

        return view('warehouse_product_stocks.edit', compact('warehouseProductStock', 'userWarehouses', 'products', 'categories'));
    }

    /**
     * تحديث سجل المخزون
     */
    public function update(Request $request, WarehouseProductStock $warehouseProductStock)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'stock' => 'required|numeric|min:0|decimal:0,3',
            'minimum_stock' => 'required|numeric|min:0|decimal:0,3',
            'batch_number' => 'nullable|string',
            'expiry_date' => 'nullable|date',
            'last_incoming_stock' => 'numeric|min:0|decimal:0,3',
            'last_outgoing_stock' => 'numeric|min:0|decimal:0,3',
            'stock_status' => 'required|in:in_stock,low_stock,out_of_stock',
        ]);

        // التحقق من أن المخزن معين للمستخدم
        if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
            return back()->withErrors(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.']);
        }

        $warehouseProductStock->update([
            'warehouse_id' => $request->warehouse_id,
            'product_id' => $request->product_id,
            'stock' => DecimalHelper::toFloat($request->stock),
            'minimum_stock' => DecimalHelper::toFloat($request->minimum_stock),
            'batch_number' => $request->batch_number,
            'expiry_date' => $request->expiry_date,
            'last_incoming_stock' => DecimalHelper::toFloat($request->last_incoming_stock ?? 0),
            'last_outgoing_stock' => DecimalHelper::toFloat($request->last_outgoing_stock ?? 0),
            'stock_status' => $request->stock_status,
        ]);

        return redirect()->route('warehouse_product_stocks.index')->with('success', 'تم تحديث المخزون بنجاح');
    }

    /**
     * حذف سجل المخزون
     */
    public function destroy(WarehouseProductStock $warehouseProductStock)
    {
        // التحقق من أن المخزن معين للمستخدم
        if (!auth()->user()->warehouses->pluck('id')->contains($warehouseProductStock->warehouse_id)) {
            return redirect()->route('warehouse_product_stocks.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        $warehouseProductStock->delete();
        return redirect()->route('warehouse_product_stocks.index')->with('success', 'تم حذف المخزون بنجاح');
    }

    private function attachOpenCustodyQuantities($stocks, $warehouseIds): void
    {
        if ($stocks->isEmpty()) {
            return;
        }

        $remainingSql = 'custody_items.quantity - custody_items.returned_qty - custody_items.damaged_qty - custody_items.transferred_qty';

        $rows = collect();
        if (collect($warehouseIds)->filter()->isNotEmpty()) {
            $rows = CustodyItem::query()
                ->join('custodies', 'custodies.id', '=', 'custody_items.custody_id')
                ->whereIn('custodies.warehouse_id', $warehouseIds)
                ->select([
                    'custodies.warehouse_id',
                    'custody_items.product_id',
                    DB::raw("SUM({$remainingSql}) as in_custody"),
                ])
                ->groupBy('custodies.warehouse_id', 'custody_items.product_id')
                ->havingRaw("SUM({$remainingSql}) > 0.0001")
                ->get();
        }

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->warehouse_id][(int) $row->product_id] = (float) $row->in_custody;
        }

        foreach ($stocks as $stock) {
            $onHand = (float) $stock->stock;
            $inCustody = (float) ($map[(int) $stock->warehouse_id][(int) $stock->product_id] ?? 0);
            $stock->on_hand = $onHand;
            $stock->in_custody = $inCustody;
            $stock->gross_stock = DecimalHelper::add($onHand, $inCustody);
        }
    }
}