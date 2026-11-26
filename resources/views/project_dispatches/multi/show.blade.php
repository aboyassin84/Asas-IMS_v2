@extends('layouts.app')

@section('title', 'إذن صرف #' . $dispatch->dispatch_number)

@section('content')
<div class="container">
    <div class="invoice-container no-print" style="text-align: end; margin-bottom:20px;">
        <button onclick="window.print()" class="btn btn-primary">طباعة</button>
        <a href="{{ route('project-dispatches.index') }}" class="btn btn-outline-secondary">رجوع</a>
        @if(!empty($canDelete))
        <form method="POST" action="{{ route('project-multi-dispatches.destroy', $dispatch->id) }}"
            class="d-inline" id="deleteProjectDispatchForm">
            @csrf
            @method('DELETE')
            <button type="button" class="btn btn-danger" onclick="confirmDeleteProjectDispatch()">
                <i class="fas fa-trash"></i> حذف الإذن
            </button>
        </form>
        @endif
    </div>

    <div class="invoice">
        <!-- Top Header Line -->
        <div class="top-header">
            <p>إجراء مخازن – Store-07</p>
           
        </div>

        <!-- Main Header -->
        <div class="invoice-header">
            <div class="header-left">
                <img src="{{ asset('/img/logoo.png') }}" class="company-logo">
            </div>

            <div class="header-center">
                <h2 class="company-name">{{ config('app.company_name') }}</h2>
                <h4 class="company-name-en">{{ config('app.company_name_en') }}</h4>
            </div>

            <div class="header-right">
                <h3 class="doc-title">إذن صرف </h3>
                <p class="doc-number">رقم: {{ $dispatch->dispatch_number }}</p>
                <p class="doc-date">التاريخ: {{ $dispatch->dispatch_date->format('Y-m-d') }}</p>
            </div>
        </div>

        <hr class="divider">

        <!-- Receipt Info -->
        <div class="info-section">
            <div class="info-box">
                <p><strong>المخزن:</strong> {{ $dispatch->warehouse->name ?? 'غير محدد' }}</p>
                @if(!empty($dispatch->contractor_name))
                    <p><strong>اسم المقاول:</strong> {{ $dispatch->contractor_name }}</p>
                @endif

            </div>
            <div class="info-box">
                <p><strong>أنشئ بواسطة:</strong> {{ $dispatch->creator->name ?? 'غير معروف' }}</p>
            </div>
        </div>

        <!-- Items Table -->
        <table class="modern-table">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th class="text-center">الكود</th>
                    <th class="text-center">الصنف</th>
                    <th class="text-center">الوحدة</th>
                    <th class="text-center">الكمية الإجمالية</th>
                </tr>
            </thead>
            <tbody>
                @php $itemNumber = 1; @endphp
                @foreach ($dispatch->items as $item)
                    @php
                        $product = $item->product;
                        
                        // جلب الباركود
                        $barcode = '';
                        if (!empty($product->barcodes)) {
                            if (is_string($product->barcodes)) {
                                try {
                                    $barcodes = json_decode($product->barcodes, true);
                                    if (is_array($barcodes)) {
                                        $barcode = $barcodes[0] ?? '';
                                    } else {
                                        $barcode = $product->barcodes;
                                    }
                                } catch (\Exception $e) {
                                    $barcode = $product->barcodes;
                                }
                            } elseif (is_array($product->barcodes)) {
                                $barcode = $product->barcodes[0] ?? '';
                            }
                        }
                        
                        // جمع توزيعات هذا الصنف
                        $itemDistributions = $item->distributions ?? collect();
                    @endphp
                    
                    <tr>
                        <td>{{ $itemNumber }}</td>
                        <td>{{ $barcode ?: '---' }}</td>
                        <td>{{ $product->name ?? 'غير محدد' }}</td>
                        <td>{{ $product->unit ?? 'وحدة' }}</td>
                        <td>{{ number_format($item->quantity_total, 3) }}</td>
                    </tr>
                    
                    <!-- توزيعات الصنف (فقط للنظام المجمع) -->
                    @if($dispatch->dispatch_type == 'multi' && $itemDistributions->count() > 0)
                        <tr class="item-details">
                            <td colspan="5" style="padding: 6px; background-color: #f8f9fa;">
                                <!-- تصميم مضغوط للتوزيعات -->
                                <div class="compact-distribution-wrapper">
                                    <div style="margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center;">
                                        <span style="color: #007bff; font-weight: bold; font-size: 12px;">
                                            <i class="fas fa-share-alt"></i> التوزيع على {{ $itemDistributions->count() }} وحدة
                                        </span>
                                        <span style="font-size: 11px; color: #28a745; font-weight: bold;">
                                            المجموع: {{ number_format($itemDistributions->sum('quantity'), 3) }}
                                        </span>
                                    </div>
                                    
                                    <!-- توزيعات في صفوف مضغوطة -->
                                    <div class="distribution-grid">
                                        @foreach ($itemDistributions->chunk(2) as $chunk)
                                            <div class="distribution-row">
                                                @foreach ($chunk as $distribution)
                                                    @php
                                                        $projectUnit = $distribution->projectUnit;
                                                    @endphp
                                                    <div class="distribution-item">
                                                        <div style="display: flex; justify-content: space-between; align-items: center; margin: 0 32px 4px 32px;">
                                                            <span style="font-weight: 600; color: #2c3e50; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 60%;">
                                                                {{ $projectUnit->unit_name ?? 'غير محدد' }}
                                                            </span>
                                                            <span style="background: #28a745; color: white; padding: 1px 6px; border-radius: 10px; font-size: 12px; font-weight: bold; min-width: 45px; text-align: center;">
                                                                {{ number_format($distribution->quantity, 3) }}
                                                            </span>
                                                        </div>
                                                        @if($distribution->notes)
                                                        <div style="font-size: 13px; color: #6c757d; padding-top: 2px; border-top: 1px dotted #eee; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                            {{ $distribution->notes }}
                                                        </div>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endif
                    
                    @php $itemNumber++; @endphp
                @endforeach
                
                <!-- إذا لم توجد أصناف -->
                @if($itemNumber == 1)
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">
                            <i class="fas fa-box me-2"></i>
                            لا توجد أصناف في هذا الإذن
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- Notes -->
        @if ($dispatch->notes)
        <div class="notes">
            <strong>ملاحظات:</strong>
            <p>{{ $dispatch->notes }}</p>
        </div>
        @endif

        <!-- Signatures -->
        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                <p class="sig-title">توقيع أمين المخزن</p>
                <div class="sig-details">
                    <p><strong>الاسم:</strong>. . . . . . . . . . . . . . . . . . .</p>
                    <p><strong>التوقيع:</strong>. . . . . . . . . . . . . . . . . . .</p>
                </div>
            </div>

            <div class="sig-box">
                <div class="sig-line"></div>
                <p class="sig-title">توقيع المستلم</p>
                <div class="sig-details">
                    <p><strong>الاسم:</strong> ........................................</p>
                    <p><strong>التوقيع:</strong> .......................................</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>رقم الإصدار : HP-ST-PR-16-07-00</p>
            <p>تاريخ الاصدار : {{ $dispatch->dispatch_date->format('Y-m-d')}}</p>
            
        </div>
       <p style="text-align: center;color: #6c757d;font-weight: 400;font-size: 12px;">بواسطة : {{ $dispatch->creator->name ?? '--' }}</p>

    </div>
