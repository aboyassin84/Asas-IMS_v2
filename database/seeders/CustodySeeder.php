<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CustodyHolder;
use App\Models\CustodyItem;
use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseProductStock;
use App\Services\CustodyService;
use App\Services\StockCalculationService;
use Illuminate\Database\Seeder;
use RuntimeException;

class CustodySeeder extends Seeder
{
    public function run(): void
    {
        if (CustodyHolder::where('identifier', 'EMP-1001')->exists()) {
            return;
        }

        $user = User::where('email', 'admin@asas.local')->firstOrFail();
        $warehouse = Warehouse::where('name', 'المخزن الرئيسي')->firstOrFail();

        $category = Category::firstOrCreate(
            ['name' => 'عدد وأدوات'],
            ['description' => 'عهدة تُعاد للمخزن', 'created_by' => $user->id]
        );

        $unit = ProjectUnit::firstOrCreate(
            ['unit_name' => 'ورشة الموقع'],
            [
                'warehouse_id' => $warehouse->id,
                'description' => 'وحدة تجريبية للعهد',
                'created_by' => $user->id,
            ]
        );

        $catalog = [
            'drill' => ['name' => 'دريل شحن', 'price' => 450],
            'ladder' => ['name' => 'سلم ألومنيوم', 'price' => 180],
            'meter' => ['name' => 'متر ليزر', 'price' => 95.5],
        ];

        $opening = ['drill' => 4, 'ladder' => 2, 'meter' => 3];
        $products = [];

        foreach ($catalog as $key => $row) {
            $product = Product::firstOrCreate(
                ['name' => $row['name']],
                [
                    'category_id' => $category->id,
                    'price' => $row['price'],
                    'purchase_price' => $row['price'],
                    'foreign_purchase_price' => $row['price'],
                    'base_foreign_purchase_price' => $row['price'],
                    'unit' => 'قطعة',
                    'type' => 'is_normal',
                    'is_commodity' => false,
                    'status' => 1,
                    'is_active' => 1,
                    'created_by' => $user->id,
                ]
            );

            WarehouseProductStock::firstOrCreate(
                ['warehouse_id' => $warehouse->id, 'product_id' => $product->id],
                [
                    'stock' => $opening[$key],
                    'created_by' => $user->id,
                    'last_stock_update' => now(),
                ]
            );

            StockMovement::firstOrCreate(
                [
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouse->id,
                    'project_unit_id' => $unit->id,
                    'movement_type' => 'initial',
                ],
                [
                    'quantity' => $opening[$key],
                    'movement_date' => now()->toDateString(),
                    'created_by' => $user->id,
                    'notes' => 'رصيد افتتاحي لتجربة العهد',
                ]
            );

            $products[$key] = $product;
        }

        $ahmed = CustodyHolder::create([
            'name' => 'أحمد سالم',
            'type' => 'employee',
            'identifier' => 'EMP-1001',
            'phone' => '0910001001',
            'notes' => 'فني موقع',
        ]);
        $sara = CustodyHolder::create([
            'name' => 'سارة علي',
            'type' => 'employee',
            'identifier' => 'EMP-1002',
            'phone' => '0910001002',
        ]);
        $khaled = CustodyHolder::create([
            'name' => 'خالد المقاول',
            'type' => 'contractor',
            'identifier' => 'CON-2001',
            'phone' => '0920002001',
        ]);

        $service = app(CustodyService::class);

        $service->issue([
            'custody_holder_id' => $ahmed->id,
            'warehouse_id' => $warehouse->id,
            'project_unit_id' => $unit->id,
            'custody_date' => now()->toDateString(),
            'notes' => 'عهدة موقع متأخرة على الدريل',
            'items' => [[
                'product_id' => $products['drill']->id,
                'quantity' => 1,
                'expected_return_date' => now()->subDay()->toDateString(),
            ]],
        ], $user->id);

        $service->issue([
            'custody_holder_id' => $ahmed->id,
            'warehouse_id' => $warehouse->id,
            'project_unit_id' => $unit->id,
            'custody_date' => now()->toDateString(),
            'notes' => 'سلم ما زال في المدة',
            'items' => [[
                'product_id' => $products['ladder']->id,
                'quantity' => 1,
                'expected_return_date' => now()->addDays(10)->toDateString(),
            ]],
        ], $user->id);

        $service->issue([
            'custody_holder_id' => $sara->id,
            'warehouse_id' => $warehouse->id,
            'project_unit_id' => $unit->id,
            'custody_date' => now()->toDateString(),
            'items' => [[
                'product_id' => $products['meter']->id,
                'quantity' => 2,
                'expected_return_date' => now()->addDays(5)->toDateString(),
            ]],
        ], $user->id);

        $service->issue([
            'custody_holder_id' => $khaled->id,
            'warehouse_id' => $warehouse->id,
            'project_unit_id' => $unit->id,
            'custody_date' => now()->toDateString(),
            'items' => [[
                'product_id' => $products['drill']->id,
                'quantity' => 1,
                'expected_return_date' => now()->addDays(3)->toDateString(),
            ]],
        ], $user->id);

        $saraMeter = CustodyItem::where('product_id', $products['meter']->id)
            ->whereHas('custody', fn ($q) => $q->where('custody_holder_id', $sara->id))
            ->firstOrFail();

        $service->move([
            'type' => 'return',
            'custody_holder_id' => $sara->id,
            'movement_date' => now()->toDateString(),
            'notes' => 'إرجاع جهاز واحد',
            'lines' => [[
                'custody_item_id' => $saraMeter->id,
                'quantity' => 1,
            ]],
        ], $user->id);

        $service->move([
            'type' => 'transfer',
            'custody_holder_id' => $sara->id,
            'to_holder_id' => $ahmed->id,
            'movement_date' => now()->toDateString(),
            'notes' => 'نقل الجهاز المتبقي لأحمد',
            'lines' => [[
                'custody_item_id' => $saraMeter->id,
                'quantity' => 1,
            ]],
        ], $user->id);

        $khaledDrill = CustodyItem::where('product_id', $products['drill']->id)
            ->whereHas('custody', fn ($q) => $q->where('custody_holder_id', $khaled->id))
            ->firstOrFail();

        $service->move([
            'type' => 'damage',
            'custody_holder_id' => $khaled->id,
            'movement_date' => now()->toDateString(),
            'notes' => 'الجهاز سقط وتلف',
            'lines' => [[
                'custody_item_id' => $khaledDrill->id,
                'quantity' => 1,
            ]],
        ], $user->id);

        $stock = app(StockCalculationService::class);
        $expected = ['drill' => 2, 'ladder' => 1, 'meter' => 2];
        foreach ($expected as $key => $qty) {
            $product = $products[$key];
            $available = $stock->calculateAvailableForUnit($product->id, $unit->id, true);
            $warehouseQty = (float) WarehouseProductStock::where('warehouse_id', $warehouse->id)
                ->where('product_id', $product->id)
                ->sum('stock');
            if (abs($available - $qty) > 0.001 || abs($warehouseQty - $qty) > 0.001) {
                throw new RuntimeException("رصيد {$product->name} غير متطابق. المتاح {$available} والمخزن {$warehouseQty} والمتوقع {$qty}");
            }
        }
    }
}
