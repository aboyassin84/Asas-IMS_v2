@extends('layouts.app')
@section('title', 'استلام أمر توريد - ' . $order->order_number)

@section('content')
@php
    use Illuminate\Support\Facades\Log;
    
    // سجل البيانات للتحقق
    Log::info('Data for create receipt view:', [
        'order_id' => $order->id,
        'remaining_items_count' => count($remainingItems),
        'first_item' => $remainingItems[0] ?? null
    ]);
    
    // أو أضف هذا في الصفحة لعرض البيانات
    echo '<!-- DEBUG: Remaining items data -->';
    foreach($remainingItems as $index => $item) {
        echo "<!-- Item {$index}: " . json_encode([
            'product' => $item['product']->name,
            'ordered_quantity' => $item['ordered_quantity'],
            'previously_received' => $item['previously_received'],
            'remaining' => $item['remaining'],
            'has_allocations' => $item['has_allocations'],
            'allocations_count' => count($item['original_allocations'] ?? []),
            'allocations_data' => $item['original_allocations'] ?? []
        ]) . " -->";
    }
@endphp
<div class="container-fluid">
    <div class="card shadow-lg">
        <!-- الهيدر -->
        <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1"><i class="fas fa-truck-loading me-2"></i> استلام أمر توريد: {{ $order->order_number }}</h4>
                <h5 class="mb-1"><i class="fas fa-user-tie me-2"></i> المورد: {{ $order->supplier->name }}</h5>
                <h6 class="mb-0"><i class="fas fa-store me-2"></i> المخزن: {{ $order->warehouse->name }}</h6>
            </div>
            <a href="{{ route('goods-receipts.index') }}" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-right"></i> العودة
            </a>
        </div>

        <form action="{{ route('goods-receipts.store', $order->id) }}" method="POST" id="receiptForm">
            @csrf

            <div class="card-body">
                <!-- معلومات المخزن والتاريخ -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">🏬 المخزن الأصلي:</label>
                        <div class="form-control bg-light">
                            <i class="fas fa-warehouse me-2"></i> {{ $order->warehouse->name }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">🏬 المخزن المستلم فيه <span class="text-danger">*</span></label>
                        <select name="warehouse_id" id="warehouse_id" class="form-control" required>
                            @foreach($availableWarehouses as $warehouse)
                                <option value="{{ $warehouse->id }}"
                                    {{ old('warehouse_id', $order->warehouse_id) == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">📅 تاريخ الاستلام:</label>
                        <div class="form-control bg-light">{{ $today }}</div>
                        <input type="hidden" name="receipt_date" value="{{ $today }}">
                    </div>
                </div>

                <!-- بيانات إضافية أساسية -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">📋 رقم محضر الفحص والاستلام <span class="text-danger">*</span></label>
                        <input type="text" name="inventory_protocol_number" class="form-control" required value="{{ old('inventory_protocol_number') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">🧾 رقم فاتورة المورد</label>
                        <input type="text" name="receiving_protocol_number" class="form-control" value="{{ old('receiving_protocol_number') }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold">🏗️ اسم المشروع</label>
                        <input type="text" name="project_name" class="form-control" value="{{ old('project_name') }}">
                    </div>
                </div>

                <!-- تفاصيل السائق والمركبة (اختياري) -->
                <div class="mb-4">
                    <button class="btn btn-outline-secondary btn-sm mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#extraDetails">
                        ➕ تفاصيل السائق والمركبة
                    </button>
                    <div class="collapse" id="extraDetails">
                        <div class="card card-body border">
                            <div class="row">
                                <div class="col-md-4 mb-2">
                                    <label class="form-label fw-bold">🚚 رقم المركبة:</label>
                                    <input type="text" name="vehicle_number" class="form-control" value="{{ old('vehicle_number') }}">
                                </div>
                                <div class="col-md-4 mb-2">
                                    <label class="form-label fw-bold">👨‍💼 اسم السائق:</label>
                                    <input type="text" name="driver_name" class="form-control" value="{{ old('driver_name') }}">
                                </div>
                                <div class="col-md-4 mb-2">
                                    <label class="form-label fw-bold">👤 منفذ التسليم:</label>
                                    <select name="delivered_by" class="form-control">
                                        <option value="{{ auth()->id() }}" {{ old('delivered_by') == auth()->id() ? 'selected' : '' }}>
                                            {{ auth()->user()->name }}
                                        </option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}" {{ old('delivered_by') == $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 mt-2">
                                    <label class="form-label fw-bold">📝 ملاحظات التسليم:</label>
                                    <textarea name="delivery_notes" class="form-control" rows="2">{{ old('delivery_notes') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- جدول الأصناف -->
                <div class="card border-primary mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-boxes me-2"></i> الأصناف المطلوب استلامها</h5>
                        <small class="opacity-75">النظام الذكي للتوزيع – الإصدار المحدث 2025</small>
                    </div>

                    <div class="card-body">
                        @if (!empty($remainingItems))
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover align-middle text-center">
                                    <thead class="table-success">
                                        <tr>
                                            <th width="3%">✔</th>
                                            <th width="25%">الصنف</th>
                                            <th width="9%">المطلوب</th>
                                            <th width="9%">سابقًا</th>
                                            <th width="9%">المتبقي</th>
                                            <th width="13%">الكمية المستلمة الآن</th>
                                            <th width="8%">الصلاحية</th>
                                            <th width="14%">التوزيع على الوحدات</th>
                                            <th width="10%">ملاحظات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($remainingItems as $index => $item)
                                            @php
                                                $orderItem = $item['item'];
                                                $itemId = $orderItem->id;
                                                $scenario = $item['allocation_scenario'];
                                                $hasAlloc = $item['has_allocations'];
                                                $allocations = $item['original_allocations'] ?? [];
                                                $totalDeficit = $item['total_deficit'] ?? 0;
                                            @endphp

                                            <tr id="row_{{ $itemId }}"
                                                class="item-row {{ $scenario['needs_manual_input'] ? 'table-warning' : ($scenario['allow_auto'] ? 'table-success' : '') }}"
                                                data-item-id="{{ $itemId }}"
                                                data-total-deficit="{{ number_format($totalDeficit, 3, '.', '') }}"
                                                data-is-qty-changed="{{ $item['is_quantity_changed'] ? 'true' : 'false' }}"
                                                data-scenario-type="{{ $scenario['type'] }}">

                                                <!-- اختيار الصنف -->
                                                <td>
                                                    <input type="checkbox" class="include-checkbox form-check-input"
                                                           id="chk_{{ $itemId }}" checked
                                                           onchange="toggleItem(this, {{ $itemId }})">
                                                    <input type="hidden" name="items[{{ $index }}][is_cancelled]"
                                                           id="cancel_{{ $itemId }}" value="0">
                                                </td>

                                                <!-- اسم الصنف -->
                                                <td class="text-start">
                                                    <strong>{{ $item['product']->name }}</strong><br>
                                                    <small class="text-muted">
                                                        كود: {{ $item['product']->barcodes[0] ?? '---' }} |
                                                        وحدة: {{ $item['unit'] }}
                                                    </small>
                                                    @if($hasAlloc && !empty($allocations))
                                                        <div class="mt-1">
                                                            <button type="button" class="btn btn-sm btn-outline-info"
                                                                    onclick="openOriginalAllocationModal({{ $itemId }})">
                                                                <i class="fas fa-chart-pie me-1"></i> عرض التوزيع المفصل
                                                            </button>
                                                        </div>
                                                    @endif
                                                    <input type="hidden" name="items[{{ $index }}][item_id]" value="{{ $itemId }}">
                                                </td>

                                                <td><span class="badge bg-dark">{{ number_format($item['ordered_quantity'], 3) }}</span></td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        {{ number_format($item['previously_received'], 3) }}
                                                    </span>
                                                </td>
                                                <td><span id="remain_badge_{{ $itemId }}" class="badge bg-warning">{{ number_format($item['remaining'], 3) }}</span></td>

                                                <!-- الكمية المستلمة -->
                                                <td>
                                                    <input type="number" class="form-control text-center quantity-input"
                                                           id="qty_{{ $itemId }}"
                                                           name="items[{{ $index }}][quantity_received]"
                                                           value="{{ number_format($item['remaining'], 3, '.', '') }}"
                                                           step="0.001" min="0"
                                                           max="{{ number_format($item['remaining'], 3, '.', '') }}"
                                                           data-max="{{ number_format($item['remaining'], 3, '.', '') }}"
                                                           data-item-id="{{ $itemId }}"
                                                           data-total-deficit="{{ number_format($totalDeficit, 3, '.', '') }}"
                                                           data-is-qty-changed="{{ $item['is_quantity_changed'] ? 'true' : 'false' }}"
                                                           oninput="updateRemaining(this)"
                                                           onchange="updateRemaining(this)">
                                                </td>

                                                <!-- الصلاحية -->
                                                <td>
                                                    <input type="date" name="items[{{ $index }}][expiry_date]"
                                                           class="form-control" min="{{ date('Y-m-d') }}">
                                                </td>

                                                <!-- زر التوزيع -->
                                                <td>
                                                    @if($hasAlloc && !empty($allocations))
                                                        <button type="button" class="btn btn-sm allocation-btn w-100"
                                                                id="alloc_btn_{{ $itemId }}"
                                                                data-item-id="{{ $itemId }}"
                                                                data-scenario-type="{{ $scenario['type'] }}">
                                                            <!-- يتم تعبئته ديناميكيًا -->
                                                        </button>
                                                        <input type="hidden" name="allocation_data[{{ $itemId }}]"
                                                               id="alloc_data_{{ $itemId }}" value="">
                                                        <div id="alloc_note_{{ $itemId }}" class="small mt-1 text-center"></div>
                                                    @else
                                                        <span class="badge bg-secondary">لا توزيع</span>
                                                    @endif
                                                </td>

                                                <!-- ملاحظات -->
                                                <td>
                                                    <input type="text" name="items[{{ $index }}][notes]"
                                                           class="form-control" placeholder="ملاحظات...">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-dark">
                                        <tr>
                                            <td colspan="5" class="text-end fw-bold">إجمالي الكمية المستلمة الآن:</td>
                                            <td class="text-center">
                                                <span id="totalReceived" class="badge bg-success fs-5">0.000</span>
                                            </td>
                                            <td colspan="3"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- تنبيه عدم اختيار أصناف -->
                            <div id="noItemsAlert" class="alert alert-danger text-center py-3 mt-3" style="display:none;">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <strong>لا يمكن الحفظ!</strong> لم يتم اختيار أي صنف للاستلام.
                            </div>

                            <!-- شرح النظام الذكي -->
                            <div class="alert alert-info mt-3">
                                <h6 class="fw-bold"><i class="fas fa-brain me-2"></i> قواعد التوزيع الذكية (الإصدار الجديد):</h6>
                                <ul class="mb-0">
                                    <li><span class="badge bg-danger">إجباري يدوي (أحمر)</span> عند تغيير الكمية أو استلام جزئي</li>
                                    <li><span class="badge bg-success">تلقائي (أخضر)</span> فقط عند إكمال كامل المتبقي بالضبط</li>
                                    <li>لا يُسمح بتوزيع نسبي تلقائي في الحالات الجزئية</li>
                                    <li>يجب توزيع كل الكمية المستلمة بدقة قبل الحفظ</li>
                                </ul>
                            </div>
                        @else
                            <div class="alert alert-success text-center py-5">
                                <i class="fas fa-check-circle fa-3x mb-3"></i>
                                <h4>لا يوجد أصناف متبقية للاستلام</h4>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- ملاحظات عامة -->
                <div class="mb-4">
                    <label class="form-label fw-bold">ملاحظات عامة على الاستلام:</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="أي ملاحظات إضافية...">{{ old('notes') }}</textarea>
                </div>

                <!-- أزرار الإجراء -->
                <div class="text-center mt-5">
                    <button type="button" class="btn btn-success btn-lg px-5 me-3" id="submitBtn" onclick="validateForm()">
                        <i class="fas fa-save me-2"></i> حفظ إذن الاستلام
                    </button>
                    <a href="{{ route('goods-receipts.index') }}" class="btn btn-secondary btn-lg px-5">
                        <i class="fas fa-times me-2"></i> إلغاء
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ================================================== -->
<!--           Modals                                   -->
<!-- ================================================== -->

<!-- Modal عرض التوزيع الأصلي -->
<div class="modal fade" id="originalAllocationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-chart-pie me-2"></i> التوزيع الأصلي من طلب الشراء</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light mb-3">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <strong>الصنف:</strong> <span id="modalProductNameDetail"></span>
                        </div>
                        <div class="col-md-4">
                            <strong>المستلم سابقاً:</strong> <span id="modalTotalReceived" class="fw-bold text-success"></span>
                        </div>
                        <div class="col-md-4">
                            <strong>المتبقي للاستلام:</strong> <span id="modalTotalRemaining" class="fw-bold text-warning"></span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>الوحدة / المشروع</th>
                                <th class="text-center">المطلوبة</th>
                                <th class="text-center">المستلم سابقًا</th>
                                <th class="text-center">المتبقي للتوزيع</th>
                                <th class="text-center">الحد الأقصى لهذا الاستلام</th>
                            </tr>
                        </thead>
                        <tbody id="originalAllocationBody">
                            <!-- سيتم تعبئته ديناميكيًا بالـ JavaScript -->
                        </tbody>
                        <tfoot class="table-secondary fw-bold">
                            <tr id="originalAllocationFooter">
                                <!-- سيتم تعبئته ديناميكيًا -->
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal التوزيع اليدوي / العرض -->
<div class="modal fade" id="allocationModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalTitle"><i class="fas fa-project-diagram me-2"></i> توزيع الكمية</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border mb-3">
                    <div class="row text-center">
                        <div class="col-md-4"><strong>الصنف:</strong> <span id="modalProductName"></span></div>
                        <div class="col-md-4"><strong>الكمية المحددة:</strong> <span id="modalSelectedQty" class="fw-bold"></span></div>
                        <div class="col-md-4"><strong>المتبقي الكلي:</strong> <span id="modalRemainingQty" class="fw-bold text-primary"></span></div>
                    </div>
                </div>

                <div class="alert alert-info text-center mb-3">
                    <div class="row">
                        <div class="col-4">موزع: <span id="modalAllocatedQty" class="fw-bold text-success">0.000</span></div>
                        <div class="col-4">متبقي للتوزيع: <span id="modalUnallocatedQty" class="fw-bold text-danger">0.000</span></div>
                        <div class="col-4">الحالة: <span id="modalStatus" class="fw-bold"></span></div>
                    </div>
                </div>

                <div id="modalError" class="alert alert-danger d-none text-center">
                    <i class="fas fa-exclamation-triangle me-2"></i> <span id="modalErrorText"></span>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered" id="allocationTable">
                        <thead class="table-light">
                            <tr>
                                <th>الوحدة / المشروع</th>
                                <th class="text-center">المطلوبة</th>
                                <th class="text-center">سابقًا</th>
                                <th class="text-center">المتبقي</th>
                                <th class="text-center">الكمية لهذا الاستلام</th>
                                <th>ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody id="allocationTableBody"></tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <label class="form-label fw-bold">ملاحظات على التوزيع:</label>
                    <textarea id="modalAllocationNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" id="saveAllocationBtn" onclick="saveAllocation()">
                    <i class="fas fa-save me-1"></i> حفظ التوزيع
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>


// ────────────────────────────────────────────────
// تهيئة الصفحة مع تحسينات الـ Debug
// ────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    // تحميل البيانات من Blade
    @foreach($remainingItems as $item)
    @php
        $itemId = $item['item']->id;
        $allocs = [];
        foreach ($item['original_allocations'] ?? [] as $a) {
            $allocs[] = [
                'id' => $a['allocation']->id ?? null,
                'project_unit_name' => $a['project_unit']->unit_name ?? 'غير معروف',
                'original_quantity' => floatval($a['original_quantity'] ?? 0),
                'received' => floatval($a['received'] ?? 0),
                'remaining' => floatval($a['remaining'] ?? 0),
                'max_this_receipt' => floatval($a['max_this_receipt'] ?? 0),
                'notes' => $a['notes'] ?? ''
            ];
        }
    @endphp
    allocationsData[{{ $itemId }}] = @json($allocs);
    allocationScenarios[{{ $itemId }}] = @json($item['allocation_scenario']);
@endforeach

    // ✅ تحقق من بيانات التوزيع في Console
    console.log('=== DEBUG: بيانات التوزيع المحملة ===');
    Object.keys(allocationsData).forEach(itemId => {
        const allocs = allocationsData[itemId];
        console.log(`الصنف ${itemId}:`);
        allocs.forEach((alloc, idx) => {
            console.log(`  ${idx + 1}. ${alloc.project_unit_name}:`);
            console.log(`     المطلوب: ${alloc.original_quantity}`);
            console.log(`     المستلم سابقاً: ${alloc.received}`);
            console.log(`     المتبقي: ${alloc.remaining}`);
            console.log(`     الحد الأقصى لهذا الاستلام: ${alloc.max_this_receipt}`);
        });
        const totalRemaining = allocs.reduce((sum, a) => sum + (a.remaining || 0), 0);
        const totalMaxThis = allocs.reduce((sum, a) => sum + (a.max_this_receipt || 0), 0);
        console.log(`  الإجمالي - المتبقي: ${totalRemaining.toFixed(3)}, الحد الأقصى: ${totalMaxThis.toFixed(3)}`);
    });
    console.log('=== نهاية بيانات التوزيع ===');

    // تهيئة الأزرار + الحسابات
    initializeAllocationButtons();
    recalcTotals();
    checkSubmitButton();
});
// ────────────────────────────────────────────────
// متغيرات عامة
// ────────────────────────────────────────────────
let currentModalItemId = null;
let allocationsData = {};
let allocationScenarios = {};

// ────────────────────────────────────────────────
// تهيئة الصفحة
// ────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    // تحميل البيانات من Blade
    @foreach($remainingItems as $item)
    @php
        $itemId = $item['item']->id;
        $allocs = [];
        foreach ($item['original_allocations'] ?? [] as $a) {
            $allocs[] = [
                'id' => $a['allocation']->id ?? null,
                'project_unit_name' => $a['project_unit']->unit_name ?? 'غير معروف',
                'original_quantity' => floatval($a['original_quantity'] ?? 0),
                'received' => floatval($a['received'] ?? 0),
                'remaining' => floatval($a['remaining'] ?? 0),
                'max_this_receipt' => floatval($a['max_this_receipt'] ?? 0),
                'notes' => $a['notes'] ?? ''
            ];
        }
    @endphp
    allocationsData[{{ $itemId }}] = @json($allocs);
    allocationScenarios[{{ $itemId }}] = @json($item['allocation_scenario']);
@endforeach

    // تهيئة الأزرار + الحسابات
    initializeAllocationButtons();
    recalcTotals();
    checkSubmitButton();

    // ✅ إضافة بيانات الاستلامات السابقة للمساعدة في التحقق
    console.log('✅ بيانات التوزيع المحملة:', {
        allocationsData: allocationsData,
        allocationScenarios: allocationScenarios
    });

    // عرض بيانات التوزيع في console للتحقق
    Object.keys(allocationsData).forEach(itemId => {
        const allocs = allocationsData[itemId];
        console.log(`✅ الصنف ${itemId}:`, {
            عدد_التوزيعات: allocs.length,
            تفاصيل: allocs.map(a => ({
                الوحدة: a.project_unit_name,
                المطلوب: a.original_quantity,
                المستلم_سابقاً: a.received,
                المتبقي: a.remaining,
                الحد_الأقصى_لهذا_الاستلام: a.max_this_receipt
            }))
        });
    });
});

