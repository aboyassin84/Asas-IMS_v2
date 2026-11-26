<?php

namespace App\Http\Controllers;

use App\Models\TransferRequest;
use App\Models\TransferRequestProduct;
use App\Models\Warehouse;
use App\Models\Product;
use App\Models\WarehouseProductStock;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

use App\Helpers\DecimalHelper;

class TransferRequestController extends Controller
{
    // عرض جميع الطلبات (اللي أرسلها أو وصلته)
    public function index()
    {
        $userWarehouseIds = auth()->user()->warehouses->pluck('id');

        $requests = TransferRequest::with(['fromWarehouse', 'toWarehouse', 'createdBy'])
            ->where(function ($q) use ($userWarehouseIds) {
                $q->whereIn('from_warehouse_id', $userWarehouseIds)
                    ->orWhereIn('to_warehouse_id', $userWarehouseIds);
            })
            ->latest()
            ->get();

        return view('transfer_requests.index', compact('requests'));
    }

    // عرض نموذج إنشاء طلب
    public function create()
    {
        $userWarehouses = auth()->user()->warehouses;
        $allWarehouses = Warehouse::all();

        if ($userWarehouses->isEmpty()) {
            return back()->withErrors('لم يتم تعيين أي مخازن لك.');
        }

        return view('transfer_requests.create', compact('userWarehouses', 'allWarehouses'));
    }

    // تخزين الطلب
    public function store(Request $request)
    {
        $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:0.001|decimal:0,3',
        ]);

        // التحقق: هل "مخزن الاستلام" (to) هو من مخازنك؟
        if (!auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id)) {
            return back()->withErrors('يجب أن يكون مخزن الاستلام من مخازنك.');
        }

        $requestNumber = 'TR-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

        $requestModel = TransferRequest::create([
            'request_number' => $requestNumber,
            'from_warehouse_id' => $request->from_warehouse_id,
            'to_warehouse_id' => $request->to_warehouse_id,
            'request_date' => now()->format('Y-m-d'),
            'created_by' => auth()->id(),
            'status' => 'pending',
        ]);

        foreach ($request->products as $item) {
            TransferRequestProduct::create([
                'request_id' => $requestModel->id,
                'product_id' => $item['product_id'],
                'quantity' => DecimalHelper::toFloat($item['quantity']),
            ]);
        }

        return redirect()->route('transfer-requests.index')->with('success', 'تم إرسال طلب التحويل بنجاح!');
    }

    // جلب رصيد الصنف في المخزن **المستلم** (المهم!)
    public function getStock(Request $request)
    {
        $productId = $request->product_id;
        $warehouseId = $request->warehouse_id; // ← التصحيح: يجب أن يكون from_warehouse_id

        $stock = WarehouseProductStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->first();

        return response()->json(['balance' => $stock ? $stock->stock : 0]);
    }

    // جلب المنتجات المتاحة في المخزن المصدر (لعرضها في القائمة)
    public function getProducts(Request $request)
    {
        $fromWarehouseId = $request->warehouse_id;

        $products = WarehouseProductStock::with('product')
            ->where('warehouse_id', $fromWarehouseId)
            ->where('stock', '>', 0.000)
            ->get()
            ->map(fn($s) => ['id' => $s->product->id, 'name' => $s->product->name, 'name' => $s->product->name]);

        return response()->json($products);
    }

    // الموافقة على الطلب
    public function approve($id)
    {
        $request = TransferRequest::findOrFail($id);

        if (!auth()->user()->warehouses->pluck('id')->contains($request->from_warehouse_id)) {
            return back()->withErrors('ليس لديك صلاحية الموافقة.');
        }

        $request->update(['status' => 'approved']);
        return back()->with('success', 'تمت الموافقة على الطلب!');
    }

    // عرض تفاصيل الطلب
    public function show($id)
    {
        $request = TransferRequest::with('products.product')->findOrFail($id);

        $userWarehouses = auth()->user()->warehouses;

        if (
            !$userWarehouses->contains('id', $request->from_warehouse_id) &&
            !$userWarehouses->contains('id', $request->to_warehouse_id)
        ) {
            abort(403, 'ليس لديك صلاحية الوصول إلى هذا الطلب.');
        }

        return view('transfer_requests.show', compact('request'));
    }
    // عرض نموذج التعديل
    public function edit($id)
    {
        $request = TransferRequest::with('products.product')->findOrFail($id); //

        // التحقق: هل المستخدم مسؤول عن مخزن الاستلام (to_warehouse_id)؟
        if (!auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id)) {
            return redirect()->route('transfer-requests.index')
                ->with('error', 'ليس لديك صلاحية تعديل هذا الطلب.');
        }

        if ($request->status !== 'pending') {
            return redirect()->route('transfer-requests.index')
                ->with('error', 'لا يمكن تعديل الطلب بعد الموافقة عليه.');
        }

        $userWarehouses = auth()->user()->warehouses;
        $allWarehouses = Warehouse::all();

        return view('transfer_requests.edit', compact('request', 'userWarehouses', 'allWarehouses'));
    }

    // تحديث الطلب
    public function update(Request $request, $id)
    {
        $request->validate([
            'from_warehouse_id' => 'required|exists:warehouses,id',
            'to_warehouse_id' => 'required|exists:warehouses,id|different:from_warehouse_id',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|numeric|min:0.001|decimal:0,3',
        ]);

        $transferRequest = TransferRequest::findOrFail($id);

        // التحقق: هل المستخدم مسؤول عن مخزن الاستلام (to_warehouse_id)؟
        if (!auth()->user()->warehouses->pluck('id')->contains($transferRequest->to_warehouse_id)) {
            return back()->withErrors('ليس لديك صلاحية تعديل هذا الطلب.');
        }

        // تحقق إضافي: هل المخزن الجديد (to) لا يزال من مخازنك؟
        if (!auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id)) {
            return back()->withErrors('يجب أن يكون مخزن الاستلام من مخازنك.');
        }

        if ($transferRequest->status !== 'pending') {
            return back()->withErrors('لا يمكن تعديل الطلب بعد الموافقة عليه.');
        }

        // التحديث
        $transferRequest->update([
            'from_warehouse_id' => $request->from_warehouse_id,
            'to_warehouse_id' => $request->to_warehouse_id,
        ]);

        $transferRequest->products()->delete();

        foreach ($request->products as $item) {
            TransferRequestProduct::create([
                'request_id' => $transferRequest->id,
                'product_id' => $item['product_id'],
                'quantity' => DecimalHelper::toFloat($item['quantity']),
            ]);
        }

        return redirect()->route('transfer-requests.show', $transferRequest->id)
            ->with('success', 'تم تحديث طلب التحويل بنجاح!');
    }

    // في TransferRequestController.php

    public function destroy($id)
    {
        $request = TransferRequest::findOrFail($id);

        // التحقق: هل المستخدم مسؤول عن مخزن الاستلام (من أنشأ الطلب)؟
        if (!auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id)) {
            return back()->withErrors('ليس لديك صلاحية حذف هذا الطلب.');
        }

        // التحقق: هل الطلب لم يُعتمد بعد؟
        if ($request->status !== 'pending') {
            return back()->withErrors('لا يمكن حذف طلب تم الموافقة عليه.');
        }

        $request->products()->delete(); // حذف المنتجات المرتبطة
        $request->delete();

        return redirect()->route('transfer-requests.index')->with('success', 'تم حذف طلب التحويل بنجاح!');
    }
}