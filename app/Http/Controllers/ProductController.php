<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use App\Models\ProductHistory;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * ✅ دالة مساعدة لتسجيل التغييرات
     */
    private function logProductChange($product, $field, $oldValue, $newValue, $actionType = 'update', $note = null)
    {
        // تجاهل إذا لم تتغير القيمة
        if ($oldValue == $newValue) {
            return;
        }

        // ✅ معالجة خاصة للباركود - تخزين النص كما هو
        if ($field === 'barcodes') {
            // إذا كانت القيمة مصفوفة، حولها إلى نص
            $oldValue = is_array($oldValue) ? implode(' , ', $oldValue) : $oldValue;
            $newValue = is_array($newValue) ? implode(' , ', $newValue) : $newValue;
        }

        ProductHistory::create([
            'product_id' => $product->id,
            'user_id' => auth()->id(),
            'field_name' => $field,
            'old_value' => is_array($oldValue) ? json_encode($oldValue) : (string)$oldValue,
            'new_value' => is_array($newValue) ? json_encode($newValue) : (string)$newValue,
            'action_type' => $actionType,
            'note' => $note
        ]);
    }

    private function logChanges($product, $oldData, $newData, $excludeFields = ['updated_at', 'created_at'])
    {
        foreach ($newData as $field => $newValue) {
            if (in_array($field, $excludeFields)) continue;
            
            $oldValue = $oldData[$field] ?? null;
            
            // ✅ معالجة خاصة للباركود
            if ($field === 'barcodes') {
                // ✅ تطبيع القيم القديمة (قد تكون null, array, أو JSON string)
                $oldBarcodes = [];
                if (!is_null($oldValue)) {
                    if (is_array($oldValue)) {
                        $oldBarcodes = $oldValue;
                    } elseif (is_string($oldValue)) {
                        // حاول فك الـ JSON
                        $decoded = json_decode($oldValue, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $oldBarcodes = $decoded;
                        } else {
                            $oldBarcodes = [$oldValue];
                        }
                    }
                }
                $oldBarcodes = array_values(array_filter($oldBarcodes));
                
                // ✅ تطبيع القيم الجديدة
                $newBarcodes = [];
                if (!is_null($newValue)) {
                    if (is_array($newValue)) {
                        $newBarcodes = $newValue;
                    } elseif (is_string($newValue)) {
                        $decoded = json_decode($newValue, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $newBarcodes = $decoded;
                        } else {
                            $newBarcodes = [$newValue];
                        }
                    }
                }
                $newBarcodes = array_values(array_filter($newBarcodes));
                
                // ✅ إذا كانت متساوية → لا تغيير
                if ($oldBarcodes == $newBarcodes) {
                    continue;
                }
                
                // ✅ هناك تغيير حقيقي
                $oldText = !empty($oldBarcodes) ? implode(' , ', $oldBarcodes) : 'فارغ';
                $newText = !empty($newBarcodes) ? implode(' , ', $newBarcodes) : 'فارغ';
                
                $note = '';
                if (empty($oldBarcodes) && !empty($newBarcodes)) {
                    $note = 'تم إضافة باركود جديد';
                } elseif (!empty($oldBarcodes) && empty($newBarcodes)) {
                    $note = 'تم حذف جميع الباركودات';
                } elseif (!empty($oldBarcodes) && !empty($newBarcodes)) {
                    $added = array_diff($newBarcodes, $oldBarcodes);
                    $removed = array_diff($oldBarcodes, $newBarcodes);
                    
                    if (!empty($added) && !empty($removed)) {
                        $note = 'تم تغيير الباركود: حذف (' . implode(' , ', $removed) . ') وإضافة (' . implode(' , ', $added) . ')';
                    } elseif (!empty($added)) {
                        $note = 'تم إضافة باركود: ' . implode(' , ', $added);
                    } elseif (!empty($removed)) {
                        $note = 'تم حذف باركود: ' . implode(' , ', $removed);
                    }
                }
                
                $this->logProductChange(
                    $product,
                    $field,
                    $oldText,
                    $newText,
                    'update',
                    $note
                );
                continue;
            }
            
            // معالجة خاصة للفئة
            if ($field === 'category_id') {
                if ($oldValue != $newValue) {
                    $oldCategory = Category::find($oldValue);
                    $newCategory = Category::find($newValue);
                    $this->logProductChange(
                        $product,
                        $field,
                        $oldCategory ? $oldCategory->name : 'بدون فئة',
                        $newCategory ? $newCategory->name : 'بدون فئة',
                        'update',
                        'تم تغيير الفئة'
                    );
                }
                continue;
            }
            
            // معالجة خاصة للحالة
            if ($field === 'is_active') {
                if ($oldValue != $newValue) {
                    $this->logProductChange(
                        $product,
                        $field,
                        $oldValue ? '✅ نشط' : '❌ غير نشط',
                        $newValue ? '✅ نشط' : '❌ غير نشط',
                        'update',
                        $newValue ? 'تم تفعيل المنتج' : 'تم إلغاء تفعيل المنتج'
                    );
                }
                continue;
            }
            
            // باقي الحقول
            if ($oldValue != $newValue) {
                $this->logProductChange(
                    $product,
                    $field,
                    $oldValue,
                    $newValue,
                    'update'
                );
            }
        }
    }

    public function index(Request $request)
    {
        // جلب الفلاتر من الـ request
        $filter = $request->query('filter'); // zero_cost_or_sale
        $commodityFilter = $request->query('commodity', 'all'); // all, commodity, non_commodity
        $statusFilter = $request->query('status', 'active'); // active, inactive, all
        
        // ✅ إبدأ بـ Product::query() (بدون Global Scope)
        $query = Product::with(['category', 'supplier']);

        // ✅ إزالة الـ Global Scope مؤقتاً عشان نقدر نتحكم في فلتر الحالة
        $query = $query->withoutGlobalScope('active');

        // ✅ فلتر حسب الحالة (نشط/غير نشط/الكل)
        if ($statusFilter === 'active') {
            $query->where('is_active', 1);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', 0);
        }
        // إذا كان 'all' لا نضيف شرط is_active

        // فلتر الأصناف اللي تكلفتها أو سعر بيعها صفر ولها رصيد
        if ($filter === 'zero_cost_or_sale') {
            $query->where(function ($q) {
                $q->where('purchase_price', 0)->orWhere('price', 0);
            })->whereHas('warehouseStocks', function ($q) {
                $q->where('stock', '>', 0);
            });
        }

        // ✅ فلتر حسب النوع (سلعي/غير سلعي)
        if ($commodityFilter === 'commodity') {
            $query->where('is_commodity', 1);
        } elseif ($commodityFilter === 'non_commodity') {
            $query->where('is_commodity', 0);
        }

        // ✅ استخدام pagination بدلاً من get()
        $products = $query->orderBy('updated_at', 'desc')->get();
        
        $categories = Category::all();
        $isFiltered = $filter === 'zero_cost_or_sale';

        return view('products.products', compact('products', 'categories', 'isFiltered', 'commodityFilter', 'statusFilter'));
    }

    public function create()
    {
        return $this->index(request());
    }

    public function show(Product $product)
    {
        return $this->index(request());
    }

    public function edit(Product $product)
    {
        return $this->index(request());
    }

    public function store(Request $request)
    {
        $messages = [
            'name.required' => '⚠ اسم المنتج مطلوب.',
            'barcodes.array' => '⚠ يجب إدخال الباركود كمصفوفة.',
            'is_commodity.boolean' => '⚠ يجب تحديد ما إذا كان الصنف سلعيًا أو غير سلعي.',
            'purchase_price.required' => '⚠ تكلفة الشراء مطلوبة.',
            'purchase_price.min' => '⚠ تكلفة الشراء يجب أن تكون أكبر من صفر.',
        ];

        $rules = [
            'name' => 'required|string|max:255|unique:products,name',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'stock' => 'numeric',
            'unit' => 'nullable|string|max:50',
            'is_commodity' => 'required|boolean',
            'is_active' => 'boolean',
            'purchase_price' => 'required|numeric|min:0.01',
            'barcodes' => ['nullable', 'array', function ($attribute, $barcodes, $fail) {
                if (!is_array($barcodes)) return;
                $barcodes = array_map('trim', array_filter($barcodes));
                $uniqueBarcodes = array_values(array_unique($barcodes));
                foreach ($uniqueBarcodes as $barcode) {
                    if (!empty($barcode)) {
                        $product = DB::table('products')
                            ->whereJsonContains('barcodes', $barcode)
                            ->first();
                        if ($product) {
                            $fail("⚠ الباركود $barcode مستخدم بالفعل في المنتج: {$product->name}.");
                        }
                    }
                }
            }],
        ];

        try {
            $request->validate($rules, $messages);

            DB::beginTransaction();

            $barcodes = isset($request->barcodes) ? array_map('trim', array_filter($request->barcodes)) : [];
            $uniqueBarcodes = array_values(array_unique($barcodes));

            $purchasePrice = $request->purchase_price;

            // ✅ سعر البيع = سعر التكلفة (تلقائياً)
            $sellingPrice = $purchasePrice;

            $product = Product::create([
                'name' => $request->name,
                'category_id' => $request->category_id,
                'description' => $request->description,
                'price' => $sellingPrice, // ✅ يساوي التكلفة
                'purchase_price' => $purchasePrice,
                'foreign_purchase_price' => 0,
                'base_foreign_purchase_price' => 0,
                'stock' => $request->stock ?? 0,
                'unit' => $request->unit,
                'is_commodity' => $request->is_commodity,
                'is_active' => $request->has('is_active') ? $request->is_active : 1,
                'barcodes' => !empty($uniqueBarcodes) ? $uniqueBarcodes : null,
                'created_by' => auth()->id(),
            ]);

            // ✅ تسجيل إنشاء المنتج
            $categoryName = Category::find($request->category_id)->name ?? 'بدون فئة';
            ProductHistory::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'field_name' => 'product_created',
                'old_value' => null,
                'new_value' => $product->name,
                'action_type' => 'create',
                'note' => "تم إنشاء منتج جديد في فئة: {$categoryName} - التكلفة: {$purchasePrice}"
            ]);

            DB::commit();
            
            return response()->json([
                'success' => true, 
                'message' => 'تمت إضافة المنتج بنجاح!'
            ]);
            
        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'message' => 'حدث خطأ أثناء إضافة المنتج: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, Product $product)
    {
        $messages = [
            'name.required' => '⚠ اسم المنتج مطلوب.',
            'barcodes.array' => '⚠ يجب أن تكون الباركودات في شكل قائمة.',
            'is_commodity.boolean' => '⚠ يجب تحديد ما إذا كان الصنف سلعيًا أو غير سلعي.',
            'purchase_price.required' => '⚠ تكلفة الشراء مطلوبة.',
            'purchase_price.min' => '⚠ تكلفة الشراء يجب أن تكون أكبر من صفر.',
        ];

        $rules = [
            'name' => 'required|string|max:255|unique:products,name,' . $product->id,
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'stock' => 'integer',
            'unit' => 'nullable|string|max:50',
            'is_commodity' => 'required|boolean',
            'is_active' => 'boolean',
            'purchase_price' => 'required|numeric|min:0.01',
            'barcodes' => ['nullable', 'array', function ($attribute, $barcodes, $fail) use ($product) {
                $barcodes = array_values(array_filter($barcodes));
                $uniqueBarcodes = array_unique($barcodes);
                foreach ($uniqueBarcodes as $barcode) {
                    if (!empty($barcode)) {
                        $exists = DB::table('products')
                            ->where('id', '!=', $product->id)
                            ->whereJsonContains('barcodes', $barcode)
                            ->exists();
                        if ($exists) {
                            $fail("⚠ الباركود $barcode مستخدم بالفعل.");
                        }
                    }
                }
            }],
        ];

        try {
            $validatedData = $request->validate($rules, $messages);

            DB::beginTransaction();

            $oldData = $product->getAttributes();
            $newData = $validatedData;

            // ✅ التأكد من وجود barcodes
            if (!isset($newData['barcodes']) || empty($newData['barcodes'])) {
                $newData['barcodes'] = $product->barcodes;
            }

            // ✅ جعل سعر البيع = سعر الشراء (تلقائياً)
            $purchasePrice = $request->purchase_price;
            $newData['price'] = $purchasePrice; // ✅ يساوي التكلفة
            $newData['purchase_price'] = $purchasePrice;

            // ✅ التحقق من تغيير الفئة
            $oldCategoryId = $product->category_id;
            $newCategoryId = $request->category_id;
            $categoryChanged = ($oldCategoryId != $newCategoryId);

            if ($categoryChanged) {
                $oldBarcode = $product->barcodes[0] ?? 'لا يوجد';
                $newBarcode = $this->generateBarcodeForCategory($newCategoryId);
                $oldBarcodesText = !empty($product->barcodes) ? implode(' , ', $product->barcodes) : 'فارغ';
                
                $newData['barcodes'] = [$newBarcode];
                
                $this->logProductChange(
                    $product,
                    'barcodes',
                    $oldBarcodesText,
                    $newBarcode,
                    'update',
                    "تم تغيير الباركود تلقائياً بسبب تغيير الفئة"
                );
            }

            $newData['is_active'] = $request->has('is_active') ? $request->is_active : 0;

            // ✅ تسجيل التغييرات
            $this->logChanges($product, $oldData, $newData);

            $product->update($newData);

            DB::commit();

            $message = 'تم تعديل المنتج بنجاح!';
            if ($categoryChanged) {
                $message .= " ✅ تم تغيير الباركود من ({$oldBarcode}) إلى ({$newBarcode}) تلقائياً.";
            }

            return response()->json([
                'success' => true,
                'message' => $message,
            ]);

        } catch (ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء تعديل المنتج: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(Product $product)
    {
        try {
            DB::beginTransaction();
            
            // ✅ تسجيل حذف المنتج
            ProductHistory::create([
                'product_id' => $product->id,
                'user_id' => auth()->id(),
                'field_name' => 'product_deleted',
                'old_value' => $product->name,
                'new_value' => null,
                'action_type' => 'delete',
                'note' => 'تم حذف المنتج'
            ]);
            
            $product->delete();
            DB::commit();
            
            return response()->json([
                'success' => true, 
                'message' => 'تم حذف المنتج بنجاح!'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'message' => 'حدث خطأ أثناء حذف المنتج: ' . $e->getMessage()
            ], 500);
        }
    }

    public function calculator()
    {
        $products = Product::where('name', 'LIKE', '%*%')->get();
        return view('products.product-calculator', compact('products'));
    }

    public function getAvailableProducts($warehouseId)
    {
        $products = Product::whereHas('warehouses', function ($query) use ($warehouseId) {
            $query->where('warehouse_id', $warehouseId)->where('stock', '>', 0);
        })->select('id', 'name', 'price', 'purchase_price', 'stock', 'barcodes', 'type')->get();
        return response()->json($products);
    }

    /**
     * ✅ توليد باركود مقترح لفئة محددة
     */
    public function suggestBarcode(Request $request)
    {
        try {
            $categoryId = $request->input('category_id');
            
            $category = Category::find($categoryId);
            if (!$category) {
                return response()->json(['error' => 'الفئة غير موجودة'], 404);
            }

            // جلب جميع الفئات مرتبة حسب الـ ID
            $categories = Category::orderBy('id')->pluck('id')->toArray();
            $categoryIndex = array_search($categoryId, $categories);
            
            if ($categoryIndex === false) {
                return response()->json(['error' => 'الفئة غير موجودة في القائمة'], 404);
            }

            // ✅ استخدام الدالة الجديدة
            $prefix = $this->indexToLetter($categoryIndex + 1);

            // البحث عن أكبر رقم تسلسلي
            $latestProduct = Product::where('category_id', $categoryId)
                ->whereNotNull('barcodes')
                ->get()
                ->filter(function ($product) use ($prefix) {
                    if (is_array($product->barcodes)) {
                        foreach ($product->barcodes as $barcode) {
                            if (preg_match("/^{$prefix}-(\\d{4})$/", $barcode)) {
                                return true;
                            }
                        }
                    }
                    return false;
                })
                ->sortByDesc(function ($product) use ($prefix) {
                    $maxSerial = 0;
                    foreach ($product->barcodes as $barcode) {
                        if (preg_match("/^{$prefix}-(\\d{4})$/", $barcode, $matches)) {
                            $serial = (int)$matches[1];
                            if ($serial > $maxSerial) {
                                $maxSerial = $serial;
                            }
                        }
                    }
                    return $maxSerial;
                })
                ->first();

            // حساب الرقم التسلسلي التالي
            $nextSerial = 1;
            if ($latestProduct) {
                foreach ($latestProduct->barcodes as $barcode) {
                    if (preg_match("/^{$prefix}-(\\d{4})$/", $barcode, $matches)) {
                        $serial = (int)$matches[1];
                        if ($serial >= $nextSerial) {
                            $nextSerial = $serial + 1;
                        }
                    }
                }
            }

            $suggestedBarcode = sprintf("%s-%04d", $prefix, $nextSerial);

            return response()->json(['barcode' => $suggestedBarcode]);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'حدث خطأ أثناء اقتراح الباركود: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ تحويل رقم الفئة إلى حرف (A, B, C, ... Z, AA, BB, CC, ...)
     */
    private function indexToLetter($index)
    {
        if ($index <= 0) return 'A';
        
        // حساب عدد الحروف المطلوبة
        $numLetters = 1;
        $maxIndex = 26;
        
        while ($index > $maxIndex) {
            $numLetters++;
            $maxIndex += pow(26, $numLetters);
        }
        
        // حساب الحروف المكررة
        $letterIndex = $index - 1;
        
        // إزالة الحروف السابقة
        for ($i = 1; $i < $numLetters; $i++) {
            $letterIndex -= pow(26, $i);
        }
        
        // الحرف الأساسي (A=0, B=1, ..., Z=25)
        $letter = chr(65 + ($letterIndex % 26));
        
        // تكرار الحرف بالعدد المطلوب
        return str_repeat($letter, $numLetters);
    }

    /**
     * ✅ توليد باركود جديد لفئة محددة (يستخدم عند تغيير الفئة)
     */
    private function generateBarcodeForCategory($categoryId)
    {
        // 1. جلب ترتيب الفئة
        $categories = Category::orderBy('id')->pluck('id')->toArray();
        $categoryIndex = array_search($categoryId, $categories);
        
        if ($categoryIndex === false) {
            throw new \Exception('الفئة غير موجودة');
        }
        
        // 2. توليد البادئة (الحرف)
        $prefix = $this->indexToLetter($categoryIndex + 1);
        
        // 3. جلب آخر رقم تسلسلي مستخدم في هذه الفئة
        $maxSerial = 0;
        
        $products = Product::where('category_id', $categoryId)
            ->whereNotNull('barcodes')
            ->get();
        
        foreach ($products as $product) {
            if (is_array($product->barcodes)) {
                foreach ($product->barcodes as $barcode) {
                    // التحقق من صيغة الباركود لهذه الفئة
                    if (preg_match("/^{$prefix}-(\\d{4})$/", $barcode, $matches)) {
                        $serial = (int)$matches[1];
                        if ($serial > $maxSerial) {
                            $maxSerial = $serial;
                        }
                    }
                }
            }
        }
        
        // 4. الرقم التسلسلي الجديد
        $nextSerial = $maxSerial + 1;
        
        // 5. توليد الباركود
        return sprintf("%s-%04d", $prefix, $nextSerial);
    }
    
    public function getEditData($id)
    {
        try {
            $product = Product::find($id);
            if (!$product) {
                return response()->json(['error' => 'الصنف غير موجود'], 404);
            }
            return response()->json([
                'id' => $product->id,
                'name' => $product->name,
                'category_id' => $product->category_id,
                'description' => $product->description,
                'unit' => $product->unit,
                'is_commodity' => $product->is_commodity,
                'is_active' => $product->is_active,
                'price' => $product->price,
                'purchase_price' => $product->purchase_price,
                'stock' => $product->stock,
                'barcodes' => $product->barcodes ?? []
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'حدث خطأ: ' . $e->getMessage()], 500);
        }
    }

    /**
     * ✅ صفحة مركزية لعرض كل التغييرات مع فلاتر
     */
    public function historyIndex(Request $request)
    {
        try {
            $productId = $request->query('product_id');
            $month = $request->query('month', date('Y-m'));
            $actionType = $request->query('action_type', 'all');
            $userId = $request->query('user_id');
            
            $query = ProductHistory::with(['product', 'user']);
            
            if ($productId) {
                $query->where('product_id', $productId);
            }
            
            if ($month) {
                $query->whereYear('created_at', substr($month, 0, 4))
                      ->whereMonth('created_at', substr($month, 5, 2));
            }
            
            if ($actionType !== 'all') {
                $query->where('action_type', $actionType);
            }
            
            if ($userId) {
                $query->where('user_id', $userId);
            }
            
            $histories = $query->orderBy('created_at', 'desc')->paginate(50);
            
            $products = Product::orderBy('name')->get();
            
            // ✅ جلب المستخدمين الذين لديهم تغييرات فقط
            $users = User::whereIn('id', function ($subquery) {
                $subquery->select('user_id')
                         ->from('product_histories')
                         ->distinct();
            })->orderBy('name')->get();
            
            $months = $this->getLast12Months();
            
            $stats = [
                'total' => ProductHistory::count(),
                'this_month' => ProductHistory::whereMonth('created_at', date('m'))
                                            ->whereYear('created_at', date('Y'))
                                            ->count(),
                'updates' => ProductHistory::where('action_type', 'update')->count(),
                'creates' => ProductHistory::where('action_type', 'create')->count(),
                'deletes' => ProductHistory::where('action_type', 'delete')->count(),
            ];
            
            return view('products.product-history-index', compact(
                'histories', 
                'products', 
                'users', 
                'months',
                'stats',
                'productId',
                'month',
                'actionType',
                'userId'
            ));
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }

    /**
     * ✅ جلب آخر 12 شهر
     */
    private function getLast12Months()
    {
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $date = now()->subMonths($i);
            $months[$date->format('Y-m')] = $date->format('Y - F');
        }
        return $months;
    }

    // دالة مساعدة للحفاظ على الفلاتر بعد الإضافة/التعديل
    private function getQueryParams(Request $request)
    {
        return [
            'commodity' => $request->query('commodity', 'all'),
            'status' => $request->query('status', 'active'),
            'filter' => $request->query('filter'),
        ];
    }

    public function priceReport(Request $request)
    {
        // جلب المشاريع المميزة
        $projects = GoodsReceipt::select('project_name')
            ->whereNotNull('project_name')
            ->where('project_name', '!=', '')
            ->distinct()
            ->orderBy('project_name')
            ->pluck('project_name');
        
        // الفلاتر
        $projectName = $request->query('project_name', 'all');
        $statusFilter = $request->query('status', 'active');
        $commodityFilter = $request->query('commodity', 'all');
        $tabFilter = $request->query('tab', 'all');
        
        // ✅ جلب المنتجات التي لها رصيد فقط
        $query = Product::with(['category', 'supplier', 'warehouseStocks'])
            ->withoutGlobalScope('active')
            ->select('products.*')
            ->whereHas('warehouseStocks', function($q) {
                $q->selectRaw('SUM(stock) as total_stock')
                  ->having('total_stock', '>', 0);
            });
        
        // فلتر الحالة
        if ($statusFilter === 'active') {
            $query->where('products.is_active', 1);
        } elseif ($statusFilter === 'inactive') {
            $query->where('products.is_active', 0);
        }
        
        // فلتر السلعي/غير السلعي
        if ($commodityFilter === 'commodity') {
            $query->where('products.is_commodity', 1);
        } elseif ($commodityFilter === 'non_commodity') {
            $query->where('products.is_commodity', 0);
        }
        
        $products = $query->orderBy('products.name')->get();
        
        // ✅ إضافة آخر سعر شراء لكل منتج
        $allProductsWithData = collect();
        
        foreach ($products as $product) {
            $goodsReceiptsQuery = GoodsReceiptItem::join('goods_receipts', 'goods_receipt_items.goods_receipt_id', '=', 'goods_receipts.id')
                ->where('goods_receipt_items.product_id', $product->id)
                ->where('goods_receipt_items.is_cancelled', 0)
                ->where('goods_receipts.status', 'completed')
                ->where('goods_receipts.receipt_number', '!=', 'GR-REAL-1769195295');
            
            if ($projectName !== 'all') {
                $goodsReceiptsQuery->where('goods_receipts.project_name', $projectName);
            }
            
            $lastGoodsReceipt = $goodsReceiptsQuery
                ->orderBy('goods_receipts.receipt_date', 'desc')
                ->orderBy('goods_receipts.created_at', 'desc')
                ->select(
                    'goods_receipt_items.unit_price as price',
                    'goods_receipts.receipt_date as date',
                    'goods_receipts.project_name as project',
                    'goods_receipts.receipt_number as document_number',
                    DB::raw("'goods_receipt' as source")
                )
                ->first();
            
            // 🔹 3. اختيار الأحدث
            $lastPurchase = null;
            $source = null;
            $documentNumber = null;
            $documentDate = null;
            $documentProject = null;
            
            if ($lastGoodsReceipt) {
                $lastPurchase = $lastGoodsReceipt;
                $source = 'إذن استلام';
                $documentNumber = $lastGoodsReceipt->document_number;
                $documentDate = $lastGoodsReceipt->date;
                $documentProject = $lastGoodsReceipt->project;
            }
            
            // ✅ الحساب
            $currentPrice = (float) ($product->purchase_price ?? 0);
            $lastPrice = $lastPurchase ? (float) $lastPurchase->price : 0;
            $difference = $currentPrice - $lastPrice;
            $differencePercent = $lastPrice > 0 ? round(($difference / $lastPrice) * 100, 2) : 0;
            
            // ✅✅✅ تحديد الفئة (للتبويب) - متطابق مع without_history
            $category = 'all';
            
            if (!$lastPurchase) {
                // 🔴 أي صنف معندوش سجل شراء يبقى no_history
                $category = 'no_history';
            } elseif ($currentPrice == 0) {
                $category = 'zero_avg';
            } elseif ($lastPrice == 0) {
                $category = 'zero_last';
            } elseif ($difference > 0) {
                $category = 'increased';
            } elseif ($difference < 0) {
                $category = 'decreased';
            } else {
                $category = 'no_change';
            }
            
            $totalStock = $product->warehouseStocks->sum('stock') ?? 0;
            
            $allProductsWithData->push([
                'product' => $product,
                'last_price' => $lastPrice,
                'last_date' => $documentDate,
                'last_project' => $documentProject,
                'source' => $source,
                'document_number' => $documentNumber,
                'current_price' => $currentPrice,
                'difference' => $difference,
                'difference_percent' => $differencePercent,
                'has_purchase_history' => $lastPurchase ? true : false,
                'category' => $category,
                'total_stock' => $totalStock,
            ]);
        }
        
        // ✅ تصفية حسب التبويب
        $filteredProducts = $allProductsWithData;
        if ($tabFilter !== 'all') {
            $filteredProducts = $allProductsWithData->filter(function($item) use ($tabFilter) {
                return $item['category'] === $tabFilter;
            });
        }
        
        // ✅ إحصائيات
        $stats = [
            'total_products' => $allProductsWithData->count(),
            'with_history' => $allProductsWithData->filter(fn($item) => $item['has_purchase_history'])->count(),
            'without_history' => $allProductsWithData->filter(fn($item) => !$item['has_purchase_history'])->count(),
            'increased' => $allProductsWithData->filter(fn($item) => $item['category'] === 'increased')->count(),
            'decreased' => $allProductsWithData->filter(fn($item) => $item['category'] === 'decreased')->count(),
            'no_change' => $allProductsWithData->filter(fn($item) => $item['category'] === 'no_change')->count(),
            'zero_avg' => $allProductsWithData->filter(fn($item) => $item['category'] === 'zero_avg')->count(),
            'zero_last' => $allProductsWithData->filter(fn($item) => $item['category'] === 'zero_last')->count(),
            'from_purchase_invoice' => $allProductsWithData->filter(fn($item) => $item['source'] === 'فاتورة شراء')->count(),
            'from_goods_receipt' => $allProductsWithData->filter(fn($item) => $item['source'] === 'إذن استلام')->count(),
        ];
        
        // ✅ Log للتحقق
        \Log::info('Filtered products count (' . $tabFilter . '): ' . $filteredProducts->count());
        \Log::info('without_history count: ' . $stats['without_history']);
        \Log::info('no_history category count: ' . $allProductsWithData->filter(fn($item) => $item['category'] === 'no_history')->count());
        
        return view('products.price-report', compact(
            'filteredProducts',
            'allProductsWithData',
            'projects',
            'projectName',
            'statusFilter',
            'commodityFilter',
            'tabFilter',
            'stats'
        ));
    }
}