// ────────────────────────────────────────────────
// تهيئة أزرار التوزيع
// ────────────────────────────────────────────────
function initializeAllocationButtons() {
    document.querySelectorAll('.allocation-btn').forEach(btn => {
        const itemId = btn.dataset.itemId;
        const scenario = allocationScenarios[itemId];
        if (scenario?.type) {
            updateAllocationButton(itemId, scenario.type);
        }
    });
}

// ────────────────────────────────────────────────
// تحديث زر التوزيع حسب السيناريو
// ────────────────────────────────────────────────
function updateAllocationButton(itemId, scenarioType) {
    const btn = document.getElementById(`alloc_btn_${itemId}`);
    if (!btn) return;

    const note = document.getElementById(`alloc_note_${itemId}`);
    const allocations = allocationsData[itemId] || [];

    // حساب آمن للمجموع
    const totalDeficit = allocations.reduce((sum, alloc) => {
        return sum + (Number(alloc.remaining) || 0);
    }, 0);

    let btnClass = 'btn-warning';
    let icon = 'edit';
    let text = 'يدوي';

    switch (scenarioType) {
        case 'forced_manual':
        case 'forced_partial':
            btnClass = 'btn-danger';
            icon = 'exclamation-triangle-fill';
            text = 'إجباري يدوي';
            if (note) note.innerHTML = '<span class="text-danger small">يجب التوزيع يدويًا</span>';
            break;

        case 'auto_complete':
            btnClass = 'btn-success';
            icon = 'check-circle-fill';
            text = 'تلقائي';
            applyAutoAllocation(itemId, totalDeficit);
            if (note) note.innerHTML = '<span class="text-success small">تم التوزيع تلقائيًا</span>';
            break;

        default:
            text = 'يدوي';
    }

    btn.className = `btn btn-sm ${btnClass} w-100 allocation-btn`;
    btn.innerHTML = `
        <i class="fas fa-${icon} me-1"></i> ${text}
        <span class="badge bg-white text-dark">${totalDeficit.toFixed(3)}</span>
    `;

    btn.onclick = () => openAllocationModal(itemId, scenarioType.includes('forced') ? 'edit' : 'view');
}

