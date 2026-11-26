<?php

namespace App\Http\Controllers;

use App\Models\Custody;
use App\Models\CustodyHolder;
use App\Models\CustodyItem;
use App\Models\CustodyMovement;
use App\Models\ProjectUnit;
use App\Models\WarehouseProductStock;
use App\Services\CustodyService;
use App\Services\StockCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

class CustodyController extends Controller
{
    public function __construct(
        private CustodyService $custodyService,
        private StockCalculationService $stockService
    ) {
    }

    public function index(Request $request)
    {
        $warehouseIds = $this->warehouseIds();
        $holders = CustodyHolder::orderBy('name')->get();

        $openItems = CustodyItem::with(['product', 'projectUnit', 'custody.custodyHolder', 'custody.warehouse'])
            ->whereHas('custody', fn ($q) => $q->whereIn('warehouse_id', $warehouseIds))
            ->get()
            ->filter(fn ($item) => $item->remaining > 0.0001)
            ->values();

        $stats = [
            'holders' => $holders->count(),
            'open_lines' => $openItems->count(),
            'overdue' => $openItems->where('line_status', 'overdue')->count(),
            'value' => round($openItems->sum(fn ($item) => $item->remaining * $item->unit_cost), 3),
        ];

        $people = $holders->map(function ($holder) use ($openItems) {
            $lines = $openItems->where('custody.custody_holder_id', $holder->id);
            return [
                'holder' => $holder,
                'lines' => $lines->count(),
                'overdue' => $lines->where('line_status', 'overdue')->count(),
                'value' => round($lines->sum(fn ($item) => $item->remaining * $item->unit_cost), 3),
            ];
        });

        $custodies = Custody::with(['custodyHolder', 'warehouse', 'projectUnit'])
            ->forWarehouses($warehouseIds)
            ->latest('custody_date')
            ->latest('id')
            ->limit(12)
            ->get();

        $movements = CustodyMovement::with(['holder', 'toHolder'])
            ->whereIn('warehouse_id', $warehouseIds)
            ->latest('movement_date')
            ->latest('id')
            ->limit(8)
            ->get();

        return view('custodies.index', compact('stats', 'people', 'openItems', 'custodies', 'movements', 'holders'));
    }

    public function create()
    {
        return view('custodies.create', [
            'warehouses' => auth()->user()->warehouses,
            'holders' => CustodyHolder::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'custody_holder_id' => 'required|exists:custody_holders,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'project_unit_id' => 'required|exists:project_units,id',
            'custody_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.expected_return_date' => 'required|date|after_or_equal:custody_date',
        ]);

        if (!$this->ownsWarehouse($data['warehouse_id'])) {
            return back()->withInput()->withErrors(['warehouse_id' => 'ليس لديك إذن لهذا المخزن.']);
        }

        try {
            $custody = $this->custodyService->issue($data, auth()->id());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        } catch (\Throwable $e) {
            Log::error('custody issue: ' . $e->getMessage());
            return back()->withInput()->withErrors(['items' => 'تعذر إصدار العهدة.']);
        }

        return redirect()->route('custodies.show', $custody)->with('success', 'تم إصدار العهدة ' . $custody->custody_number);
    }

    public function show(Custody $custody)
    {
        $this->guardCustody($custody);
        $custody->load([
            'custodyHolder',
            'warehouse',
            'projectUnit',
            'creator',
            'items.product',
            'movements.items.product',
            'movements.toHolder',
        ]);

        return view('custodies.show', compact('custody'));
    }

    public function print(Custody $custody)
    {
        $this->guardCustody($custody);
        $custody->load(['custodyHolder', 'warehouse', 'projectUnit', 'items.product', 'creator']);

        return view('custodies.print', compact('custody'));
    }

    public function statementPage(Request $request)
    {
        $warehouseIds = $this->warehouseIds();
        $holders = CustodyHolder::orderBy('name')->get();
        $holder = null;
        $items = collect();
        $movements = collect();

        if ($request->filled('holder_id')) {
            $holder = CustodyHolder::find($request->integer('holder_id'));
            if ($holder) {
                $items = CustodyItem::with(['product', 'custody.warehouse', 'projectUnit'])
                    ->whereHas('custody', function ($q) use ($holder, $warehouseIds) {
                        $q->where('custody_holder_id', $holder->id)->whereIn('warehouse_id', $warehouseIds);
                    })
                    ->get();
                $movements = CustodyMovement::with(['items.product', 'toHolder', 'warehouse'])
                    ->where('custody_holder_id', $holder->id)
                    ->whereIn('warehouse_id', $warehouseIds)
                    ->latest('movement_date')
                    ->get();
            }
        }

        return view('custodies.statement', compact('holders', 'holder', 'items', 'movements'));
    }

    public function holdersReport()
    {
        $warehouseIds = $this->warehouseIds();
        $openItems = CustodyItem::with('custody')
            ->whereHas('custody', fn ($q) => $q->whereIn('warehouse_id', $warehouseIds))
            ->get()
            ->filter(fn ($item) => $item->remaining > 0.0001);

        $rows = CustodyHolder::orderBy('name')->get()->map(function ($holder) use ($openItems) {
            $lines = $openItems->where('custody.custody_holder_id', $holder->id);
            return [
                'holder' => $holder,
                'lines' => $lines->count(),
                'quantity' => round($lines->sum('remaining'), 3),
                'overdue' => $lines->where('line_status', 'overdue')->count(),
                'value' => round($lines->sum(fn ($item) => $item->remaining * $item->unit_cost), 3),
            ];
        });

        return view('custodies.holders_report', compact('rows'));
    }

    public function storeCustodyHolder(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(['employee', 'contractor'])],
            'identifier' => 'required|string|max:50|unique:custody_holders,identifier',
            'phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ]);

        CustodyHolder::create($data + ['is_active' => true]);

        return back()->with('success', 'تم تسجيل حامل العهدة.');
    }

    public function getUnitsByWarehouse($warehouseId)
    {
        if (!$this->ownsWarehouse($warehouseId)) {
            abort(403);
        }

        return response()->json(
            ProjectUnit::where('warehouse_id', $warehouseId)->orderBy('unit_name')->get(['id', 'unit_name'])
        );
    }

    public function getProductsByWarehouse(Request $request)
    {
        $unit = ProjectUnit::findOrFail($request->integer('project_unit_id'));
        if (!$this->ownsWarehouse($unit->warehouse_id)) {
            abort(403);
        }

        $rows = WarehouseProductStock::with('product')
            ->where('warehouse_id', $unit->warehouse_id)
            ->where('stock', '>', 0)
            ->get();

        $products = [];
        foreach ($rows as $row) {
            if (!$row->product) {
                continue;
            }
            $available = $this->stockService->calculateAvailableForUnit($row->product_id, $unit->id, true);
            if ($available <= 0.0001) {
                continue;
            }
            $products[] = [
                'id' => $row->product_id,
                'name' => $row->product->name,
                'available' => $available,
                'price' => (float) $row->product->purchase_price,
            ];
        }

        return response()->json($products);
    }

    private function warehouseIds()
    {
        return auth()->user()->warehouses->pluck('id');
    }

    private function ownsWarehouse($warehouseId): bool
    {
        return $this->warehouseIds()->contains((int) $warehouseId);
    }

    private function guardCustody(Custody $custody): void
    {
        if (!$this->ownsWarehouse($custody->warehouse_id)) {
            abort(403);
        }
    }
}
