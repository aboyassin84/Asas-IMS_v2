<?php

namespace App\Http\Controllers;

use App\Models\AssemblyBom;
use App\Models\Scaffold;
use App\Models\ScaffoldBalance;
use App\Models\ScaffoldMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ScaffoldController extends Controller
{
    private function warehouseIds()
    {
        return Auth::user()->warehouses()->pluck('warehouses.id');
    }

    private function warehouses()
    {
        return Warehouse::whereIn('id', $this->warehouseIds())->orderBy('name')->get();
    }

    public function index()
    {
        $warehouses = $this->warehouses();
        $scaffolds = Scaffold::with(['balances.warehouse'])->orderByDesc('id')->get();
        $warehousesWithBalance = $warehouses->filter(function ($warehouse) use ($scaffolds) {
            return $scaffolds->contains(function ($scaffold) use ($warehouse) {
                return $scaffold->balances->where('warehouse_id', $warehouse->id)->sum('quantity') > 0;
            });
        })->count();

        return view('scaffolds.index', compact('scaffolds', 'warehouses', 'warehousesWithBalance'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => 'required|in:scaffold,other',
            'name' => 'required|string|max:255',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        if ($data['category'] !== 'scaffold') {
            $data['length'] = $data['width'] = $data['height'] = null;
        }

        Scaffold::create($data);

        return back()->with('success', 'تمت إضافة الصنف بنجاح.');
    }

    public function update(Request $request, $id)
    {
        $scaffold = Scaffold::findOrFail($id);
        $data = $request->validate([
            'category' => 'required|in:scaffold,other',
            'name' => 'required|string|max:255',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        if ($data['category'] !== 'scaffold') {
            $data['length'] = $data['width'] = $data['height'] = null;
        }

        $scaffold->update($data);

        return back()->with('success', 'تم تحديث بيانات الصنف.');
    }

    public function destroy($id)
    {
        $scaffold = Scaffold::findOrFail($id);
        if ($scaffold->balances()->where('quantity', '>', 0)->exists()) {
            return back()->with('error', 'لا يمكن الحذف لأن للصنف أرصدة في المخازن.');
        }

        $scaffold->delete();

        return back()->with('success', 'تم حذف الصنف.');
    }

    public function updateBalance(Request $request)
    {
        $warehouseIds = $this->warehouseIds();
        $data = $request->validate([
            'scaffold_id' => 'required|exists:scaffolds,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'quantity' => 'required|integer|min:0',
            'reason' => 'nullable|string',
            'receiver_name' => 'nullable|string|max:255',
        ]);

        if (!$warehouseIds->contains((int) $data['warehouse_id'])) {
            return back()->with('error', 'المخزن خارج صلاحياتك.');
        }

        $scaffold = Scaffold::findOrFail($data['scaffold_id']);
        $oldQuantity = $scaffold->getBalanceInWarehouse($data['warehouse_id']);
        $newQuantity = (int) $data['quantity'];

        if ($oldQuantity === $newQuantity) {
            return back()->with('info', 'الرصيد لم يتغير.');
        }

        DB::transaction(function () use ($data, $oldQuantity, $newQuantity) {
            ScaffoldBalance::updateOrCreate(
                ['scaffold_id' => $data['scaffold_id'], 'warehouse_id' => $data['warehouse_id']],
                ['quantity' => $newQuantity]
            );

            $incoming = $newQuantity > $oldQuantity;
            ScaffoldMovement::create([
                'scaffold_id' => $data['scaffold_id'],
                'from_warehouse_id' => $incoming ? null : $data['warehouse_id'],
                'to_warehouse_id' => $incoming ? $data['warehouse_id'] : null,
                'movement_type' => $incoming ? 'in' : 'out',
                'quantity' => abs($newQuantity - $oldQuantity),
                'balance_before' => $oldQuantity,
                'balance_after' => $newQuantity,
                'reason' => $data['reason'] ?? 'تعديل يدوي',
                'receiver_name' => $data['receiver_name'] ?? null,
                'movement_date' => now(),
                'created_by' => Auth::id(),
            ]);
        });

        return back()->with('success', 'تم تحديث الرصيد.');
    }

    public function transfer(Request $request)
    {
        $warehouseIds = $this->warehouseIds();
        $data = $request->validate([
            'scaffold_id' => 'required|exists:scaffolds,id',
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'quantity' => 'required|integer|min:1',
            'reason' => 'nullable|string',
            'delivered_by' => 'nullable|string|max:255',
            'received_by' => 'nullable|string|max:255',
        ]);

        if (!$warehouseIds->contains((int) $data['from_warehouse_id']) || !$warehouseIds->contains((int) $data['to_warehouse_id'])) {
            return back()->with('error', 'أحد المخازن خارج صلاحياتك.');
        }

        try {
            DB::transaction(function () use ($data) {
                $from = ScaffoldBalance::where('scaffold_id', $data['scaffold_id'])
                    ->where('warehouse_id', $data['from_warehouse_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$from || $from->quantity < $data['quantity']) {
                    throw new \RuntimeException('الرصيد غير كافٍ في مخزن المصدر.');
                }

                $oldFrom = $from->quantity;
                $newFrom = $oldFrom - $data['quantity'];
                if ($newFrom === 0) {
                    $from->delete();
                } else {
                    $from->update(['quantity' => $newFrom]);
                }

                ScaffoldMovement::create([
                    'scaffold_id' => $data['scaffold_id'],
                    'from_warehouse_id' => $data['from_warehouse_id'],
                    'to_warehouse_id' => null,
                    'movement_type' => 'out',
                    'quantity' => $data['quantity'],
                    'balance_before' => $oldFrom,
                    'balance_after' => $newFrom,
                    'reason' => $data['reason'] ?? 'نقل إلى مخزن آخر',
                    'receiver_name' => $data['delivered_by'] ?? null,
                    'movement_date' => now(),
                    'created_by' => Auth::id(),
                ]);

                $to = ScaffoldBalance::firstOrCreate(
                    ['scaffold_id' => $data['scaffold_id'], 'warehouse_id' => $data['to_warehouse_id']],
                    ['quantity' => 0]
                );
                $oldTo = $to->quantity;
                $newTo = $oldTo + $data['quantity'];
                $to->update(['quantity' => $newTo]);

                ScaffoldMovement::create([
                    'scaffold_id' => $data['scaffold_id'],
                    'from_warehouse_id' => null,
                    'to_warehouse_id' => $data['to_warehouse_id'],
                    'movement_type' => 'in',
                    'quantity' => $data['quantity'],
                    'balance_before' => $oldTo,
                    'balance_after' => $newTo,
                    'reason' => $data['reason'] ?? 'وارد من مخزن آخر',
                    'receiver_name' => $data['received_by'] ?? null,
                    'movement_date' => now(),
                    'created_by' => Auth::id(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'تم نقل الكمية بين المخازن.');
    }

    public function report()
    {
        $warehouseIds = $this->warehouseIds();
        $scaffolds = Scaffold::with(['balances' => fn ($q) => $q->whereIn('warehouse_id', $warehouseIds)->where('quantity', '>', 0)])
            ->with('balances.warehouse')
            ->get();

        $reportData = [];
        foreach ($scaffolds as $scaffold) {
            foreach ($scaffold->balances as $balance) {
                if ($balance->quantity <= 0 || !$balance->warehouse) {
                    continue;
                }
                $wid = $balance->warehouse_id;
                if (!isset($reportData[$wid])) {
                    $reportData[$wid] = ['warehouse' => $balance->warehouse, 'total' => 0, 'items' => []];
                }
                $reportData[$wid]['total'] += $balance->quantity;
                $reportData[$wid]['items'][] = ['scaffold' => $scaffold, 'quantity' => $balance->quantity];
            }
        }

        return view('scaffolds.report', compact('reportData'));
    }

    public function movements(Request $request, $id)
    {
        $scaffold = Scaffold::findOrFail($id);
        $warehouseIds = $this->warehouseIds();

        $query = $scaffold->movements()
            ->with(['fromWarehouse', 'toWarehouse', 'createdBy'])
            ->where(function ($q) use ($warehouseIds) {
                $q->whereIn('from_warehouse_id', $warehouseIds)
                    ->orWhereIn('to_warehouse_id', $warehouseIds);
            });

        if ($request->filled('from_date')) {
            $query->whereDate('movement_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('movement_date', '<=', $request->to_date);
        }
        if ($request->filled('warehouse_id')) {
            $wid = (int) $request->warehouse_id;
            $query->where(function ($q) use ($wid) {
                $q->where('from_warehouse_id', $wid)->orWhere('to_warehouse_id', $wid);
            });
        }

        $movements = $query->orderByDesc('movement_date')->orderByDesc('id')->get();
        $warehouses = $this->warehouses();

        return view('scaffolds.movements', compact('scaffold', 'movements', 'warehouses'));
    }

    public function getBalance($scaffoldId, $warehouseId)
    {
        if (!$this->warehouseIds()->contains((int) $warehouseId)) {
            abort(403);
        }

        $scaffold = Scaffold::findOrFail($scaffoldId);

        return response()->json([
            'success' => true,
            'balance' => $scaffold->getBalanceInWarehouse($warehouseId),
        ]);
    }

    public function assembliesIndex()
    {
        $assemblies = Scaffold::whereHas('components')->with('components.component')->orderBy('name')->get();
        $allScaffolds = Scaffold::orderBy('name')->get();

        return view('scaffolds.assemblies.index', compact('assemblies', 'allScaffolds'));
    }

    public function assembliesStore(Request $request)
    {
        $request->validate([
            'assembly_name' => 'required|string|max:255',
            'assembly_category' => 'required|in:scaffold,other',
            'assembly_description' => 'nullable|string',
            'components' => 'required|array|min:1',
            'components.*.id' => 'required|exists:scaffolds,id',
            'components.*.quantity' => 'required|integer|min:1',
        ]);

        $assembly = DB::transaction(function () use ($request) {
            $assembly = Scaffold::create([
                'category' => $request->assembly_category,
                'name' => $request->assembly_name,
                'description' => $request->assembly_description,
            ]);
            foreach ($request->components as $component) {
                if ((int) $component['id'] === (int) $assembly->id) {
                    continue;
                }
                AssemblyBom::create([
                    'parent_scaffold_id' => $assembly->id,
                    'component_scaffold_id' => $component['id'],
                    'quantity' => $component['quantity'],
                ]);
            }

            return $assembly->load('components.component');
        });

        return response()->json(['success' => true, 'message' => 'تم إنشاء التركيبة.', 'assembly' => $assembly]);
    }

    public function assembliesUpdate(Request $request, $id)
    {
        $assembly = Scaffold::findOrFail($id);
        $request->validate([
            'assembly_name' => 'required|string|max:255',
            'assembly_category' => 'required|in:scaffold,other',
            'assembly_description' => 'nullable|string',
            'components' => 'required|array|min:1',
            'components.*.id' => 'required|exists:scaffolds,id',
            'components.*.quantity' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($request, $assembly) {
            $assembly->update([
                'name' => $request->assembly_name,
                'category' => $request->assembly_category,
                'description' => $request->assembly_description,
            ]);
            AssemblyBom::where('parent_scaffold_id', $assembly->id)->delete();
            foreach ($request->components as $component) {
                if ((int) $component['id'] === (int) $assembly->id) {
                    continue;
                }
                AssemblyBom::create([
                    'parent_scaffold_id' => $assembly->id,
                    'component_scaffold_id' => $component['id'],
                    'quantity' => $component['quantity'],
                ]);
            }
        });

        return response()->json(['success' => true, 'message' => 'تم تحديث التركيبة.', 'assembly' => $assembly->fresh('components.component')]);
    }

    public function assembliesDestroy($id)
    {
        $assembly = Scaffold::findOrFail($id);
        DB::transaction(function () use ($assembly) {
            AssemblyBom::where('parent_scaffold_id', $assembly->id)->delete();
            $assembly->delete();
        });

        return response()->json(['success' => true, 'message' => 'تم حذف التركيبة.']);
    }

    public function getAssemblyJson($id)
    {
        $assembly = Scaffold::findOrFail($id);
        $components = AssemblyBom::where('parent_scaffold_id', $id)->with('component')->get()
            ->map(fn ($bom) => [
                'id' => $bom->id,
                'component_id' => $bom->component_scaffold_id,
                'component_name' => $bom->component->name ?? 'غير معروف',
                'quantity' => $bom->quantity,
            ]);

        return response()->json([
            'success' => true,
            'assembly' => [
                'id' => $assembly->id,
                'name' => $assembly->name,
                'category' => $assembly->category,
                'description' => $assembly->description,
                'components' => $components,
            ],
        ]);
    }

    public function reportWithAssemblies()
    {
        $warehouseIds = $this->warehouseIds();
        $warehouses = $this->warehouses();
        $assemblies = Scaffold::whereHas('components')->with('components.component')->get();
        $reportData = [];
        $assembliesReport = [];

        foreach ($warehouses as $warehouse) {
            $balances = ScaffoldBalance::where('warehouse_id', $warehouse->id)
                ->where('quantity', '>', 0)
                ->with('scaffold')
                ->get();
            if ($balances->isEmpty()) {
                continue;
            }

            $items = [];
            foreach ($balances as $balance) {
                $items[(int) $balance->scaffold_id] = [
                    'scaffold' => $balance->scaffold,
                    'quantity' => (int) $balance->quantity,
                    'remaining' => (int) $balance->quantity,
                ];
            }

            $projectAssemblies = [];
            foreach ($assemblies as $assembly) {
                $maxPossible = PHP_INT_MAX;
                $componentDetails = [];
                foreach ($assembly->components as $component) {
                    $compId = (int) $component->component_scaffold_id;
                    $required = (int) $component->quantity;
                    $available = $items[$compId]['quantity'] ?? 0;
                    $possible = $required > 0 ? intdiv($available, $required) : 0;
                    $maxPossible = min($maxPossible, $possible);
                    $componentDetails[] = [
                        'name' => $component->component->name ?? 'غير معروف',
                        'required' => $required,
                        'available' => $available,
                    ];
                }
                if ($maxPossible === PHP_INT_MAX) {
                    $maxPossible = 0;
                }
                $projectAssemblies[$assembly->id] = [
                    'assembly' => $assembly,
                    'possible_count' => $maxPossible,
                    'components' => $componentDetails,
                ];
                if ($maxPossible > 0) {
                    foreach ($assembly->components as $component) {
                        $compId = (int) $component->component_scaffold_id;
                        if (isset($items[$compId])) {
                            $items[$compId]['remaining'] -= $maxPossible * (int) $component->quantity;
                        }
                    }
                }
            }

            $reportData[$warehouse->id] = [
                'warehouse' => $warehouse,
                'total' => collect($items)->sum('remaining'),
                'items' => $items,
            ];
            $assembliesReport[$warehouse->id] = $projectAssemblies;
        }

        return view('scaffolds.report-assemblies', compact('reportData', 'assembliesReport'));
    }
}