// ────────────────────────────────────────────────
// فتح مودال عرض التوزيع الأصلي (مع بيانات المستلم)
// ────────────────────────────────────────────────
function openOriginalAllocationModal(itemId) {
    const allocs = allocationsData[itemId] || [];
    const tbody = document.getElementById('originalAllocationBody');
    const footer = document.getElementById('originalAllocationFooter');
    
    if (allocs.length === 0) {
        alert('لا يوجد بيانات توزيع لهذا الصنف');
        return;
    }
    
    tbody.innerHTML = '';
    
    let html = '';
    let totalOriginal = 0;
    let totalReceived = 0;
    let totalRemaining = 0;
    let totalMaxThis = 0;
    
    allocs.forEach(alloc => {
        const original = parseFloat(alloc.original_quantity) || 0;
        const received = parseFloat(alloc.received) || 0;
        const remaining = parseFloat(alloc.remaining) || 0;
        const maxThis = parseFloat(alloc.max_this_receipt) || 0;
        
        totalOriginal += original;
        totalReceived += received;
        totalRemaining += remaining;
        totalMaxThis += maxThis;
        
        html += `
            <tr>
                <td><strong>${alloc.project_unit_name}</strong></td>
                <td class="text-center">${original.toFixed(3)}</td>
                <td class="text-center ${received > 0 ? 'text-success fw-bold' : ''}">
                    ${received.toFixed(3)}
                </td>
                <td class="text-center ${remaining > 0 ? 'text-warning fw-bold' : ''}">
                    ${remaining.toFixed(3)}
                </td>
                <td class="text-center">
                    <span class="badge ${maxThis > 0 ? 'bg-primary' : 'bg-secondary'}">
                        ${maxThis.toFixed(3)}
                    </span>
                </td>
            </tr>
        `;
    });
    
    // صف المجموع
    footer.innerHTML = `
        <td><strong>الإجمالي</strong></td>
        <td class="text-center fw-bold">${totalOriginal.toFixed(3)}</td>
        <td class="text-center fw-bold text-success">${totalReceived.toFixed(3)}</td>
        <td class="text-center fw-bold text-warning">${totalRemaining.toFixed(3)}</td>
        <td class="text-center fw-bold text-primary">${totalMaxThis.toFixed(3)}</td>
    `;
    
    tbody.innerHTML = html;
    
    // الحصول على اسم الصنف
    const row = document.getElementById(`row_${itemId}`);
    const productName = row?.querySelector('strong')?.textContent || 'غير معروف';
    
    // تحديث عناصر المودال
    document.getElementById('modalProductNameDetail').textContent = productName;
    document.getElementById('modalTotalReceived').textContent = totalReceived.toFixed(3);
    document.getElementById('modalTotalRemaining').textContent = totalRemaining.toFixed(3);
    
    // تحديث عنوان المودال
    const modalTitle = document.querySelector('#originalAllocationModal .modal-title');
    if (modalTitle) {
        modalTitle.innerHTML = `<i class="fas fa-chart-pie me-2"></i> ${productName} - التوزيعات السابقة`;
    }
    
    // عرض المودال
    const modal = new bootstrap.Modal(document.getElementById('originalAllocationModal'));
    modal.show();
}

