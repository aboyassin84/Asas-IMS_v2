<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    // عرض جميع الفئات
public function index()
{
    // جلب الفئات مع عدد الأصناف النشطة وغير النشطة والإجمالي
    $categories = Category::withCount([
        'products as products_count', // إجمالي الأصناف
        'products as active_products_count' => function ($query) {
            $query->where('is_active', 1);
        },
        'products as inactive_products_count' => function ($query) {
            $query->where('is_active', 0);
        }
    ])->get();
    
    return view('categories', compact('categories'));
}

    public function create()
    {
        return $this->index();
    }

    public function show(Category $category)
    {
        return $this->index();
    }

    public function edit(Category $category)
    {
        return $this->index();
    }

    public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:categories,name', // إضافة التحقق من فريدة الاسم
        'description' => 'nullable|string',
    ], [
        'name.required' => 'اسم الفئة مطلوب.',
        'name.string' => 'يجب أن يكون اسم الفئة نصًا.',
        'name.max' => 'يجب ألا يتجاوز اسم الفئة 255 حرفًا.',
        'name.unique' => 'اسم الفئة هذا مستخدم بالفعل.', // رسالة التحقق من فريدة الاسم
        'description.string' => 'يجب أن يكون الوصف نصًا.',
    ]);

    try {
        DB::beginTransaction();

        // البحث عن الفئة حتى لو كانت محذوفة
        $category = Category::withTrashed()->where('name', $request->name)->first();

        if ($category) {
            if ($category->trashed()) {
                // استرجاع الفئة المحذوفة
                $category->restore();
                DB::commit();
                return redirect()->route('categories.index')->with('success', 'تم استرجاع الفئة بنجاح!');
            }
            return redirect()->route('categories.index')->with('error', 'الفئة مضافة مسبقًا!');
        }

        // إذا لم تكن الفئة موجودة نهائيًا، يتم إنشاؤها
        Category::create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        DB::commit();
        return redirect()->route('categories.index')->with('success', 'تمت إضافة الفئة بنجاح!');
    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->route('categories.index')->with('error', 'حدث خطأ أثناء إضافة الفئة!');
    }
}

public function update(Request $request, Category $category)
{
    $request->validate([
        'name' => 'required|string|max:255|unique:categories,name,' . $category->id, // إضافة التحقق من فريدة الاسم مع استثناء الفئة الحالية
        'description' => 'nullable|string',
    ], [
        'name.required' => 'اسم الفئة مطلوب.',
        'name.string' => 'يجب أن يكون اسم الفئة نصًا.',
        'name.max' => 'يجب ألا يتجاوز اسم الفئة 255 حرفًا.',
        'name.unique' => 'اسم الفئة هذا مستخدم بالفعل.', // رسالة التحقق من فريدة الاسم
        'description.string' => 'يجب أن يكون الوصف نصًا.',
    ]);

    try {
        DB::beginTransaction();

        // البحث عن الفئة المحذوفة بنفس الاسم
        $existingCategory = Category::withTrashed()->where('name', $request->name)->first();

        if ($existingCategory && $existingCategory->trashed()) {
            // استعادة الفئة المحذوفة
            $existingCategory->restore();

            DB::commit();
            return redirect()->route('categories.index')->with('success', 'تم استرجاع الفئة المحذوفة بنجاح!');
        }

        // التحقق من التكرار مع استثناء الفئة الحالية
        $duplicateCategory = Category::where('name', $request->name)
            ->where('id', '!=', $category->id)
            ->exists();

        if ($duplicateCategory) {
            return redirect()->route('categories.index')->with('error', 'هذا الاسم مستخدم بالفعل لفئة أخرى!');
        }

        // تحديث الفئة
        $category->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        DB::commit();
        return redirect()->route('categories.index')->with('success', 'تم تعديل الفئة بنجاح!');
    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->route('categories.index')->with('error', 'حدث خطأ أثناء تعديل الفئة!');
    }
}



    // حذف فئة
    public function destroy(Category $category)
    {
        try {
            DB::beginTransaction();

            $category->delete();

            DB::commit();
            return redirect()->route('categories.index')->with('success', 'تم حذف الفئة بنجاح!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('categories.index')->with('error', 'حدث خطأ أثناء حذف الفئة!');
        }
    }
}