</div>

<style>
/******************************
  GENERAL STYLES - KEEP ORIGINAL
******************************/
.invoice {
    width: 21cm;
    min-height: 29.7cm;
    margin: 0 auto;
    padding: 1.5cm;
    background: #fff;
    border: 1px solid #ddd;
    font-family: "Cairo", sans-serif;
    direction: rtl;
}

.top-header {
    text-align: right;
    font-size: 12px;
    color: #8b6f00;
    font-weight: bold;
    margin-bottom: 15px;
    border-bottom: 1px solid #d4af37;
    padding-bottom: 5px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.company-logo {
    width: 110px;
}

.divider {
    border-top: 2px solid #d4af37; /* لون ذهبي */
    margin: 10px 0 20px 0;
}

/******************************
  HEADER - KEEP ORIGINAL
******************************/
.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.company-name {
    font-size: 22px;
    font-weight: bold;
    color: #d4af37; /* لون ذهبي */
    text-align: center;
}

.company-name-en {
    font-size: 14px;
    color: #222;
    text-align: center;
}

.doc-title {
    font-size: 22px;
    font-weight: bold;
    color: #000;
    text-align: center;
}

.doc-number,
.doc-date {
    font-size: 13px;
    color: #333;
    text-align: center;
    margin: 10px 0 0px 0;
}

/******************************
  INFO BOXES - KEEP ORIGINAL
******************************/
.info-section {
    display: flex;
    justify-content: space-between;
    margin: 20px 0;
}

.info-box {
    width: 48%;
}

.info-box p {
    margin: 2px 0;
    font-size: 15px;
}

/******************************
  MAIN TABLE - KEEP ORIGINAL
******************************/
.modern-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.modern-table th {
    background: #d4af37; /* لون ذهبي */
    color: white;
    padding: 10px;
    font-size: 15px;
}

.modern-table td {
    padding: 8px;
    border: 1px solid #ccc;
    text-align: center;
    font-size: 14px;
    vertical-align: top;
}

/******************************
  COMPACT DISTRIBUTION STYLES - KEEP ORIGINAL
******************************/
.item-details td {
    border-top: none;
    padding: 6px !important;
}

.compact-distribution-wrapper {
    font-size: 12px;
    line-height: 1.3;
}

.distribution-grid {
    margin: 4px 0;
}

.distribution-row {
    display: flex;
    gap: 8px;
    margin-bottom: 4px;
}

.distribution-item {
    flex: 1;
    min-width: 0;
    padding: 4px 6px;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 3px;
}

/******************************
  NOTES - KEEP ORIGINAL
******************************/
.notes {
    margin-top: 20px;
    font-size: 15px;
    padding: 10px;
    background-color: #fff9e6;
    border-right: 3px solid #ffcc00;
}

/******************************
  SIGNATURES - KEEP ORIGINAL
******************************/
.signatures {
    margin-top: 50px;
    display: flex;
    justify-content: space-between;
}

.sig-box {
    text-align: center;
    width: 45%;
}

.sig-line {
    border-bottom: 1px solid #000;
    height: 10px;
    margin-top: 0px;
}

.sig-details {
    margin-top: 15px;
    font-size: 14px;
}

/******************************
  FOOTER - KEEP ORIGINAL
******************************/
.footer {
    margin-top: 40px;
    text-align: right;
    font-size: 10px;
    color: #8b6f00;
    line-height: 0.7; 
    font-weight: bold;
}

/******************************
  PRINT STYLES - ONLY CHANGE WHAT'S NEEDED
******************************/
@media print {
   
    
    /* إخفاء العناصر غير المرغوبة */
    .no-print {
        display: none !important;
    }

    /* زيادة عرض الصفحة للطباعة */
    .invoice {
        border: none;
        box-shadow: none;
        margin: 0;
        width: 100% !important;
        padding: 0.8cm 1.2cm; /* زيادة الحواف قليلاً */
        min-height: auto !important;
        max-height: none !important;
    }
    
    /* تعديلات إضافية للطباعة */
    body {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }
    
    .container {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    /* منع تقسيم الصفوف بين الصفحات */
    .modern-table {
        page-break-inside: auto;
    }
    
    .modern-table tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    .modern-table td, .modern-table th {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    /* إجبار المحتوى على البقاء معاً */
    .invoice-header, .info-section, .signatures {
        page-break-inside: avoid;
    }
    
    /* منع تقسيم العناصر داخل خلايا التوزيع */
    .distribution-item {
        page-break-inside: avoid;
    }

    .modern-table th {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        background: #d4af37 !important;
    }
    
    .item-details td {
        background-color: #f8f9fa !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    .distribution-item {
        border: 1px solid #dee2e6 !important;
        background: white !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    .notes {
        background-color: #fff9e6 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    
    /* إخفاء الهيدر الأصلي */
    header, nav, .navbar, .sidebar, .app-header {
        display: none !important;
    }
}

/******************************
  RESPONSIVE - KEEP ORIGINAL
******************************/
@media (max-width: 768px) {
    .invoice {
        padding: 0.5cm;
        width: 100%;
    }
    
    .info-section {
        flex-direction: column;
    }
    
    .info-box {
        width: 100%;
    }
    
    .distribution-row {
        flex-direction: column;
        gap: 4px;
    }
    
    .signatures {
        flex-direction: column;
    }
    
    .sig-box {
        width: 100%;
        margin-bottom: 20px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // حفظ العناصر الأصلية
    const originalBodyClasses = document.body.className;
    const originalSidebar = document.querySelector('#sidebar');
    const originalFooter = document.querySelector('footer, .sidebar-toggle, #footer, .app-footer');
    
    window.onbeforeprint = function() {
        // إخفاء العناصر غير المرغوبة
        document.body.classList.add('print-mode');
        
        if (originalSidebar) originalSidebar.style.display = 'none';
        
        // إخفاء جميع أنواع الفووترات
        document.querySelectorAll('footer,.sidebar-toggle, #footer, .app-footer').forEach(el => {
            el.style.display = 'none';
        });
        
        // إخفاء أي عناصر أخرى
        document.querySelectorAll('header, nav, .navbar, .sidebar').forEach(el => {
            el.style.display = 'none';
        });
        
        // إخفاء الفووتر الخاص بلارافيل
        const appFooter = document.querySelector('.app-footer');
        if (appFooter) appFooter.style.display = 'none';
    };
    
    window.onafterprint = function() {
        // استعادة العناصر بعد الطباعة
        document.body.classList.remove('print-mode');
        
        if (originalSidebar) originalSidebar.style.display = '';
        
        // استعادة الفووترات
        document.querySelectorAll('footer, .footer, #footer, .app-footer').forEach(el => {
            el.style.display = '';
        });
        
        document.querySelectorAll('header, nav, .navbar, .sidebar').forEach(el => {
            el.style.display = '';
        });
        
        // استعادة فووتر لارافيل
        const appFooter = document.querySelector('.app-footer');
        if (appFooter) appFooter.style.display = '';
    };
});
</script>
<script>
function confirmDeleteProjectDispatch() {
    Swal.fire({
        title: 'حذف إذن الصرف؟',
        text: 'سيتم إرجاع الكميات للمخزن وحذف حركات هذا الإذن. لا يمكن التراجع.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'نعم، حذف',
        cancelButtonText: 'إلغاء'
    }).then(function(result) {
        if (result.isConfirmed) {
            document.getElementById('deleteProjectDispatchForm').submit();
        }
    });
}
</script>
@endsection