// ────────────────────────────────────────────────
// تحديث عند تغيير الكمية
// ────────────────────────────────────────────────
function updateRemaining(input) {
    const itemId = input.dataset.itemId;
    let val = Number(input.value) || 0;
    const max = Number(input.dataset.max) || 0;

    if (val > max) {
        val = max;
        input.value = val.toFixed(3);
    }
    if (val < 0) {
        val = 0;
        input.value = '0.000';
    }

    const remainBadge = document.getElementById(`remain_badge_${itemId}`);
    if (remainBadge) remainBadge.textContent = (max - val).toFixed(3);

    const allocations = allocationsData[itemId] || [];
    const totalDeficit = allocations.reduce((sum, a) => sum + (Number(a.remaining) || 0), 0);

    const isChanged = input.dataset.isQtyChanged === 'true';
    let newType = 'manual_allocation';

    if (isChanged && val > 0) {
        newType = 'forced_manual';
    } else if (Math.abs(val - totalDeficit) < 0.001 && totalDeficit > 0) {
        newType = 'auto_complete';
    } else if (val > 0 && val < totalDeficit) {
        newType = 'forced_partial';
    }

    if (allocationScenarios[itemId]) {
        allocationScenarios[itemId].type = newType;
        updateAllocationButton(itemId, newType);
    }

    recalcTotals();
    checkSubmitButton();
}

