<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SupplierController extends Controller
{
    // عرض جميع الموردين - للقراءة فقط من نظام الحسابات
    public function index(Request $request)
    {
        // ✅ إزالة with(['creator', 'deleter']) لأنها مش موجودة في جدول الحسابات
        $suppliers = Supplier::withCount(['purchaseInvoices', 'goodsReceipts'])
            ->get();
        
        // إضافة التواريخ والحالات (نفس الكود بدون تغيير)
        foreach ($suppliers as $supplier) {
            $supplier->invoice_dates = $supplier->invoice_dates;
            
            // حساب إجمالي الفواتير
            $supplier->total_invoices = $supplier->purchase_invoices_count + $supplier->goods_receipts_count;
            
            // إضافة الحالة 
            if ($supplier->invoice_dates['last']) {
                $daysSinceLast = \Carbon\Carbon::parse($supplier->invoice_dates['last'])->diffInDays(now());
                
                if ($daysSinceLast <= 7) $supplier->status = 'نشط جداً';
                elseif ($daysSinceLast <= 30) $supplier->status = 'نشط';
                elseif ($daysSinceLast <= 90) $supplier->status = 'غير نشط';
                elseif ($daysSinceLast <= 180) $supplier->status = 'خامل';
                else $supplier->status = 'مهمل';
            } else {
                $supplier->status = 'جديد';
            }
        }
        
        // فلترة حسب الحالة إذا طلب المستخدم
        if ($request->filled('status')) {
            $suppliers = $suppliers->where('status', $request->status);
        }
        
        // الترتيب حسب الإجمالي (الأكثر أولاً)
        $suppliers = $suppliers->sortByDesc('total_invoices');
        
        // قائمة الحالات للفلترة
        $statuses = ['نشط جداً', 'نشط', 'غير نشط', 'خامل', 'مهمل', 'جديد'];
        
        return view('suppliers', compact('suppliers', 'statuses'));
    }

    public function create()
    {
        return $this->index(request());
    }

    public function show(Supplier $supplier)
    {
        return $this->index(request());
    }

    public function edit(Supplier $supplier)
    {
        return $this->index(request());
    }

    // ❌ إلغاء كل دوال التعديل لأن البيانات من نظام الحسابات
    public function store(Request $request)
    {
        return redirect()->route('suppliers.index')
            ->with('error', 'لا يمكن إضافة موردين من نظام المخازن. الموردين مرتبطون بنظام الحسابات.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        return redirect()->route('suppliers.index')
            ->with('error', 'لا يمكن تعديل بيانات الموردين من نظام المخازن. البيانات محمية من نظام الحسابات.');
    }

    public function destroy(Supplier $supplier)
    {
        return redirect()->route('suppliers.index')
            ->with('error', 'لا يمكن حذف موردين من نظام المخازن. الحذف يتم من نظام الحسابات.');
    }

    // تقرير شامل - ممكن تشيله أو تخليه للقراءة فقط
    public function reports()
    {
        return redirect()->route('suppliers.index')
            ->with('info', 'التقارير غير متاحة للموردين المرتبطين بنظام الحسابات.');
    }
}