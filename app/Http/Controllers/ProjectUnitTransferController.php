<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProjectUnit;
use App\Models\ProjectUnitTransfer;
use App\Models\ProjectUnitTransferItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\StockCalculationService;
use Carbon\Carbon;

class ProjectUnitTransferController extends Controller
{
    protected $stockService;
    
    public function __construct(StockCalculationService $stockService)
    {
        $this->stockService = $stockService;
    }
    
    public function index(Request $request)
    {
        $userWarehouses = auth()->user()->warehouses->pluck('id');

        // ✅ جلب الشهر من الـ Request أو استخدام الشهر الحالي
        $selectedMonth = $request->get('month', Carbon::now()->format('Y-m'));
        
        // ✅ تحويل الشهر إلى بداية ونهاية الشهر
        $startDate = Carbon::parse($selectedMonth)->startOfMonth()->format('Y-m-d H:i:s');
        $endDate = Carbon::parse($selectedMonth)->endOfMonth()->format('Y-m-d H:i:s');

        $transfers = ProjectUnitTransfer::with([
            'product',
            'fromUnit',
            'toUnits.toUnit',
            'creator'
        ])
            ->whereHas('fromUnit', function ($q) use ($userWarehouses) {
                $q->whereIn('warehouse_id', $userWarehouses);
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->latest()
            ->get();

        // ✅ جلب قائمة الأشهر المتاحة للفلتر
        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : 'DATE_FORMAT(created_at, "%Y-%m")';
        $availableMonths = ProjectUnitTransfer::select(DB::raw($monthExpression . ' as month'))
            ->whereHas('fromUnit', function ($q) use ($userWarehouses) {
                $q->whereIn('warehouse_id', $userWarehouses);
            })
            ->distinct()
            ->orderBy('month', 'desc')
            ->pluck('month')
            ->toArray();

        // ✅ إذا لم توجد أشهر سابقة، أضف الشهر الحالي
        if (empty($availableMonths)) {
            $availableMonths = [Carbon::now()->format('Y-m')];
        }

        // ✅ تحويل الأشهر إلى array مع تنسيق للعرض
        $monthsList = [];
        foreach ($availableMonths as $month) {
            $date = Carbon::parse($month);
            $monthsList[$month] = $date->format('F Y') . ' (' . $date->format('m/Y') . ')';
        }

        return view('project_unit_transfers.index', compact('transfers', 'selectedMonth', 'monthsList'));
    }


    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;
        $products = Product::where('status', 1)->orderBy('name')->get();

        return view('project_unit_transfers.create', compact('products', 'userWarehouses'));
    }
   
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'from_project_unit_id' => 'required|exists:project_units,id',
            'to_units' => 'required|array|min:1',
            'to_units.*.unit_id' => 'required|exists:project_units,id',
            'to_units.*.quantity' => 'required|numeric|min:0.001',
            'notes' => 'nullable|string',
        ]);

        $productId = $request->product_id;
        $fromUnitId = $request->from_project_unit_id;
        $toUnits = $request->to_units;
        
        // حساب الكمية الإجمالية
        $totalQuantity = 0;
        foreach ($toUnits as $unit) {
            $totalQuantity += $unit['quantity'];
        }

        // التحقق من أن الوحدات الهدف مختلفة عن المصدر
        foreach ($toUnits as $unit) {
            if ($unit['unit_id'] == $fromUnitId) {
                return back()->withErrors(['error' => 'لا يمكن التحويل من وإلى نفس الوحدة']);
            }
        }

        // التحقق من عدم تكرار الوحدات الهدف
        $unitIds = array_column($toUnits, 'unit_id');
        if (count($unitIds) !== count(array_unique($unitIds))) {
            return back()->withErrors(['error' => 'يوجد وحدات مكررة في الوحدات الهدف']);
        }

        // ✅ التعديل هنا: استخدام السيرفيس للتحقق من الرصيد
        $currentAvailable = $this->stockService->calculateAvailableForUnit($productId, $fromUnitId, true);

        if ($totalQuantity > $currentAvailable + 0.001) {
            return back()->withErrors([
                'error' => "الكمية الإجمالية المطلوبة (".number_format($totalQuantity, 3).") تتجاوز المتاح (".number_format($currentAvailable, 3).")"
            ]);
        }

        DB::transaction(function () use ($request, $productId, $fromUnitId, $toUnits, $totalQuantity) {
            // إنشاء سجل التحويل الرئيسي
            $transfer = ProjectUnitTransfer::create([
                'product_id' => $productId,
                'from_project_unit_id' => $fromUnitId,
                'quantity' => $totalQuantity,
                'notes' => $request->notes,
                'created_by' => Auth::id(),
            ]);

            // إنشاء سجلات الوحدات الهدف
            foreach ($toUnits as $unit) {
                ProjectUnitTransferItem::create([
                    'transfer_id' => $transfer->id,
                    'to_project_unit_id' => $unit['unit_id'],
                    'quantity' => $unit['quantity'],
                ]);
            }
        });

        return redirect()->route('project-unit-transfers.index')
            ->with('success', 'تم نقل الكمية بنجاح إلى '.count($toUnits).' وحدات');
    }
    
    public function show($id)
    {
        $transfer = ProjectUnitTransfer::with([
            'product',
            'fromUnit',
            'toUnits.toUnit',
            'creator'
        ])->findOrFail($id);
        
        return view('project_unit_transfers.show', compact('transfer'));
    }

    public function getAvailableQuantity(Request $request)
    {
        $request->validate([
            'product_id'      => 'required|exists:products,id',
            'project_unit_id' => 'required|exists:project_units,id',
        ]);

        $productId = $request->product_id;
        $unitId    = $request->project_unit_id;

        // ✅ التعديل هنا: استخدام السيرفيس بدلاً من الكود القديم
        $available = $this->stockService->calculateAvailableForUnit($productId, $unitId, true);

        return response()->json([
            'success'   => true,
            'available' => (float) $available,
            'formatted' => number_format($available, 3),
            'unit'      => Product::find($productId)->unit ?? 'وحدة',
        ]);
    }
}