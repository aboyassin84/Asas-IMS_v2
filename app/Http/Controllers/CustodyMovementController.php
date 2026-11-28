<?php

namespace App\Http\Controllers;

use App\Models\CustodyHolder;
use App\Models\CustodyItem;
use App\Models\CustodyMovement;
use App\Models\CustodyMovementItem;
use App\Services\CustodyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

class CustodyMovementController extends Controller
{
    public function __construct(private CustodyService $custodyService)
    {
    }

    public function index(Request $request)
    {
        $warehouseIds = auth()->user()->warehouses->pluck('id');
        $type = $request->get('type');
        $from = $this->dateOrDefault($request->input('from'), now()->subMonth()->startOfMonth()->toDateString());
        $to = $this->dateOrDefault($request->input('to'), now()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $movements = CustodyMovement::with(['holder', 'toHolder', 'warehouse', 'items'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->when(in_array($type, ['return', 'transfer', 'damage'], true), fn ($q) => $q->where('type', $type))
            ->whereDate('movement_date', '>=', $from)
            ->whereDate('movement_date', '<=', $to)
            ->latest('movement_date')
            ->latest('id')
            ->get();

        return view('custody_movements.index', compact('movements', 'type', 'from', 'to'));
    }

    public function create(Request $request)
    {
        $warehouseIds = auth()->user()->warehouses->pluck('id');
        $holders = CustodyHolder::where('is_active', true)->orderBy('name')->get();
        $holder = null;
        $lines = collect();

        if ($request->filled('holder_id')) {
            $holder = CustodyHolder::find($request->integer('holder_id'));
            if ($holder) {
                $lines = CustodyItem::with(['product', 'custody.warehouse', 'projectUnit'])
                    ->whereHas('custody', function ($q) use ($holder, $warehouseIds) {
                        $q->where('custody_holder_id', $holder->id)->whereIn('warehouse_id', $warehouseIds);
                    })
                    ->get()
                    ->filter(fn ($item) => $item->remaining > 0.0001)
                    ->values();
            }
        }

        return view('custody_movements.create', compact('holders', 'holder', 'lines'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['return', 'transfer', 'damage'])],
            'custody_holder_id' => 'required|exists:custody_holders,id',
            'to_holder_id' => 'nullable|exists:custody_holders,id',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.custody_item_id' => 'required|exists:custody_items,id',
            'lines.*.quantity' => 'nullable|numeric|min:0',
        ]);

        $warehouseIds = auth()->user()->warehouses->pluck('id');
        $itemIds = collect($data['lines'])->pluck('custody_item_id');
        $outside = CustodyItem::with('custody')
            ->whereIn('id', $itemIds)
            ->get()
            ->contains(fn ($item) => !$warehouseIds->contains((int) $item->custody->warehouse_id));

        if ($outside) {
            return back()->withInput()->withErrors(['lines' => 'أحد الأسطر خارج مخازنك.']);
        }

        try {
            $movement = $this->custodyService->move($data, auth()->id());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('custody movement: ' . $e->getMessage());
            return back()->withInput()->withErrors(['lines' => 'تعذر حفظ الحركة.']);
        }

        return redirect()
            ->route('custody_returns.show', $movement)
            ->with('success', 'تم تسجيل ' . $movement->type_label . ' ' . $movement->movement_number);
    }

    public function damagesReport(Request $request)
    {
        $warehouseIds = auth()->user()->warehouses->pluck('id');
        $from = $this->dateOrDefault($request->input('from'), now()->startOfMonth()->toDateString());
        $to = $this->dateOrDefault($request->input('to'), now()->toDateString());
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $holderId = $request->integer('holder_id') ?: null;
        $warehouseId = $request->integer('warehouse_id') ?: null;
        if ($warehouseId && !$warehouseIds->contains($warehouseId)) {
            $warehouseId = null;
        }

        $rows = CustodyMovementItem::query()
            ->with([
                'product:id,name,unit',
                'projectUnit:id,unit_name',
                'custodyItem.custody:id,custody_number',
                'movement.holder:id,name,identifier,type',
                'movement.warehouse:id,name',
                'movement.creator:id,name',
                'movement.custody:id,custody_number',
            ])
            ->whereHas('movement', function ($q) use ($warehouseIds, $from, $to, $holderId, $warehouseId) {
                $q->where('type', 'damage')
                    ->whereIn('warehouse_id', $warehouseIds)
                    ->whereDate('movement_date', '>=', $from)
                    ->whereDate('movement_date', '<=', $to);
                if ($holderId) {
                    $q->where('custody_holder_id', $holderId);
                }
                if ($warehouseId) {
                    $q->where('warehouse_id', $warehouseId);
                }
            })
            ->get()
            ->sortByDesc(fn ($row) => sprintf(
                '%s-%010d-%010d',
                optional($row->movement?->movement_date)->format('Ymd') ?? '00000000',
                (int) $row->custody_movement_id,
                (int) $row->id
            ))
            ->values();

        $stats = [
            'movements' => $rows->pluck('custody_movement_id')->unique()->count(),
            'holders' => $rows->pluck('movement.custody_holder_id')->unique()->count(),
            'quantity' => round($rows->sum('quantity'), 3),
            'value' => round($rows->sum(fn ($row) => $row->quantity * $row->unit_cost), 3),
        ];

        $holders = CustodyHolder::orderBy('name')->get(['id', 'name', 'identifier']);
        $warehouses = auth()->user()->warehouses;

        return view('custody_movements.damages_report', compact(
            'rows',
            'stats',
            'from',
            'to',
            'holderId',
            'warehouseId',
            'holders',
            'warehouses'
        ));
    }

    public function show(CustodyMovement $movement)
    {
        $warehouseIds = auth()->user()->warehouses->pluck('id');
        if (!$warehouseIds->contains((int) $movement->warehouse_id)) {
            abort(403);
        }

        $movement->load([
            'holder',
            'toHolder',
            'warehouse',
            'custody',
            'resultingCustody',
            'items.product',
            'items.custodyItem.custody',
            'creator',
        ]);

        return view('custody_movements.show', compact('movement'));
    }

    private function dateOrDefault(mixed $value, string $fallback): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $fallback;
        }

        $date = date_create_from_format('Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : $fallback;
    }
}
