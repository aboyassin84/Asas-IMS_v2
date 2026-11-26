<?php

namespace App\Services;

use App\Helpers\DecimalHelper;
use App\Models\Custody;
use App\Models\CustodyHolder;
use App\Models\CustodyItem;
use App\Models\CustodyMovement;
use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\StockMovement;
use App\Models\WarehouseProductStock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class CustodyService
{
    public function __construct(private StockCalculationService $stock)
    {
    }

    public function issue(array $data, int $userId): Custody
    {
        $unit = ProjectUnit::find($data['project_unit_id']);
        if (!$unit || (int) $unit->warehouse_id !== (int) $data['warehouse_id']) {
            throw new RuntimeException('الوحدة المحددة غير تابعة للمخزن المختار.');
        }

        $holder = CustodyHolder::find($data['custody_holder_id']);
        if (!$holder || !$holder->is_active) {
            throw new RuntimeException('حامل العهدة غير متاح.');
        }

        $items = collect($data['items'])->sortBy('product_id')->values();
        $locks = $this->acquireLocks($data['warehouse_id'], $items->pluck('product_id')->all());

        try {
            $pairs = $items->map(fn ($item) => [(int) $item['product_id'], (int) $unit->id])->all();

            $custody = DB::transaction(function () use ($data, $userId, $unit, $items) {
                $prepared = [];
                $total = 0;

                foreach ($items as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    $quantity = DecimalHelper::toFloat($item['quantity']);
                    $available = $this->stock->calculateAvailableForUnit($product->id, $unit->id, true);

                    if ($available + 0.0001 < $quantity) {
                        throw new RuntimeException("رصيد {$product->name} في الوحدة غير كافٍ. المتاح: {$available}، المطلوب: {$quantity}");
                    }

                    $warehouseStock = $this->warehouseStock($data['warehouse_id'], $product->id);
                    if ($warehouseStock + 0.0001 < $quantity) {
                        throw new RuntimeException("رصيد {$product->name} في المخزن غير كافٍ. المتاح: {$warehouseStock}، المطلوب: {$quantity}");
                    }

                    $unitCost = DecimalHelper::toFloat($product->purchase_price);
                    $prepared[] = [
                        'product' => $product,
                        'quantity' => $quantity,
                        'unit_cost' => $unitCost,
                        'expected_return_date' => $item['expected_return_date'],
                    ];
                    $total = DecimalHelper::add($total, DecimalHelper::multiply($quantity, $unitCost));
                }

                $custody = Custody::create([
                    'custody_number' => $this->nextCustodyNumber(),
                    'custody_holder_id' => $data['custody_holder_id'],
                    'warehouse_id' => $data['warehouse_id'],
                    'project_unit_id' => $unit->id,
                    'custody_date' => $data['custody_date'],
                    'origin' => 'issue',
                    'status' => 'open',
                    'total_cost' => $total,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $userId,
                ]);

                foreach ($prepared as $row) {
                    $custody->items()->create([
                        'product_id' => $row['product']->id,
                        'project_unit_id' => $unit->id,
                        'quantity' => $row['quantity'],
                        'unit_cost' => $row['unit_cost'],
                        'expected_return_date' => $row['expected_return_date'],
                    ]);

                    $this->subtractWarehouseStock($data['warehouse_id'], $row['product']->id, $row['quantity'], $userId);

                    StockMovement::create([
                        'product_id' => $row['product']->id,
                        'warehouse_id' => $data['warehouse_id'],
                        'project_unit_id' => $unit->id,
                        'quantity' => -1 * $row['quantity'],
                        'movement_type' => 'Custody',
                        'movement_date' => $data['custody_date'],
                        'custody_id' => $custody->id,
                        'created_by' => $userId,
                        'notes' => $custody->custody_number,
                    ]);
                }

                return $custody;
            });

            $this->refreshQuietly($pairs);

            return $custody->load('items');
        } finally {
            $this->releaseLocks($locks);
        }
    }

    public function move(array $data, int $userId): CustodyMovement
    {
        $lines = collect($data['lines'])
            ->filter(fn ($line) => DecimalHelper::toFloat($line['quantity'] ?? 0) > 0)
            ->values();

        if ($lines->isEmpty()) {
            throw new RuntimeException('أدخل كمية على سطر واحد على الأقل.');
        }

        $itemIds = $lines->pluck('custody_item_id')->map(fn ($id) => (int) $id)->all();
        $sourceItems = CustodyItem::with('custody.custodyHolder', 'product')
            ->whereIn('id', $itemIds)
            ->get()
            ->keyBy('id');

        if ($sourceItems->count() !== count(array_unique($itemIds))) {
            throw new RuntimeException('أحد أسطر العهدة غير موجود.');
        }

        $holderId = (int) $data['custody_holder_id'];
        $warehouseIds = $sourceItems->pluck('custody.warehouse_id')->unique();
        if ($warehouseIds->count() !== 1) {
            throw new RuntimeException('الحركة تكون من مخزن واحد.');
        }
        if ($data['type'] === 'transfer' && $sourceItems->pluck('project_unit_id')->unique()->count() !== 1) {
            throw new RuntimeException('نقل العهدة يكون من وحدة واحدة في كل حركة.');
        }
        $warehouseId = (int) $warehouseIds->first();

        foreach ($sourceItems as $item) {
            if ((int) $item->custody->custody_holder_id !== $holderId) {
                throw new RuntimeException('السطر لا يخص حامل العهدة المختار.');
            }
        }

        if ($data['type'] === 'transfer') {
            $to = CustodyHolder::find($data['to_holder_id'] ?? 0);
            if (!$to || !$to->is_active) {
                throw new RuntimeException('اختر الشخص الذي ستُنقل إليه العهدة.');
            }
            if ((int) $to->id === $holderId) {
                throw new RuntimeException('لا يمكن نقل العهدة لنفس الشخص.');
            }
        }

        $productIds = $sourceItems->pluck('product_id')->all();
        $locks = $this->acquireLocks($warehouseId, $productIds);

        try {
            $pairs = $sourceItems->map(fn ($item) => [(int) $item->product_id, (int) $item->project_unit_id])->values()->all();

            $movement = DB::transaction(function () use ($data, $userId, $lines, $sourceItems, $warehouseId, $holderId) {
                $prepared = [];
                $total = 0;

                foreach ($lines as $line) {
                    $item = $sourceItems[(int) $line['custody_item_id']]->fresh();
                    $quantity = DecimalHelper::toFloat($line['quantity']);
                    if ($quantity - $item->remaining > 0.0001) {
                        throw new RuntimeException("كمية {$item->product->name} أكبر من المتبقي ({$item->remaining}).");
                    }
                    $prepared[] = ['item' => $item, 'quantity' => $quantity];
                    $total = DecimalHelper::add($total, DecimalHelper::multiply($quantity, $item->unit_cost));
                }

                $movement = CustodyMovement::create([
                    'movement_number' => $this->nextMovementNumber($data['type']),
                    'type' => $data['type'],
                    'custody_holder_id' => $holderId,
                    'to_holder_id' => $data['type'] === 'transfer' ? $data['to_holder_id'] : null,
                    'warehouse_id' => $warehouseId,
                    'custody_id' => $prepared[0]['item']->custody_id,
                    'movement_date' => $data['movement_date'],
                    'total_cost' => $total,
                    'notes' => $data['notes'] ?? null,
                    'created_by' => $userId,
                ]);

                foreach ($prepared as $row) {
                    $item = $row['item'];
                    $quantity = $row['quantity'];

                    $movement->items()->create([
                        'custody_item_id' => $item->id,
                        'product_id' => $item->product_id,
                        'project_unit_id' => $item->project_unit_id,
                        'quantity' => $quantity,
                        'unit_cost' => $item->unit_cost,
                    ]);

                    if ($data['type'] === 'return') {
                        $item->returned_qty = DecimalHelper::add($item->returned_qty, $quantity);
                        $this->addWarehouseStock($warehouseId, $item->product_id, $quantity, $userId);
                        StockMovement::create([
                            'product_id' => $item->product_id,
                            'warehouse_id' => $warehouseId,
                            'project_unit_id' => $item->project_unit_id,
                            'quantity' => $quantity,
                            'movement_type' => 'CustodyReturn',
                            'movement_date' => $data['movement_date'],
                            'custody_id' => $item->custody_id,
                            'created_by' => $userId,
                            'notes' => $movement->movement_number,
                        ]);
                    } elseif ($data['type'] === 'damage') {
                        $item->damaged_qty = DecimalHelper::add($item->damaged_qty, $quantity);
                    } else {
                        $item->transferred_qty = DecimalHelper::add($item->transferred_qty, $quantity);
                    }

                    $item->save();
                }

                if ($data['type'] === 'transfer') {
                    $resulting = $this->openTransferredCustody($movement, $prepared, $userId, $data);
                    $movement->resulting_custody_id = $resulting->id;
                    $movement->save();
                }

                $preparedMap = collect($prepared)->pluck('item.custody_id')->unique();
                foreach ($preparedMap as $custodyId) {
                    $this->syncStatus(Custody::find($custodyId));
                }

                return $movement;
            });

            $this->refreshQuietly($pairs);

            return $movement->load('items', 'resultingCustody');
        } finally {
            $this->releaseLocks($locks);
        }
    }

    public function syncStatus(Custody $custody): void
    {
        $custody->load('items');
        $remaining = $custody->items->sum(fn ($item) => $item->remaining);
        $issued = $custody->items->sum('quantity');

        if ($remaining <= 0.0001) {
            $status = 'closed';
        } elseif ($remaining + 0.0001 < $issued) {
            $status = 'partial';
        } else {
            $status = 'open';
        }

        $custody->update(['status' => $status]);
    }

    private function openTransferredCustody(CustodyMovement $movement, array $prepared, int $userId, array $data): Custody
    {
        $first = $prepared[0]['item'];
        $custody = Custody::create([
            'custody_number' => $this->nextCustodyNumber(),
            'custody_holder_id' => $data['to_holder_id'],
            'warehouse_id' => $first->custody->warehouse_id,
            'project_unit_id' => $first->project_unit_id,
            'custody_date' => $data['movement_date'],
            'origin' => 'transfer',
            'status' => 'open',
            'source_movement_id' => $movement->id,
            'total_cost' => $movement->total_cost,
            'notes' => 'نقل عهدة من ' . $first->custody->custody_number,
            'created_by' => $userId,
        ]);

        foreach ($prepared as $row) {
            $custody->items()->create([
                'product_id' => $row['item']->product_id,
                'project_unit_id' => $row['item']->project_unit_id,
                'quantity' => $row['quantity'],
                'unit_cost' => $row['item']->unit_cost,
                'expected_return_date' => $row['item']->expected_return_date,
            ]);
        }

        return $custody;
    }

    private function nextCustodyNumber(): string
    {
        $prefix = 'C-' . now()->format('ym') . '-';
        $latest = Custody::where('custody_number', 'like', $prefix . '%')->orderByDesc('custody_number')->value('custody_number');
        $seq = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function nextMovementNumber(string $type): string
    {
        $prefix = match ($type) {
            'transfer' => 'T-',
            'damage' => 'D-',
            default => 'R-',
        } . now()->format('ym') . '-';

        $latest = CustodyMovement::where('movement_number', 'like', $prefix . '%')->orderByDesc('movement_number')->value('movement_number');
        $seq = $latest ? ((int) substr($latest, -4)) + 1 : 1;

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function warehouseStock(int $warehouseId, int $productId): float
    {
        return DecimalHelper::toFloat(
            WarehouseProductStock::where('warehouse_id', $warehouseId)->where('product_id', $productId)->sum('stock')
        );
    }

    private function subtractWarehouseStock(int $warehouseId, int $productId, float $quantity, int $userId): void
    {
        $rows = WarehouseProductStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $left = $quantity;
        foreach ($rows as $row) {
            if ($left <= 0.0001) {
                break;
            }
            $take = min((float) $row->stock, $left);
            $row->stock = DecimalHelper::subtract($row->stock, $take);
            $row->last_outgoing_stock = $take;
            $row->last_stock_update = now();
            $row->updated_by = $userId;
            $row->save();
            $left = DecimalHelper::subtract($left, $take);
        }

        if ($left > 0.0001) {
            throw new RuntimeException('رصيد المخزن تغيّر أثناء الحفظ.');
        }
    }

    private function addWarehouseStock(int $warehouseId, int $productId, float $quantity, int $userId): void
    {
        $row = WarehouseProductStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($row) {
            $row->stock = DecimalHelper::add($row->stock, $quantity);
            $row->last_incoming_stock = $quantity;
            $row->last_stock_update = now();
            $row->updated_by = $userId;
            $row->save();
            return;
        }

        WarehouseProductStock::create([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'stock' => $quantity,
            'last_incoming_stock' => $quantity,
            'last_stock_update' => now(),
            'created_by' => $userId,
        ]);
    }

    private function acquireLocks(int $warehouseId, array $productIds): array
    {
        $locks = [];
        foreach (collect($productIds)->map(fn ($id) => (int) $id)->unique()->sort()->values() as $productId) {
            $lock = Cache::lock("custody:{$warehouseId}:{$productId}", 15);
            if (!$lock->get()) {
                $this->releaseLocks($locks);
                throw new RuntimeException('يتم معالجة حركة على هذا الصنف حالياً.');
            }
            $locks[] = $lock;
        }

        return $locks;
    }

    private function releaseLocks(array $locks): void
    {
        foreach ($locks as $lock) {
            try {
                $lock->release();
            } catch (\Throwable $e) {
                Log::warning('custody lock release: ' . $e->getMessage());
            }
        }
    }

    private function refreshQuietly(array $pairs): void
    {
        try {
            $this->stock->refreshUnitBalances($pairs);
        } catch (\Throwable $e) {
            Log::warning('custody snapshot: ' . $e->getMessage());
        }
    }
}
