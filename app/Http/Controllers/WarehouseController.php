<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    // عرض جميع المخازن
    public function index()
    {
        $warehouses = auth()->user()->warehouses;

        return view('warehouses', compact('warehouses'));
    }

    public function create()
    {
        return $this->index();
    }

    public function edit(Warehouse $warehouse)
    {
        return $this->index();
    }

    // إضافة مخزن جديد
    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255|unique:warehouses,name',
            'description' => 'nullable|string',
        ], [
            'name.required'  => 'اسم المخزن مطلوب.',
            'name.string'    => 'يجب أن يكون اسم المخزن نصًا.',
            'name.max'       => 'يجب ألا يتجاوز اسم المخزن 255 حرفًا.',
            'name.unique'    => 'اسم المخزن مستخدم بالفعل.',
            'description.string' => 'يجب أن يكون الوصف نصًا.',
        ]);

        try {
            DB::beginTransaction();

            // التحقق من وجود المخزن حتى لو كان محذوفًا
            $warehouse = Warehouse::withTrashed()->where('name', $request->name)->first();

            if ($warehouse) {
                if ($warehouse->trashed()) {
                    $warehouse->restore();
                    DB::commit();
                    return redirect()->route('warehouses.index')->with('success', 'تم استرجاع المخزن بنجاح!');
                }
                return redirect()->route('warehouses.index')->with('error', 'المخزن مضاف مسبقًا!');
            }

            // إنشاء المخزن الجديد
            Warehouse::create($request->only('name', 'description'));

            DB::commit();
            return redirect()->route('warehouses.index')->with('success', 'تمت إضافة المخزن بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('warehouses.index')->with('error', 'حدث خطأ أثناء إضافة المخزن!');
        }
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        $request->validate([
            'name'        => 'required|string|max:255|unique:warehouses,name,' . $warehouse->id,
            'description' => 'nullable|string',
        ], [
            'name.required'  => 'اسم المخزن مطلوب.',
            'name.string'    => 'يجب أن يكون اسم المخزن نصًا.',
            'name.max'       => 'يجب ألا يتجاوز اسم المخزن 255 حرفًا.',
            'name.unique'    => 'هذا الاسم مستخدم بالفعل لمخزن آخر!',
            'description.string' => 'يجب أن يكون الوصف نصًا.',
        ]);

        try {
            DB::beginTransaction();

            // تحديث المخزن
            $warehouse->update($request->only('name', 'description'));

            DB::commit();
            return redirect()->route('warehouses.index')->with('success', 'تم تعديل المخزن بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('warehouses.index')->with('error', 'حدث خطأ أثناء تعديل المخزن!');
        }
    }


    // حذف مخزن
    public function destroy(Warehouse $warehouse)
    {
        try {
            DB::beginTransaction();

            $warehouse->delete();

            DB::commit();
            return redirect()->route('warehouses.index')->with('success', 'تم حذف المخزن بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('warehouses.index')->with('error', 'حدث خطأ أثناء حذف المخزن!');
        }
    }

    public function show($id)
    {
        return $this->index();
    }

    public function getProductsByWarehouse(Request $request)
    {
        $warehouseId = $request->input('warehouse_id');

        // الحصول على سجلات المخزون التي لها رصيد >0
        $stocks = \App\Models\WarehouseProductStock::with('product')
            ->where('warehouse_id', $warehouseId)
            ->where('stock', '>', 0.000)
            ->get();

        // استخراج الأصناف المميزة (unique) من سجلات المخزون
        $products = $stocks->pluck('product')->unique('id')->values();

        return response()->json($products);
    }
}