// ────────────────────────────────────────────────
// تطبيق التوزيع التلقائي
// ────────────────────────────────────────────────
function applyAutoAllocation(itemId, totalDeficit) {
    const allocs = allocationsData[itemId] || [];
    if (!allocs.length) return;

    const auto = allocs
        .filter(a => Number(a.remaining) > 0)
        .map(a => ({
            original_allocation_id: a.id,
            quantity: Number(a.remaining),
            notes: 'إكمال تلقائي للعجز',
            is_auto: true
        }));

    document.getElementById(`alloc_data_${itemId}`).value = JSON.stringify(auto);
}
// ────────────────────────────────────────────────
// فتح مودال التوزيع (مع حماية من undefined)
// ────────────────────────────────────────────────
function openAllocationModal(itemId, mode = 'edit') {
    currentModalItemId = itemId;

    const row = document.getElementById(`row_${itemId}`);
    if (!row) {
        alert('لم يتم العثور على بيانات الصنف');
        return;
    }

    const productName = row.querySelector('strong')?.textContent || 'غير معروف';
    const qtyInputElement = document.getElementById(`qty_${itemId}`); // ⚠️ تغيير الاسم هنا
    const selectedQty = Number(qtyInputElement?.value) || 0;

    // ✅ تحقق من بيانات التوزيع
    const allocs = allocationsData[itemId] || [];
    if (allocs.length === 0) {
        alert('لا يوجد بيانات توزيع لهذا الصنف');
        return;
    }

    console.log(`✅ فتح مودال توزيع للصنف ${itemId}:`, {
        الكمية_المحددة: selectedQty,
        عدد_التوزيعات: allocs.length,
        التوزيعات: allocs
    });

    document.getElementById('modalTitle').innerHTML = `<i class="fas fa-project-diagram me-2"></i> ${mode === 'view' ? 'عرض' : 'توزيع'} ${selectedQty.toFixed(3)} - ${productName}`;
    document.getElementById('modalProductName').textContent = productName;
    document.getElementById('modalSelectedQty').textContent = selectedQty.toFixed(3);

    const tbody = document.getElementById('allocationTableBody');
    tbody.innerHTML = '';

    let totalRemainingForModal = 0;
    let totalMaxThisForModal = 0;
    
    allocs.forEach((alloc, idx) => {
        const originalQty = Number(alloc.original_quantity) || 0;
        const receivedQty = Number(alloc.received) || 0;
        const remainingQty = Number(alloc.remaining) || 0;
        const maxThis = Math.min(remainingQty, selectedQty);
        
        totalRemainingForModal += remainingQty;
        totalMaxThisForModal += maxThis;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${alloc.project_unit_name}</strong></td>
            <td class="text-center">${originalQty.toFixed(3)}</td>
            <td class="text-center ${receivedQty > 0 ? 'text-success fw-bold' : ''}">
                ${receivedQty.toFixed(3)}
                ${receivedQty > 0 ? '<br><small class="text-muted">(مستلم سابقاً)</small>' : ''}
            </td>
            <td class="text-center ${remainingQty > 0 ? 'text-warning fw-bold' : ''}">
                ${remainingQty.toFixed(3)}
            </td>
            <td>
                ${mode === 'view' ? 
                    `<span class="badge bg-secondary">${maxThis.toFixed(3)}</span>` :
                    `<input type="number" class="form-control text-center allocation-qty-input" 
                            data-alloc-id="${alloc.id}"
                            data-original-qty="${originalQty}"
                            data-received-qty="${receivedQty}"
                            data-remaining-qty="${remainingQty}"
                            data-max-this="${maxThis}"
                            min="0" max="${maxThis.toFixed(3)}" step="0.001" 
                            value="" oninput="updateModalSummary()">
                     <small class="text-muted d-block">حد أقصى: ${maxThis.toFixed(3)}</small>
                     <small class="text-muted d-block">(المتبقي: ${remainingQty.toFixed(3)})</small>`
                }
            </td>
            <td>${alloc.notes || '—'}</td>
        `;
        tbody.appendChild(tr);
    });

    document.getElementById('saveAllocationBtn').style.display = mode === 'view' ? 'none' : 'inline-block';

    // ✅ إضافة الحد الأقصى في الملخص
    document.getElementById('modalRemainingQty').textContent = totalRemainingForModal.toFixed(3);
    
    // ✅ حساب الحد الأقصى الإجمالي الذي يمكن توزيعه
    const maxAllowed = parseFloat(qtyInputElement?.getAttribute('data-max')) || 0; // ⚠️ تغيير الاسم هنا
    console.log(`✅ الحد الأقصى المسموح: ${maxAllowed.toFixed(3)}, المتبقي للتوزيع: ${totalRemainingForModal.toFixed(3)}`);

    updateModalSummary();
    
    // عرض المودال
    const modal = new bootstrap.Modal(document.getElementById('allocationModal'));
    modal.show();
}

// ────────────────────────────────────────────────
// تحديث ملخص المودال
// ────────────────────────────────────────────────
function updateModalSummary() {
    let sum = 0;
    let hasError = false;
    let errorMessages = [];
    const selected = Number(document.getElementById('modalSelectedQty').textContent) || 0;

    document.querySelectorAll('.allocation-qty-input').forEach(inp => {
        const v = Number(inp.value) || 0;
        const max = Number(inp.dataset.maxThis) || 0;
        const allocId = inp.dataset.allocId;
        const projectName = inp.closest('tr')?.querySelector('td:first-child strong')?.textContent || 'غير معروف';
        
        if (v > max + 0.0001) {
            inp.classList.add('is-invalid');
            hasError = true;
            errorMessages.push(`القيمة (${v.toFixed(3)}) تتجاوز الحد الأقصى (${max.toFixed(3)}) للتوزيع: ${projectName}`);
        } else {
            inp.classList.remove('is-invalid');
            sum += v;
        }
    });

    document.getElementById('modalAllocatedQty').textContent = sum.toFixed(3);
    document.getElementById('modalUnallocatedQty').textContent = (selected - sum).toFixed(3);

    const errDiv = document.getElementById('modalError');
    const btn = document.getElementById('saveAllocationBtn');

    if (hasError) {
        errDiv.classList.remove('d-none');
        errDiv.querySelector('#modalErrorText').textContent = errorMessages.join(' | ');
        btn.disabled = true;
    } else if (Math.abs(selected - sum) > 0.0001) {
        errDiv.classList.remove('d-none');
        errDiv.querySelector('#modalErrorText').textContent = 
            `المجموع الموزع (${sum.toFixed(3)}) لا يساوي الكمية المحددة (${selected.toFixed(3)}) - المتبقي: ${(selected - sum).toFixed(3)}`;
        btn.disabled = true;
    } else {
        errDiv.classList.add('d-none');
        btn.disabled = false;
    }
    
    // تحديث حالة المودال
    const statusSpan = document.getElementById('modalStatus');
    if (Math.abs(selected - sum) < 0.0001) {
        statusSpan.textContent = 'مكتمل ✓';
        statusSpan.className = 'fw-bold text-success';
    } else {
        statusSpan.textContent = 'ناقص ✗';
        statusSpan.className = 'fw-bold text-danger';
    }
}
// ────────────────────────────────────────────────
// حفظ التوزيع
// ────────────────────────────────────────────────
function saveAllocation() {
    const allocs = [];
    let sum = 0;

    document.querySelectorAll('.allocation-qty-input').forEach(inp => {
        const qty = Number(inp.value) || 0;
        if (qty > 0) {
            allocs.push({
                original_allocation_id: inp.dataset.allocId,
                quantity: qty,
                notes: document.getElementById('modalAllocationNotes')?.value || ''
            });
            sum += qty;
        }
    });

    const selected = Number(document.getElementById('modalSelectedQty').textContent) || 0;

    if (Math.abs(sum - selected) > 0.0001) {
        Swal.fire({
            icon: 'error',
            title: 'خطأ في التوزيع',
            html: `المجموع الموزع (${sum.toFixed(3)}) لا يساوي الكمية المحددة (${selected.toFixed(3)})<br>المتبقي للتوزيع: ${(selected - sum).toFixed(3)}`,
            confirmButtonText: 'حسناً'
        });
        return;
    }

    // ✅ حفظ بيانات التوزيع في الحقل المخفي
    const allocationData = JSON.stringify(allocs);
    document.getElementById(`alloc_data_${currentModalItemId}`).value = allocationData;

    // ✅ تحديث زر التوزيع في الجدول الرئيسي
    const btn = document.getElementById(`alloc_btn_${currentModalItemId}`);
    if (btn) {
        btn.className = 'btn btn-sm btn-success w-100';
        btn.innerHTML = `
            <i class="fas fa-check-circle me-1"></i> محفوظ 
            <span class="badge bg-white text-dark">${sum.toFixed(3)}</span>
        `;
    }

    // ✅ إخفاء المودال
    const modal = bootstrap.Modal.getInstance(document.getElementById('allocationModal'));
    modal.hide();
    
    // ✅ إعادة التحقق من زر الحفظ
    checkSubmitButton();

    Swal.fire({
        icon: 'success',
        title: 'تم حفظ التوزيع',
        text: `تم توزيع ${sum.toFixed(3)} بنجاح على ${allocs.length} وحدة`,
        timer: 2000,
        showConfirmButton: false
    });
}

// ────────────────────────────────────────────────
// تبديل الصنف (تشغيل/إلغاء)
// ────────────────────────────────────────────────
function toggleItem(chk, itemId) {
    const qtyInput = document.getElementById(`qty_${itemId}`);
    const allocBtn = document.getElementById(`alloc_btn_${itemId}`);
    const allocData = document.getElementById(`alloc_data_${itemId}`);

    if (chk.checked) {
        qtyInput.disabled = false;
        if (allocBtn) allocBtn.disabled = false;
        document.getElementById(`cancel_${itemId}`).value = '0';
        document.getElementById(`row_${itemId}`).classList.remove('table-secondary');
        updateRemaining(qtyInput);
    } else {
        qtyInput.disabled = true;
        qtyInput.value = '0.000';
        if (allocBtn) allocBtn.disabled = true;
        if (allocData) allocData.value = '';
        document.getElementById(`cancel_${itemId}`).value = '1';
        document.getElementById(`row_${itemId}`).classList.add('table-secondary');
    }

    recalcTotals();
    checkSubmitButton();
}

// ────────────────────────────────────────────────
// حساب الإجمالي
// ────────────────────────────────────────────────
function recalcTotals() {
    let total = 0;
    document.querySelectorAll('.quantity-input:not(:disabled)').forEach(inp => {
        total += Number(inp.value) || 0;
    });
    document.getElementById('totalReceived').textContent = total.toFixed(3);
}

// ────────────────────────────────────────────────
// التحقق قبل الإرسال
// ────────────────────────────────────────────────
function checkSubmitButton() {
    const submitBtn = document.getElementById('submitBtn');
    const noItemsAlert = document.getElementById('noItemsAlert');

    let hasActive = false;
    let totalQty = 0;
    let missingAlloc = [];

    document.querySelectorAll('.quantity-input:not(:disabled)').forEach(inp => {
        const val = Number(inp.value) || 0;
        if (val > 0) {
            hasActive = true;
            totalQty += val;

            const itemId = inp.dataset.itemId;
            const data = document.getElementById(`alloc_data_${itemId}`);
            const scenario = allocationScenarios[itemId];

            if (scenario?.needs_manual_input && (!data || !data.value)) {
                const name = document.getElementById(`row_${itemId}`)?.querySelector('strong')?.textContent || 'صنف غير معروف';
                missingAlloc.push(name);
            }
        }
    });

    if (!hasActive || totalQty === 0) {
        submitBtn.disabled = true;
        submitBtn.classList.remove('btn-success');
        submitBtn.classList.add('btn-secondary');
        noItemsAlert.style.display = 'block';
    } else if (missingAlloc.length > 0) {
        submitBtn.disabled = true;
        submitBtn.classList.remove('btn-success');
        submitBtn.classList.add('btn-warning');
        noItemsAlert.style.display = 'none';
        
        // ✅ إظهار تنبيه بالأصناف الناقصة
        console.log('✅ أصناف تحتاج توزيع:', missingAlloc);
    } else {
        submitBtn.disabled = false;
        submitBtn.classList.remove('btn-secondary', 'btn-warning');
        submitBtn.classList.add('btn-success');
        noItemsAlert.style.display = 'none';
    }
}

// ────────────────────────────────────────────────
// التحقق النهائي قبل الإرسال
// ────────────────────────────────────────────────
function validateForm() {
    const form = document.getElementById('receiptForm');

    let hasIssue = false;
    let messages = [];
    let itemsNeedingAllocation = [];

    document.querySelectorAll('.quantity-input:not(:disabled)').forEach(inp => {
        const val = Number(inp.value) || 0;
        if (val > 0) {
            const itemId = inp.dataset.itemId;
            const data = document.getElementById(`alloc_data_${itemId}`);
            const scenario = allocationScenarios[itemId];
            
            if (scenario?.needs_manual_input && (!data || !data.value)) {
                hasIssue = true;
                const name = document.getElementById(`row_${itemId}`)?.querySelector('strong')?.textContent || 'صنف';
                itemsNeedingAllocation.push(name);
                messages.push(`"${name}" - لم يتم توزيع الكمية`);
            }
        }
    });

    if (!document.querySelectorAll('.include-checkbox:checked').length) {
        Swal.fire({
            icon: 'error',
            title: 'خطأ',
            text: 'لم يتم اختيار أي صنف للاستلام',
            confirmButtonText: 'حسناً'
        });
        return;
    }

    if (hasIssue) {
        Swal.fire({
            icon: 'error',
            title: 'توزيعات ناقصة',
            html: `
                <div class="text-start">
                    <p>يجب توزيع الكميات للأصناف التالية:</p>
                    <ul class="text-start">
                        ${itemsNeedingAllocation.map(item => `<li>${item}</li>`).join('')}
                    </ul>
                    <p class="text-danger mt-2">يرجى الضغط على زر "التوزيع على الوحدات" لكل صنف</p>
                </div>
            `,
            confirmButtonText: 'حسناً'
        });
        return;
    }

    Swal.fire({
        title: 'تأكيد حفظ إذن الاستلام',
        text: 'هل أنت متأكد من حفظ إذن الاستلام؟',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'نعم، احفظ الآن',
        cancelButtonText: 'إلغاء',
        confirmButtonColor: '#28a745',
        cancelButtonColor: '#6c757d',
        reverseButtons: true
    }).then(r => {
        if (r.isConfirmed) {
            form.submit();
        }
    });
}
</script>
@endsection