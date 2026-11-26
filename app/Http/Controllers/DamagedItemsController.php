<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Warehouse;
use App\Models\StockMovement;
use App\Models\DamagedItem;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Helpers\DecimalHelper;

class DamagedItemsController extends Controller
{
    /**
     * عرض قائمة التلفيات
     */
    public function index()
    {
        $userWarehouses = auth()->user()->warehouses;

        $damagedItems = DamagedItem::with('warehouse', 'product')
            ->whereIn('warehouse_id', $userWarehouses->pluck('id'))
            ->latest()
            ->get();

        return view('damaged_items.index', compact('damagedItems', 'userWarehouses'));
    }

    /**
     * عرض صفحة إنشاء سجل تلفيات
     */
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;

        if ($userWarehouses->isEmpty()) {
            return redirect()->route('damaged_items.index')
                ->with('error', 'لم يتم تعيين أي مخازن لك.');
        }

        $products = Product::where('type', 'is_normal')->get();
        return view('damaged_items.create', compact('userWarehouses', 'products'));
    }

    /**
     * تخزين سجل تلفيات جديد
     */
    public function store(Request $request)
    {
        $rules = [
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.001|decimal:0,3',
            'damage_reason' => 'required|string|max:255',
            'damage_date' => 'required|date',
        ];

        $messages = [
            'damage_reason.required' => 'يجب إدخال سبب التلف',
            'quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
        ];

        $validated = $request->validate($rules, $messages);

        if (!auth()->user()->warehouses->pluck('id')->contains($validated['warehouse_id'])) {
            return back()->withErrors(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.']);
        }

        DB::beginTransaction();
        try {
            $product = Product::findOrFail($request->product_id);
            $stock = $product->warehouseStocks()->where('warehouse_id', $request->warehouse_id)->sum(DB::raw('CAST(stock AS DECIMAL(15,3))'));

            if (DecimalHelper::toFloat($request->quantity) > DecimalHelper::toFloat($stock)) {
                throw new \Exception("الكمية المدخلة للمنتج {$product->name} تتجاوز المخزون المتاح ({$stock}).");
            }

            $unitCost = $product->purchase_price;
            $totalCost = DecimalHelper::calculateTotal($request->quantity, $unitCost);

            $damagedItem = DamagedItem::create([
                'warehouse_id' => $request->warehouse_id,
                'product_id' => $request->product_id,
                'quantity' => DecimalHelper::toFloat($request->quantity),
                'damage_reason' => $request->damage_reason,
                'damage_date' => $request->damage_date,
                'total_cost' => $totalCost,
                'created_by' => auth()->id(),
            ]);

            // تحديث المخزون
            $product->warehouseStocks()->where('warehouse_id', $request->warehouse_id)
                ->decrement('stock', DecimalHelper::toFloat($request->quantity));

            // تسجيل حركة المخزون
            StockMovement::create([
                'product_id' => $request->product_id,
                'quantity' => -DecimalHelper::toFloat($request->quantity),
                'movement_type' => 'Damage',
                'movement_date' => $request->damage_date,
                'warehouse_id' => $request->warehouse_id,
                'created_by' => auth()->id(),
            ]);

            DB::commit();
            return redirect()->route('damaged_items.index')
                ->with('success', 'تم تسجيل التلفيات بنجاح.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ أثناء تسجيل التلفيات: ', ['message' => $e->getMessage()]);
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض تفاصيل سجل التلفيات
     */
    public function show($id)
    {
        $damagedItem = DamagedItem::with('warehouse', 'product')->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($damagedItem->warehouse_id)) {
            return redirect()->route('damaged_items.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        return view('damaged_items.show', compact('damagedItem'));
    }

    /**
     * عرض صفحة تعديل سجل التلفيات
     */
    public function edit($id)
    {
        $damagedItem = DamagedItem::with('warehouse', 'product')->findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($damagedItem->warehouse_id)) {
            return redirect()->route('damaged_items.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        $userWarehouses = auth()->user()->warehouses;
        $products = Product::where('type', 'is_normal')->get();
        return view('damaged_items.edit', compact('damagedItem', 'userWarehouses', 'products'));
    }

    /**
     * تحديث سجل التلفيات
     */
    public function update(Request $request, $id)
    {
        $rules = [
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|numeric|min:0.001|decimal:0,3',
            'damage_reason' => 'required|string|max:255',
            'damage_date' => 'required|date',
        ];

        $messages = [
            'damage_reason.required' => 'يجب إدخال سبب التلف',
            'quantity.min' => 'الكمية يجب أن تكون أكبر من صفر',
        ];

        $validated = $request->validate($rules, $messages);

        if (!auth()->user()->warehouses->pluck('id')->contains($request->warehouse_id)) {
            return back()->withErrors(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.']);
        }

        try {
            DB::transaction(function () use ($request, $id) {
                $damagedItem = DamagedItem::findOrFail($id);
                $oldQuantity = $damagedItem->quantity;
                $oldProductId = $damagedItem->product_id;
                $oldWarehouseId = $damagedItem->warehouse_id;

                $product = Product::findOrFail($request->product_id);
                $stock = $product->warehouseStocks()->where('warehouse_id', $request->warehouse_id)->sum(DB::raw('CAST(stock AS DECIMAL(15,3))'));

                $adjustedStock = $oldProductId == $request->product_id && $oldWarehouseId == $request->warehouse_id
                    ? DecimalHelper::add($stock, $oldQuantity)
                    : $stock;

                if (DecimalHelper::toFloat($request->quantity) > DecimalHelper::toFloat($adjustedStock)) {
                    throw ValidationException::withMessages([
                        'quantity' => "الكمية المدخلة للمنتج {$product->name} تتجاوز المخزون المتاح ({$adjustedStock}).",
                    ]);
                }

                $unitCost = $product->purchase_price;
                $totalCost = DecimalHelper::calculateTotal($request->quantity, $unitCost);

                // حساب الفرق الصافي في الكمية
                $quantityDiff = DecimalHelper::subtract($oldQuantity, $request->quantity);

                // إذا تغير المنتج أو المخزن
                if ($oldProductId != $request->product_id || $oldWarehouseId != $request->warehouse_id) {
                    // إعادة الكمية القديمة إلى المخزون القديم
                    $oldProduct = Product::findOrFail($oldProductId);
                    $oldProduct->warehouseStocks()->where('warehouse_id', $oldWarehouseId)
                        ->increment('stock', DecimalHelper::toFloat($oldQuantity));

                    StockMovement::create([
                        'product_id' => $oldProductId,
                        'quantity' => DecimalHelper::toFloat($oldQuantity),
                        'movement_type' => 'Damage Reversal',
                        'movement_date' => now(),
                        'warehouse_id' => $oldWarehouseId,
                        'created_by' => auth()->id(),
                    ]);

                    // خصم الكمية الجديدة من المخزون الجديد
                    $product->warehouseStocks()->where('warehouse_id', $request->warehouse_id)
                        ->decrement('stock', DecimalHelper::toFloat($request->quantity));

                    StockMovement::create([
                        'product_id' => $request->product_id,
                        'quantity' => -DecimalHelper::toFloat($request->quantity),
                        'movement_type' => 'Damage',
                        'movement_date' => $request->damage_date,
                        'warehouse_id' => $request->warehouse_id,
                        'created_by' => auth()->id(),
                    ]);
                } else {
                    // إذا لم يتغير المنتج أو المخزن، تحديث المخزون بناءً على الفرق
                    if (DecimalHelper::toFloat($quantityDiff) != 0) {
                        $product->warehouseStocks()->where('warehouse_id', $request->warehouse_id)
                            ->increment('stock', DecimalHelper::toFloat($quantityDiff));

                        StockMovement::create([
                            'product_id' => $request->product_id,
                            'quantity' => DecimalHelper::toFloat($quantityDiff),
                            'movement_type' => $quantityDiff > 0 ? 'Damage Reversal' : 'Damage Adjustment',
                            'movement_date' => $request->damage_date,
                            'warehouse_id' => $request->warehouse_id,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }

                // تحديث سجل التلفيات
                $damagedItem->update([
                    'warehouse_id' => $request->warehouse_id,
                    'product_id' => $request->product_id,
                    'quantity' => DecimalHelper::toFloat($request->quantity),
                    'damage_reason' => $request->damage_reason,
                    'damage_date' => $request->damage_date,
                    'total_cost' => $totalCost,
                ]);
            });

            return redirect()->route('damaged_items.index')
                ->with('success', 'تم تعديل سجل التلفيات بنجاح!');
        } catch (ValidationException $e) {
            Log::error('خطأ في التحقق أثناء تعديل التلفيات: ', $e->errors());
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            Log::error('خطأ أثناء تعديل التلفيات: ', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'حدث خطأ أثناء تعديل التلفيات: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * حذف سجل التلفيات
     */
    public function destroy($id)
    {
        $damagedItem = DamagedItem::findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($damagedItem->warehouse_id)) {
            return redirect()->route('damaged_items.index')
                ->with('error', 'ليس لديك إذن للوصول إلى هذا المخزن.');
        }

        try {
            DB::transaction(function () use ($damagedItem) {
                $product = Product::findOrFail($damagedItem->product_id);
                $product->warehouseStocks()->where('warehouse_id', $damagedItem->warehouse_id)
                    ->increment('stock', DecimalHelper::toFloat($damagedItem->quantity));

                StockMovement::create([
                    'product_id' => $damagedItem->product_id,
                    'quantity' => DecimalHelper::toFloat($damagedItem->quantity),
                    'movement_type' => 'Damage Reversal',
                    'movement_date' => now(),
                    'warehouse_id' => $damagedItem->warehouse_id,
                    'created_by' => auth()->id(),
                ]);

                $damagedItem->delete();
            });

            return redirect()->route('damaged_items.index')
                ->with('success', 'تم حذف سجل التلفيات بنجاح!');
        } catch (\Exception $e) {
            Log::error('خطأ أثناء حذف سجل التلفيات: ', ['message' => $e->getMessage()]);
            return redirect()->route('damaged_items.index')
                ->with('error', 'حدث خطأ أثناء حذف سجل التلفيات: ' . $e->getMessage());
        }
    }

    /**
     * عرض تقرير التلفيات
     */
    public function report(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses;

        $selected_warehouse_id = $request->get('warehouse_id');
        $start_date = $request->get('start_date');
        $end_date = $request->get('end_date');

        $report = null;
        if ($selected_warehouse_id && $userWarehouses->pluck('id')->contains($selected_warehouse_id)) {
            $query = DamagedItem::with(['product', 'warehouse'])
                ->where('warehouse_id', $selected_warehouse_id);

            if ($start_date) {
                $query->where('damage_date', '>=', $start_date);
            }
            if ($end_date) {
                $query->where('damage_date', '<=', $end_date);
            }

            $damagedItems = $query->get();

            $report = [
                'warehouse_name' => $userWarehouses->find($selected_warehouse_id)->name ?? 'غير محدد',
                'items_count' => $damagedItems->count(),
                'total_quantity' => DecimalHelper::toFloat($damagedItems->sum('quantity')),
                'total_value' => DecimalHelper::toFloat($damagedItems->sum('total_cost')),
                'items' => $damagedItems->groupBy('product_id')->map(function ($items) {
                    $firstItem = $items->first();
                    return [
                        'product_name' => $firstItem->product->name ?? 'غير محدد',
                        'quantity' => DecimalHelper::toFloat($items->sum('quantity')),
                        'total_cost' => DecimalHelper::toFloat($items->sum('total_cost')),
                    ];
                })->values()->toArray(),
            ];
        }

        return view('damaged_items.report', compact('report', 'userWarehouses', 'selected_warehouse_id', 'start_date', 'end_date'));
    }

    /**
     * جلب المنتجات المتاحة في المخزن
     */
    public function getAvailableProducts(Request $request, $warehouseId)
    {
        if (!auth()->user()->warehouses->pluck('id')->contains($warehouseId)) {
            return response()->json(['error' => 'ليس لديك إذن للوصول إلى هذا المخزن.'], 403);
        }

        try {
            $products = Product::join('warehouse_product_stocks', 'products.id', '=', 'warehouse_product_stocks.product_id')
                ->where('warehouse_product_stocks.warehouse_id', $warehouseId)
                ->where('products.type', 'is_normal')
                ->where('warehouse_product_stocks.stock', '>', 0)
                ->select(
                    'products.id',
                    'products.name',
                    'products.purchase_price as price',
                    DB::raw('CAST(warehouse_product_stocks.stock AS DECIMAL(15,3)) as stock'),
                    'products.type',
                    'products.barcodes'
                )
                ->get()
                ->map(function ($product) {
                    $stockValue = DecimalHelper::toFloat($product->stock);
                    return [
                        'id' => $product->id,
                        'name' => $product->name,
                        'price' => $product->price,
                        'stock' => $stockValue,
                        'type' => $product->type,
                        'barcodes' => $product->barcodes,
                        'availability' => $stockValue > 0 ? "رصيد: {$stockValue} وحدة" : 'غير متوفر',
                    ];
                });

            return response()->json($products);
        } catch (\Exception $e) {
            Log::error('خطأ أثناء جلب المنتجات للمخزن: ', [
                'message' => $e->getMessage(),
                'warehouse_id' => $warehouseId,
            ]);
            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء جلب المنتجات: ' . $e->getMessage(),
            ], 500);
        }
    }
}