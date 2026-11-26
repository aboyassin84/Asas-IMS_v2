<?php

namespace App\Observers;

use App\Models\Product;
use App\Models\ProductComponent;

class ProductObserver
{
    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product)
    {
        // لو المنتج ده عادي وتغير سعره أو سعر التكلفة
        if ($product->type === 'is_normal' && ($product->isDirty('price') || $product->isDirty('purchase_price'))) {
            // نبحث عن كل المنتجات المجمعة اللي فيها المنتج ده كمكون
            $compositeIds = ProductComponent::where('component_product_id', $product->id)
                ->pluck('composite_product_id')
                ->unique();

            // نحدث كل منتج مجمع
            foreach ($compositeIds as $compositeId) {
                $composite = Product::find($compositeId);
                if ($composite) {
                    $this->updateCompositePrices($composite);
                }
            }
        }
    }

    /**
     * Update the prices of a composite product based on its components.
     */
    protected function updateCompositePrices(Product $composite)
    {
        $totalPurchasePrice = 0;

        foreach ($composite->components as $component) {
            $totalPurchasePrice += $component->componentProduct->purchase_price * $component->quantity;
        }

        $composite->update([
            'price' => $totalPurchasePrice,
            'purchase_price' => $totalPurchasePrice,
        ]);
    }
}