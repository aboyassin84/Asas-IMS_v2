<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductComponent;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Helpers\DecimalHelper;

class ProductComponentController extends Controller
{
    public function index()
    {
        $composites = Product::where('type', 'is_composite')
            ->with('components.componentProduct', 'category')
            ->get();
        $products = Product::where('type', 'is_normal')
            ->where('status', 1)
            ->get();
        $categories = Category::all();

        return view('composite_products', compact('composites', 'products', 'categories'));
    }

    public function create()
    {
        return $this->index();
    }

    public function show($id)
    {
        return $this->index();
    }

    public function edit($id)
    {
        return $this->index();
    }

    public function destroy($id)
    {
        return redirect()->route('composite_products.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id',
            'quantities' => 'required|array',
            'quantities.*' => 'numeric|min:0.001|decimal:0,3',
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Calculate total selling price and purchase price
                $totalSellingPrice = 0;
                $totalPurchasePrice = 0;

                foreach ($request->product_ids as $index => $productId) {
                    $product = Product::findOrFail($productId);
                    $quantity = $request->quantities[$index];
                    $totalSellingPrice += $product->price * $quantity;
                    $totalPurchasePrice += $product->purchase_price * $quantity;
                }

                $composite = Product::create([
                    'name' => $request->name,
                    'category_id' => $request->category_id,
                    'price' => $totalSellingPrice,
                    'purchase_price' => $totalPurchasePrice,
                    'base_foreign_purchase_price' => 0,
                    'foreign_purchase_price' => 0,
                    'description' => $request->description,
                    'type' => 'is_composite',
                    'stock' => 0,
                    'created_by' => auth()->id(),
                ]);

                foreach ($request->product_ids as $index => $productId) {
                    ProductComponent::create([
                        'composite_product_id' => $composite->id,
                        'component_product_id' => $productId,
                        'quantity' => DecimalHelper::toFloat($request->quantities[$index]),
                    ]);
                }
            });

            return redirect()->route('composite_products.index')
                ->with('success', 'تم إنشاء المنتج المركب بنجاح!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'حدث خطأ أثناء إنشاء المنتج المركب: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id',
            'quantities' => 'required|array',
            'quantities.*' => 'numeric|min:0.001|decimal:0,3',
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $composite = Product::where('type', 'is_composite')->findOrFail($id);

                // Calculate total selling price and purchase price
                $totalSellingPrice = 0;
                $totalPurchasePrice = 0;

                foreach ($request->product_ids as $index => $productId) {
                    $product = Product::findOrFail($productId);
                    $quantity = $request->quantities[$index];
                    $totalSellingPrice += $product->price * $quantity;
                    $totalPurchasePrice += $product->purchase_price * $quantity;
                }

                $composite->update([
                    'name' => $request->name,
                    'category_id' => $request->category_id,
                    'price' => $totalSellingPrice,
                    'purchase_price' => $totalPurchasePrice,
                    'description' => $request->description,
                ]);

                ProductComponent::where('composite_product_id', $composite->id)->delete();
                foreach ($request->product_ids as $index => $productId) {
                    ProductComponent::create([
                        'composite_product_id' => $composite->id,
                        'component_product_id' => $productId,
                        'quantity' => DecimalHelper::toFloat($request->quantities[$index]),
                    ]);
                }
            });

            return redirect()->route('composite_products.index')
                ->with('success', 'تم تعديل المنتج المركب بنجاح!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'حدث خطأ أثناء تعديل المنتج المركب: ' . $e->getMessage())
                ->withInput();
        }
    }
}