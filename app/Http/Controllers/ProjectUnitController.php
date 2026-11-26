<?php

namespace App\Http\Controllers;

use App\Models\ProjectUnit;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectUnitController extends Controller
{
    public function index(Request $request)
    {
        $warehouses = auth()->user()->warehouses;
        
        // جلب جميع المخازن مع وحداتها
        $warehousesWithUnits = Warehouse::whereIn('id', $warehouses->pluck('id'))
            ->with(['projectUnits' => function($query) use ($request) {
                if ($request->has('search') && $request->search != '') {
                    $query->where('unit_name', 'like', '%' . $request->search . '%');
                }
                $query->orderBy('unit_name');
            }])
            ->get();
            
        // فلترة المخازن التي ليس لها وحدات (اختياري)
        if ($request->has('show_empty') && $request->show_empty == 'false') {
            $warehousesWithUnits = $warehousesWithUnits->filter(function($warehouse) {
                return $warehouse->projectUnits->count() > 0;
            });
        }
        
        return view('project_units', compact('warehousesWithUnits', 'warehouses'));
    }

    public function create()
    {
        return $this->index(request());
    }

    public function show(ProjectUnit $projectUnit)
    {
        return $this->index(request());
    }

    public function edit(ProjectUnit $projectUnit)
    {
        return $this->index(request());
    }

    public function store(Request $request)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'unit_name'   => 'required|string|max:255|unique:project_units,unit_name',
            'description' => 'nullable|string',
        ], [
            'warehouse_id.required' => 'يجب اختيار مخزن.',
            'warehouse_id.exists'   => 'المخزن المختار غير موجود.',
            'unit_name.required'    => 'اسم الوحدة مطلوب.',
            'unit_name.string'      => 'يجب أن يكون اسم الوحدة نصًا.',
            'unit_name.max'         => 'يجب ألا يتجاوز اسم الوحدة 255 حرفًا.',
            'unit_name.unique'      => 'اسم الوحدة مستخدم بالفعل.',
            'description.string'    => 'يجب أن يكون الوصف نصًا.',
        ]);

        try {
            DB::beginTransaction();

            ProjectUnit::create([
                'warehouse_id' => $request->warehouse_id,
                'unit_name'   => $request->unit_name,
                'description' => $request->description,
                'created_by'  => auth()->id(),
            ]);

            DB::commit();
            return redirect()->route('project_units.index')
                ->with('success', 'تمت إضافة الوحدة بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('project_units.index')
                ->with('error', 'حدث خطأ أثناء إضافة الوحدة!');
        }
    }

    public function update(Request $request, ProjectUnit $projectUnit)
    {
        $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'unit_name'   => 'required|string|max:255|unique:project_units,unit_name,' . $projectUnit->id,
            'description' => 'nullable|string',
        ], [
            'warehouse_id.required' => 'يجب اختيار مخزن.',
            'warehouse_id.exists'   => 'المخزن المختار غير موجود.',
            'unit_name.required'    => 'اسم الوحدة مطلوب.',
            'unit_name.string'      => 'يجب أن يكون اسم الوحدة نصًا.',
            'unit_name.max'         => 'يجب ألا يتجاوز اسم الوحدة 255 حرفًا.',
            'unit_name.unique'      => 'اسم الوحدة مستخدم بالفعل!',
            'description.string'    => 'يجب أن يكون الوصف نصًا.',
        ]);

        try {
            DB::beginTransaction();

            $projectUnit->update([
                'warehouse_id' => $request->warehouse_id,
                'unit_name'   => $request->unit_name,
                'description' => $request->description,
            ]);

            DB::commit();
            return redirect()->route('project_units.index')
                ->with('success', 'تم تعديل الوحدة بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('project_units.index')
                ->with('error', 'حدث خطأ أثناء تعديل الوحدة!');
        }
    }

    public function destroy(ProjectUnit $projectUnit)
    {
        try {
            DB::beginTransaction();

            $projectUnit->delete();

            DB::commit();
            return redirect()->route('project_units.index')
                ->with('success', 'تم حذف الوحدة بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('project_units.index')
                ->with('error', 'حدث خطأ أثناء حذف الوحدة!');
        }
    }
    
    // دالة إضافية لجلب وحدات مخزن معين (للاستخدام في AJAX)
    public function getUnitsByWarehouse($warehouseId)
    {
        $units = ProjectUnit::where('warehouse_id', $warehouseId)
            ->orderBy('unit_name')
            ->get();
            
        return response()->json($units);
    }
}