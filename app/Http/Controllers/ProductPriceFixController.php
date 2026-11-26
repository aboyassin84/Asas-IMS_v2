<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\GoodsReceiptItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductPriceFixController extends Controller
{
    public function index(Request $request)
    {
        $productId = $request->query('product_id');
        $productData = null;
        $allReceipts = collect();  // ✅ متغير موحد
        $calculatedPrice = null;
        $totalQty = 0;
        $totalValue = 0;
        $receiptsCount = 0;
        $source = null;

        if ($productId) {
            $product = Product::find($productId);

            if ($product) {
                // ✅ 1. جلب من goods_receipt_items
                $goodsReceipts = GoodsReceiptItem::where('product_id', $productId)
                    ->where('is_cancelled', 0)
                    ->where('unit_price_lyd', '>', 0)
                    ->where('quantity_received', '>', 0)
                    ->with('goodsReceipt')
                    ->get();

                $purchaseInvoices = collect();

                // ✅ 3. دمج الكل في مجموعة واحدة
                $allReceipts = collect();

                // إضافة حركات goods_receipt مع تحديد المصدر
                foreach ($goodsReceipts as $item) {
                    $allReceipts->push([
                        'source' => 'goods_receipt',
                        'source_name' => 'إذن استلام',
                        'document_number' => $item->goodsReceipt->receipt_number ?? '-',
                        'date' => $item->goodsReceipt->receipt_date ?? null,
                        'quantity' => (float) $item->quantity_received,
                        'unit_price' => (float) $item->unit_price_lyd,
                        'total' => (float) $item->total_price_lyd,
                        'item' => $item,
                    ]);
                }

                // إضافة حركات purchase_invoice مع تحديد المصدر
                foreach ($purchaseInvoices as $item) {
                    $allReceipts->push([
                        'source' => 'purchase_invoice',
                        'source_name' => 'فاتورة شراء',
                        'document_number' => $item->purchaseInvoice->invoice_number ?? '-',
                        'date' => $item->purchaseInvoice->invoice_date ?? null,
                        'quantity' => (float) $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                        'total' => (float) $item->subtotal,
                        'item' => $item,
                    ]);
                }

                // ✅ 4. ترتيب حسب التاريخ (الأحدث أولاً)
                $allReceipts = $allReceipts->sortByDesc('date')->values();

                // ✅ 5. حساب الإجماليات
                $totalQty = $allReceipts->sum('quantity');
                $totalValue = $allReceipts->sum('total');
                $receiptsCount = $allReceipts->count();
                $calculatedPrice = $totalQty > 0 ? $totalValue / $totalQty : 0;

                // ✅ 6. تحديد المصدر الأغلب
                $goodsCount = $allReceipts->where('source', 'goods_receipt')->count();
                $invoiceCount = $allReceipts->where('source', 'purchase_invoice')->count();

                if ($goodsCount > 0 && $invoiceCount > 0) {
                    $source = 'both';
                    $source_name = 'كلاهما';
                } elseif ($goodsCount > 0) {
                    $source = 'goods_receipt';
                    $source_name = 'إذن استلام';
                } elseif ($invoiceCount > 0) {
                    $source = 'purchase_invoice';
                    $source_name = 'فاتورة شراء';
                } else {
                    $source = null;
                    $source_name = 'لا يوجد';
                }

                $productData = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'unit' => $product->unit,
                    'category' => $product->category->name ?? '-',
                    'current_price' => (float) $product->purchase_price,
                    'calculated_price' => $calculatedPrice,
                    'total_quantity' => $totalQty,
                    'total_value' => $totalValue,
                    'receipts_count' => $receiptsCount,
                    'has_receipts' => $receiptsCount > 0,
                    'source' => $source,
                    'source_name' => $source_name,
                    'goods_count' => $goodsCount,
                    'invoice_count' => $invoiceCount,
                ];
            }
        }

        return view('products.fix-price', compact(
            'productData',
            'allReceipts',      // ✅ تمرير allReceipts
            'calculatedPrice',
            'totalQty',
            'totalValue',
            'receiptsCount'
        ));
    }

    /**
     * تحديث سعر الصنف (زر التحديث)
     */
    public function update(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer|exists:products,id',
        ]);

        $productId = $request->product_id;

        try {
            DB::beginTransaction();

            $product = Product::findOrFail($productId);

            // ✅ 1. جلب من goods_receipt_items
            $goodsReceipts = GoodsReceiptItem::where('product_id', $productId)
                ->where('is_cancelled', 0)
                ->where('unit_price_lyd', '>', 0)
                ->where('quantity_received', '>', 0)
                ->get();

            // ✅ 2. جلب من purchase_invoice_items
            $purchaseInvoices = collect();

            // ✅ 3. دمج الكل وحساب الإجماليات
            $totalQty = 0;
            $totalValue = 0;

            foreach ($goodsReceipts as $item) {
                $totalQty += (float) $item->quantity_received;
                $totalValue += (float) $item->total_price_lyd;
            }

            foreach ($purchaseInvoices as $item) {
                $totalQty += (float) $item->quantity;
                $totalValue += (float) $item->subtotal;
            }

            if ($totalQty == 0) {
                return redirect()->route('fix.product.price', ['product_id' => $productId])
                    ->with('error', '⚠️ لا توجد حركات شراء صحيحة لهذا المنتج (الكمية الإجمالية صفر)');
            }

            $newPrice = $totalValue / $totalQty;
            $oldPrice = $product->purchase_price;

            // ✅ تحديث السعر
            $product->purchase_price = $newPrice;
            $product->price = $newPrice;
            $product->save();

            Log::info('تم إصلاح سعر المنتج يدوياً', [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'total_quantity' => $totalQty,
                'total_value' => $totalValue,
                'goods_receipts_count' => $goodsReceipts->count(),
                'purchase_invoices_count' => $purchaseInvoices->count(),
                'updated_by' => auth()->user()->name ?? 'system',
            ]);

            DB::commit();

            return redirect()->route('fix.product.price', ['product_id' => $productId])
                ->with('success', '✅ تم تحديث سعر المنتج بنجاح!')
                ->with('updated', true);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('خطأ في إصلاح سعر المنتج', [
                'product_id' => $productId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('fix.product.price', ['product_id' => $productId])
                ->with('error', '❌ حدث خطأ: ' . $e->getMessage());
        }
    }

   /**
 * عرض فواتير الشراء للصنف فقط (بدون أسعار محسوبة ولا تحديث)
 */
public function invoices(Request $request)
{
    $productCode = $request->query('product_code');  // ✅ استقبال كود الصنف
    $product = null;
    $receipts = collect();
    $hasData = false;

    if ($productCode) {
        // ✅ البحث عن المنتج عن طريق الباركود (أول باركود)
        $product = Product::where('barcodes', 'LIKE', '%"' . $productCode . '"%')
            ->orWhere('barcodes', 'LIKE', '%' . $productCode . '%')
            ->first();

        // ✅ لو مش لاقي بالباركود، جرب بالاسم أو أي حقل تاني
        if (!$product) {
            $product = Product::where('name', 'LIKE', '%' . $productCode . '%')
                ->first();
        }

        if ($product) {
            // ✅ جلب من goods_receipt_items
            $goodsReceipts = GoodsReceiptItem::where('product_id', $product->id)
                ->where('is_cancelled', 0)
                ->where('unit_price_lyd', '>', 0)
                ->where('quantity_received', '>', 0)
                ->with('goodsReceipt')
                ->get();

            // ✅ جلب من purchase_invoice_items
            $purchaseInvoices = collect();

            // ✅ دمج الكل
            $allReceipts = collect();

            foreach ($goodsReceipts as $item) {
                $allReceipts->push([
                    'source' => 'goods_receipt',
                    'source_name' => '📋 إذن استلام',
                    'document_number' => $item->goodsReceipt->receipt_number ?? '-',
                    'date' => $item->goodsReceipt->receipt_date ?? null,
                    'quantity' => (float) $item->quantity_received,
                    'unit_price' => (float) $item->unit_price_lyd,
                    'total' => (float) $item->total_price_lyd,
                ]);
            }

            foreach ($purchaseInvoices as $item) {
                $allReceipts->push([
                    'source' => 'purchase_invoice',
                    'source_name' => '🧾 فاتورة شراء',
                    'document_number' => $item->purchaseInvoice->invoice_number ?? '-',
                    'date' => $item->purchaseInvoice->invoice_date ?? null,
                    'quantity' => (float) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'total' => (float) $item->subtotal,
                ]);
            }

            // ✅ ترتيب حسب التاريخ (الأحدث أولاً)
            $receipts = $allReceipts->sortByDesc('date')->values();
            $hasData = $receipts->isNotEmpty();
        }
    }

    return view('products.product-invoices', compact(
        'product',
        'receipts',
        'hasData',
        'productCode'
    ));
}


    /**
     * تقرير تغير الأسعار - آخر 3 عمليات شراء مع فرق 10%
     */
    public function priceChangeReport(Request $request)
    {
        $products = Product::where('is_active', 1)->get();
        $results = collect();
        $minPercentage = (float) $request->query('min_percentage', 10);

        foreach ($products as $product) {
            // ✅ جلب آخر 3 حركات شراء للصنف (تجاهل الصفر)
            $receipts = GoodsReceiptItem::where('product_id', $product->id)
                ->where('is_cancelled', 0)
                ->where('unit_price_lyd', '>', 0)
                ->where('quantity_received', '>', 0)
                ->orderBy('goods_receipt_id', 'desc')
                ->orderBy('id', 'desc')
                ->limit(9)
                ->get();

            if ($receipts->count() < 2) {
                continue;
            }

            // ✅ حساب أعلى وأقل سعر
            $prices = $receipts->pluck('unit_price_lyd')->toArray();
            $maxPrice = max($prices);
            $minPrice = min($prices);

            // ✅ حساب نسبة الفرق
            $difference = $maxPrice - $minPrice;
            $percentage = $minPrice > 0 ? round(($difference / $minPrice) * 100, 2) : 0;

            // ✅ عرض فقط لو الفرق >= النسبة المحددة
            if ($percentage < $minPercentage) {
                continue;
            }

            // ✅ تفاصيل الحركات
            $receiptsData = [];
            foreach ($receipts as $item) {
                $receiptsData[] = [
                    'receipt_id' => $item->goods_receipt_id,
                    'receipt_number' => $item->goodsReceipt->receipt_number ?? '-',
                    'receipt_date' => $item->goodsReceipt->receipt_date ?? null,
                    'purchase_order_id' => $item->goodsReceipt->purchase_order_id ?? null,
                    'purchase_order_number' => $item->goodsReceipt->purchaseOrder->order_number ?? '-',
                    'quantity' => $item->quantity_received,
                    'unit_price' => $item->unit_price_lyd,
                    'total' => $item->total_price_lyd,
                    'supplier' => $item->goodsReceipt->supplier->name ?? '-',
                ];
            }

            $results->push([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit' => $product->unit ?? 'قطعة',
                'category' => $product->category->name ?? '-',
                'max_price' => $maxPrice,
                'min_price' => $minPrice,
                'difference' => $difference,
                'percentage' => $percentage,
                'receipts' => $receiptsData,
            ]);
        }

        // ✅ ترتيب حسب النسبة (الأعلى أولاً)
        $results = $results->sortByDesc('percentage')->values();

        // ✅ عدد الإذونات الفريدة في التقرير
        $uniqueReceiptIds = [];
        foreach ($results as $item) {
            foreach ($item['receipts'] as $receipt) {
                if (!in_array($receipt['receipt_id'], $uniqueReceiptIds)) {
                    $uniqueReceiptIds[] = $receipt['receipt_id'];
                }
            }
        }

        $stats = [
            'total_products' => $results->count(),
            'problematic_receipts' => count($uniqueReceiptIds),
            'max_percentage' => $results->max('percentage'),
            'min_percentage' => $results->min('percentage'),
        ];

        return view('products.price-change-report', compact('results', 'stats', 'minPercentage'));
    }
}