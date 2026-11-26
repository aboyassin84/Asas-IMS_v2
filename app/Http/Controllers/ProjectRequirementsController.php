<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\ProjectUnit;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProjectRequirement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Helpers\DecimalHelper;

class ProjectRequirementsController extends Controller
{
    public function index(Request $request)
    {
        // جلب مخازن المستخدم
        $warehouses = auth()->user()->warehouses;

        // استخراج معرفات المخازن الخاصة بالمستخدم
        $userWarehouseIds = $warehouses->pluck('id');

        $query = ProjectRequirement::select('project_requirements.warehouse_id', 'project_requirements.project_unit_id')
            ->with([
                'warehouse' => function ($query) {
                    $query->select('id', 'name')->withTrashed();
                },
                'projectUnit' => function ($query) {
                    $query->select('id', 'unit_name', 'warehouse_id')->withTrashed();
                }
            ])
            ->whereIn('project_requirements.warehouse_id', $userWarehouseIds) // ✅ فقط متطلبات مخازن المستخدم
            ->distinct();

        if ($request->filled('warehouse_id')) {
            $query->where('project_requirements.warehouse_id', $request->warehouse_id);
        }

        $requirements = $query->get()->groupBy(['warehouse_id', 'project_unit_id']);

        $formattedRequirements = [];
        foreach ($requirements as $warehouse_id => $units) {
            $warehouse = Warehouse::withTrashed()->find($warehouse_id);
            foreach ($units as $project_unit_id => $data) {
                $projectUnit = $project_unit_id ? ProjectUnit::withTrashed()->find($project_unit_id) : null;
                $formattedRequirements[] = [
                    'warehouse_id' => $warehouse_id,
                    'warehouse_name' => $warehouse ? $warehouse->name : 'غير محدد',
                    'project_unit_id' => $project_unit_id,
                    'project_unit_name' => $projectUnit ? $projectUnit->unit_name : 'ــــ',
                ];
            }
        }

        return view('project_requirements.index', compact('warehouses', 'formattedRequirements'));
    }


    public function showItems(Request $request, $warehouse_id, $project_unit_id = null)
    {
        $query = ProjectRequirement::with([
            'warehouse' => function ($query) {
                $query->select('id', 'name')->withTrashed();
            },
            'projectUnit' => function ($query) {
                $query->select('id', 'unit_name', 'warehouse_id')->withTrashed();
            },
            'product' => function ($query) {
                $query->select('id', 'name', 'category_id')->with('category:id,name');
            }
        ])
            ->where('warehouse_id', $warehouse_id);

        if ($project_unit_id !== 'null') {
            $query->where('project_unit_id', $project_unit_id);
        } else {
            $query->whereNull('project_unit_id');
        }

        $requirements = $query->get();
        $warehouse = Warehouse::withTrashed()->findOrFail($warehouse_id);
        $projectUnit = $project_unit_id !== 'null' ? ProjectUnit::withTrashed()->findOrFail($project_unit_id) : null;
        $products = Product::with('category:id,name')
            ->where('type', 'is_normal') // ✅ فقط الأصناف العادية
            ->get();
        $categories = Category::select('id', 'name')->get();

        return view('project_requirements.items', compact('requirements', 'warehouse', 'projectUnit', 'products', 'categories'));
    }

    public function create()
    {
        // جلب معرفات المخازن المرتبطة بالمستخدم
        $userWarehouseIds = auth()->user()->warehouses->pluck('id');

        // جلب المخازن الخاصة بالمستخدم التي:
        // - لديها وحدات مشروع
        // - أو لا توجد في قائمة المخازن التي لها متطلبات بدون وحدة مشروع
        $warehouses = Warehouse::whereIn('id', $userWarehouseIds)
            ->where(function ($query) {
                $query->whereHas('projectUnits')
                    ->orWhereNotIn('id', function ($subQuery) {
                        $subQuery->select('warehouse_id')
                            ->from('project_requirements')
                            ->whereNull('project_unit_id');
                    });
            })
            ->get();

        $products = Product::where('type', 'is_normal')->get(); // ✅ فقط الأصناف العادية

        return view('project_requirements.create', compact('warehouses', 'products'));
    }


    public function getProjectUnits($warehouseId)
    {
        try {
            // جلب وحدات المشروع غير المرتبطة بمتطلبات موجودة لنفس المخزن
            $projectUnits = ProjectUnit::where('warehouse_id', $warehouseId)
                ->whereNotIn('id', function ($query) use ($warehouseId) {
                    $query->select('project_unit_id')
                        ->from('project_requirements')
                        ->where('warehouse_id', $warehouseId)
                        ->whereNotNull('project_unit_id');
                })
                ->get(['id', 'unit_name']);

            return response()->json($projectUnits);
        } catch (\Exception $e) {
            Log::error('Error fetching project units: ' . $e->getMessage());
            return response()->json(['error' => 'حدث خطأ أثناء جلب وحدات المشروع.'], 500);
        }
    }

    public function store(Request $request)
    {
        $rules = [
            'warehouse_id' => 'required|exists:warehouses,id',
            'project_unit_id' => [
                'nullable',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->warehouse_id && $value) {
                        $exists = ProjectUnit::where('id', $value)
                            ->where('warehouse_id', $request->warehouse_id)
                            ->whereNull('deleted_at')
                            ->exists();
                        if (!$exists) {
                            $fail('لابد من اختيار وحدة مشروع مرتبطة بالمخزن المحدد.');
                        }
                    }
                },
            ],
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'required|exists:products,id',
            'quantities' => 'required|array|min:1',
            'quantities.*' => 'required|numeric|min:0.001|decimal:0,3',
        ];

        $validated = $request->validate($rules);

        DB::beginTransaction();
        try {
            foreach ($request->product_ids as $index => $productId) {
                ProjectRequirement::create([
                    'warehouse_id' => $validated['warehouse_id'],
                    'project_unit_id' => $validated['project_unit_id'],
                    'product_id' => $productId,
                    'required_quantity' => DecimalHelper::toFloat($request->quantities[$index]),
                    'created_by' => Auth::id(),
                ]);
            }

            DB::commit();
            return redirect()->route('project_requirements.index')
                ->with('success', 'تم إنشاء متطلبات المشروع بنجاح.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ أثناء إنشاء متطلبات المشروع: ', ['message' => $e->getMessage()]);
            return back()->withInput()->with('error', 'حدث خطأ أثناء إنشاء المتطلبات: ' . $e->getMessage());
        }
    }

    public function updateItems(Request $request, $warehouse_id, $project_unit_id = null)
    {
        $rules = [
            'product_ids' => 'required|array|min:1',
            'product_ids.*' => 'required|exists:products,id',
            'quantities' => 'required|array|min:1',
            'quantities.*' => 'required|numeric|min:0.001|decimal:0,3',
        ];

        $validated = $request->validate($rules);

        DB::beginTransaction();
        try {
            $query = ProjectRequirement::where('warehouse_id', $warehouse_id);

            if ($project_unit_id !== 'null') {
                $query->where('project_unit_id', $project_unit_id);
            } else {
                $query->whereNull('project_unit_id');
            }

            $query->delete();

            foreach ($request->product_ids as $index => $productId) {
                ProjectRequirement::create([
                    'warehouse_id' => $warehouse_id,
                    'project_unit_id' => $project_unit_id !== 'null' ? $project_unit_id : null,
                    'product_id' => $productId,
                    'required_quantity' => DecimalHelper::toFloat($request->quantities[$index]),
                    'created_by' => Auth::id(),
                ]);
            }

            DB::commit();
            return redirect()->route('project_requirements.index')
                ->with('success', 'تم تحديث الأصناف بنجاح.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ أثناء تحديث الأصناف: ', ['message' => $e->getMessage()]);
            return back()->withInput()->with('error', 'حدث خطأ أثناء تحديث الأصناف: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $requirement = ProjectRequirement::findOrFail($id);
            $requirement->delete();
            return redirect()->route('project_requirements.index')
                ->with('success', 'تم حذف متطلب المشروع بنجاح.');
        } catch (\Exception $e) {
            Log::error('خطأ أثناء حذف متطلب المشروع: ', ['message' => $e->getMessage()]);
            return back()->with('error', 'حدث خطأ أثناء الحذف: ' . $e->getMessage());
        }
    }

    public function getProductsByCategory(Request $request, $categoryId)
    {
        try {
            $query = Product::where('type', 'is_normal') // ✅ فقط الأصناف العادية
                ->whereNull('deleted_at')
                ->select('id', 'name');

            if ($categoryId !== 'all') {
                $query->where('category_id', $categoryId);
            }

            $products = $query->get();

            Log::info('Products retrieved for category_id: ' . ($categoryId ?: 'all'), $products->toArray());

            return response()->json($products);
        } catch (\Exception $e) {
            Log::error('خطأ أثناء جلب الأصناف حسب الفئة: ', [
                'message' => $e->getMessage(),
                'category_id' => $categoryId,
            ]);
            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء جلب الأصناف: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getRequirementsByCategory(Request $request, $warehouse_id, $project_unit_id = null, $category_id = null)
    {
        try {
            $query = ProjectRequirement::with([
                'product' => function ($query) {
                    $query->select('id', 'name', 'category_id')->with('category:id,name');
                }
            ])
                ->where('warehouse_id', $warehouse_id);

            if ($project_unit_id !== 'null') {
                $query->where('project_unit_id', $project_unit_id);
            } else {
                $query->whereNull('project_unit_id');
            }

            if ($category_id && $category_id !== 'all') {
                $query->whereHas('product', function ($q) use ($category_id) {
                    $q->where('category_id', $category_id)
                        ->where('type', 'is_normal')
                        ->whereNull('deleted_at');
                });
            }

            $requirements = $query->get()->map(function ($requirement) {
                return [
                    'id' => $requirement->id,
                    'product_id' => $requirement->product_id,
                    'product_name' => $requirement->product ? $requirement->product->name : 'غير محدد',
                    'required_quantity' => $requirement->required_quantity,
                    'category_id' => $requirement->product ? $requirement->product->category_id : null,
                    'category_name' => $requirement->product && $requirement->product->category ? $requirement->product->category->name : 'غير محدد'
                ];
            });

            Log::info('Requirements retrieved for category_id: ' . ($category_id ?: 'all'), [
                'warehouse_id' => $warehouse_id,
                'project_unit_id' => $project_unit_id,
                'requirements' => $requirements->toArray()
            ]);

            return response()->json($requirements);
        } catch (\Exception $e) {
            Log::error('خطأ أثناء جلب متطلبات المشروع حسب الفئة: ', [
                'message' => $e->getMessage(),
                'warehouse_id' => $warehouse_id,
                'project_unit_id' => $project_unit_id,
                'category_id' => $category_id,
            ]);
            return response()->json([
                'success' => false,
                'error' => 'حدث خطأ أثناء جلب متطلبات المشروع: ' . $e->getMessage(),
            ], 500);
        }
    }
}