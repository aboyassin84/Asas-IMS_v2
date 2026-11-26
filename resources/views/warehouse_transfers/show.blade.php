@extends('layouts.app')
@section('title', 'تفاصيل تحويلات المخازن')

@section('content')
    <div class="container">
        <!-- عرض الشاشة (يظهر على المتصفح، ويُخفى عند الطباعة) -->
        <div class="printable-area d-print-none">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📜 تفاصيل تحويل المخزون (مختلط)</h4>
                </div>
                <div class="card-body" id="container">
                   
                    
                    <div class="row">
                        <!-- القسم الأيسر: معلومات إذن التحويل، بيانات السائق، ومعلومات النظام (تصميم بطاقات) -->
                        <div class="col-md-4">
                            <!-- معلومات إذن التحويل -->
                            <div class="card shadow-lg mb-2">
                                <div class="card-header bg-primary text-white py-1">
                                    <h5 class="mb-0 text-center">🔖 معلومات إذن التحويل</h5>
                                </div>
                                <div class="card-body py-1">
                                    <p class="mb-1"><strong>📌 رقم إذن التحويل:</strong>  
                                        {{ $transfer->invoice_number ?? 'غير متوفر' }}</p>
                                    <p class="mb-1"><strong>📅 تاريخ إذن التحويل:</strong>  
                                        {{ $transfer->transfer_date ?? 'غير متوفر' }}</p>
                                    
                                    <!-- ⭐ معلومات الوحدات الجديدة -->
                                    <p class="mb-1"><strong>🏢 من مخزن:</strong>  
                                        {{ $transfer->fromWarehouse->name ?? 'غير متوفر' }}
                                        @if($transfer->fromProjectUnit)
                                            <br><small class="text-muted">🔹 الوحدة: {{ $transfer->fromProjectUnit->unit_name ?? '' }}</small>
                                        @endif
                                    </p>
                                    
                                    <p class="mb-1"><strong>📦 إلى مخزن:</strong>  
                                        {{ $transfer->toWarehouse->name ?? 'غير متوفر' }}
                                        @if($transfer->toProjectUnit)
                                            <br><small class="text-muted">🔹 الوحدة: {{ $transfer->toProjectUnit->unit_name ?? '' }}</small>
                                        @endif
                                    </p>
                                    
                                    <p class="mb-1"><small class="text-muted">📤 تاريخ الإرسال: {{ $transfer->dispatched_at ?? 'غير متوفر' }}</small></p>
                                    <p class="mb-1"><small class="text-muted">📥 تاريخ الاستلام: {{ $transfer->received_at ?? 'غير متوفر' }}</small></p>
                                </div>
                            </div>

                            <!-- معلومات السائق -->
                            <div class="card shadow-lg mb-2">
                                <div class="card-header bg-info text-white py-1">
                                    <h5 class="mb-0 text-center">🚚 معلومات السائق</h5>
                                </div>
                                <div class="card-body py-1">
                                    <p class="mb-1"><strong>📞 رقم السائق:</strong> {{ $transfer->driver_id ?? '-' }}</p>
                                    <p class="mb-1"><strong>👤 اسم السائق:</strong> {{ $transfer->driver_name ?? '-' }}</p>
                                    <p class="mb-1"><strong>🚗 رقم السيارة:</strong> {{ $transfer->driver_num ?? '-' }}</p>
                                </div>
                            </div>

                            <!-- معلومات النظام -->
                            <div class="card shadow-lg">
                                <div class="card-header bg-secondary text-white py-1">
                                    <h5 class="mb-0 text-center">👤 معلومات النظام</h5>
                                </div>
                                <div class="card-body py-1">
                                    <p class="mb-1"><strong>👤 أنشئ بواسطة:</strong>
                                        {{ $transfer->createdBy->name ?? 'غير متوفر' }}</p>
                                    <p class="mb-1"><strong>🕒 تاريخ الإنشاء:</strong>
                                        {{ $transfer->created_at->format('Y-m-d H:i') }}</p>
                                    <p class="mb-1"><strong>📊 الحالة:</strong>
                                        @if($transfer->status == 'pending')
                                            <span class="badge bg-warning">معلقة</span>
                                        @elseif($transfer->status == 'in_transit')
                                            <span class="badge bg-info">في الطريق</span>
                                        @elseif($transfer->status == 'completed')
                                            <span class="badge bg-success">مكتمل</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- القسم الأيمن: المنتجات -->
                        <div class="col-md-8">
                            <div class="card shadow-lg">
                                <div class="card-header bg-success text-white py-1">
                                    <h5 class="mb-0 text-center">📦 المنتجات المرتبطة بإذن التحويل</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped table-hover mb-0">
                                            <thead class="thead-dark table-dark">
                                                <tr>
                                                    <th class="text-center" width="50">#</th>
                                                    <th class="text-center">اسم المنتج</th>
                                                    <th class="text-center">الباركود</th>
                                                    <th class="text-center" width="100">الكمية</th>
                                                    <th class="text-center" width="100">رقم الدفعة</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    // ⭐ استخدم طريقة آمنة للوصول للبيانات
                                                    $transferProducts = $transfer->transferProducts ?? collect();
                                                @endphp
                                                
                                                @forelse ($transferProducts as $item)
                                                    @php
                                                        // ⭐ تحقق من وجود البيانات أولاً
                                                        $product = $item->product ?? null;
                                                        $quantity = $item->quantity ?? 0;
                                                        $batchNumber = $item->batch_number ?? '-';
                                                    @endphp
                                                    
                                                    <tr>
                                                        <td class="text-center">{{ $loop->iteration }}</td>
                                                        <td>{{ $product->name ?? 'غير متوفر' }}</td>
                                                        <td>
                                                            @if($product && $product->barcodes)
                                                                @php
                                                                    $barcodes = is_string($product->barcodes) ? 
                                                                               json_decode($product->barcodes, true) ?? [] : 
                                                                               $product->barcodes;
                                                                @endphp
                                                                {{ !empty($barcodes) ? implode(' - ', $barcodes) : 'غير محدد' }}
                                                            @else
                                                                غير محدد
                                                            @endif
                                                        </td>
                                                        <td class="text-center">{{ number_format($quantity, 3) }}</td>
                                                        <td class="text-center">{{ $batchNumber }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-center text-danger py-2">
                                                            ⚠️ لا توجد منتجات مرتبطة بهذا التحويل
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                            @if($transferProducts->count() > 0)
                                                <tfoot>
                                                    <tr class="table-info">
                                                        <td colspan="3" class="text-end fw-bold">المجموع:</td>
                                                        <td class="text-center fw-bold">
                                                            {{ number_format($transferProducts->sum('quantity'), 3) }}
                                                        </td>
                                                        <td></td>
                                                    </tr>
                                                </tfoot>
                                            @endif
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- أزرار الإجراءات -->
                    <div class="text-center mt-3">
                        <button onclick="window.print()" class="btn btn-purple">
                            🖨️ طباعة إذن التحويل
                        </button>
                        <button onclick="downloadPDF()" class="btn btn-success me-2">
                            📄 تحويل إلى PDF
                        </button>
                    
                        @if (Gate::allows('منظومة'))
                            @if($transfer->status === 'pending')
                                <a href="{{ route('warehouse_transfers.edit', $transfer->id) }}" class="btn btn-warning">
                                    ✏️ تعديل
                                </a>
                            @endif
                        @endif

                        <!-- ✅ عرض زر الحذف فقط إذا كانت الحالة "pending" -->
                        @if ($transfer->status === 'pending')
                            <form action="{{ route('warehouse_transfers.destroy', $transfer->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger" onclick="return confirm('⚠️ هل أنت متأكد من حذف هذا التحويل؟')">
                                    🗑️ حذف
                                </button>
                            </form>
                        @endif
                    
                        <!-- ⭐ أزرار الخروج والاستلام -->
                        @if($transfer->status === 'pending' && auth()->user()->warehouses->pluck('id')->contains($transfer->from_warehouse_id))
                            <form action="{{ route('warehouse_transfers.dispatch', $transfer->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-primary" onclick="return confirm('هل أنت متأكد من خروج إذن التحويل من المخزن الأول؟')">
                                    📤 تسجيل الخروج
                                </button>
                            </form>
                        @endif
                        
                        @if($transfer->status === 'in_transit' && auth()->user()->warehouses->pluck('id')->contains($transfer->to_warehouse_id))
                            <form action="{{ route('warehouse_transfers.receive', $transfer->id) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-success" onclick="return confirm('هل أنت متأكد من وصول السيارة إلى المخزن الثاني؟')">
                                    📥 تسجيل الاستلام
                                </button>
                            </form>
                        @endif
                        
                        <a href="{{ route('warehouse_transfers.index') }}" class="btn btn-secondary">
                            ⬅️ رجوع
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- تصميم الطباعة البديل (يظهر فقط عند الطباعة) -->
    <div class="print-invoice d-none">
        <!-- رأس إذن التحويل: شعار واسم الشركة -->
        <div class="invoice-header text-center">
            <img src="{{ asset('/img/logoo.png') }}" alt="Logo" style="max-height: 80px;">
            <h3>{{ config('app.company_name') }}</h3>
            <h4>إذن تحويل مخزون (مختلط)</h4>
        </div>

        <!-- معلومات إذن التحويل وبيانات السائق في صف واحد -->
        <div class="invoice-info mt-0" style="font-size: 0.85rem; line-height: 1.1;">
            <div class="row">
                <!-- بيانات السائق (يسار) -->
                <div class="col-6">
                    <h3 style="font-size: 1rem;" class="text-center">بيانات السائق</h3>
                    <p><strong>رقم السائق:</strong> {{ $transfer->driver_id ?? '-' }}</p>
                    <p><strong>اسم السائق:</strong> {{ $transfer->driver_name ?? '-' }}</p>
                    <p><strong>رقم السيارة:</strong> {{ $transfer->driver_num ?? '-' }}</p>
                </div>
                
                <!-- تفاصيل إذن التحويل (يمين) -->
                <div class="col-6">
                    <h3 style="font-size: 1.2rem;" class="text-center">تفاصيل إذن التحويل</h3>
                    <p><strong>رقم إذن التحويل:</strong> {{ $transfer->invoice_number ?? 'غير متوفر' }}</p>
                    <p><strong>تاريخ إذن التحويل:</strong> {{ $transfer->transfer_date ?? 'غير متوفر' }}</p>
                    <p><strong>من مخزن:</strong> {{ $transfer->fromWarehouse->name ?? 'غير متوفر' }}
                        @if($transfer->fromProjectUnit)
                            <br><small>(الوحدة: {{ $transfer->fromProjectUnit->unit_name ?? '' }})</small>
                        @endif
                    </p>
                    <p><strong>إلى مخزن:</strong> {{ $transfer->toWarehouse->name ?? 'غير متوفر' }}
                        @if($transfer->toProjectUnit)
                            <br><small>(الوحدة: {{ $transfer->toProjectUnit->unit_name ?? '' }})</small>
                        @endif
                    </p>
                </div>
            </div>
        </div>

        <!-- جدول المنتجات -->
        <div class="invoice-products">
            <hr>
            <table>
                <thead class="thead-dark table-dark">
                    <tr>
                        <th>#</th>
                        <th>اسم المنتج</th>
                        <th>الكمية</th>
                        <th>رقم الدفعة</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $transferProducts = $transfer->transferProducts ?? collect();
                        $totalQuantity = 0;
                    @endphp
                    
                    @forelse ($transferProducts as $item)
                        @php
                            $product = $item->product ?? null;
                            $quantity = $item->quantity ?? 0;
                            $batchNumber = $item->batch_number ?? '-';
                            $totalQuantity += $quantity;
                        @endphp
                        
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $product->name ?? 'غير متوفر' }}</td>
                            <td>{{ number_format($quantity, 3) }}</td>
                            <td>{{ $batchNumber }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-danger">لا توجد منتجات مرتبطة</td>
                        </tr>
                    @endforelse
                </tbody>
                @if($transferProducts->count() > 0)
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-end fw-bold">المجموع:</td>
                            <td class="fw-bold">{{ number_format($totalQuantity, 3) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="invoice-system mt-3">
            <hr>
            <p style="font-size: 12px;"><strong>أنشئ بواسطة:</strong> {{ $transfer->createdBy->name ?? 'غير متوفر' }}</p>
            <p style="font-size: 12px;"><strong>تاريخ الإنشاء:</strong> {{ $transfer->created_at->format('Y-m-d H:i') }}</p>
            <p style="font-size: 12px;"><strong>الحالة:</strong> 
                @if($transfer->status == 'pending')
                    معلقة
                @elseif($transfer->status == 'in_transit')
                    في الطريق
                @elseif($transfer->status == 'completed')
                    مكتمل
                @endif
            </p>
        </div>
        
        <!-- توقيعات -->
        <div class="signatures mt-4">
            <div class="row">
                <div class="col-4 text-center">
                    <hr style="width: 80%; margin: 5px auto;">
                    <p style="font-size: 11px;">توقيع مسئول المخزن المصدر</p>
                </div>
                <div class="col-4 text-center">
                    <hr style="width: 80%; margin: 5px auto;">
                    <p style="font-size: 11px;">توقيع السائق</p>
                </div>
                <div class="col-4 text-center">
                    <hr style="width: 80%; margin: 5px auto;">
                    <p style="font-size: 11px;">توقيع مسئول المخزن المستلم</p>
                </div>
            </div>
        </div>
        <br><br><br><br><br><br>
    </div>

    <!-- أنماط CSS -->
    <style>
        /* أنماط العرض على الشاشة */
        .printable-area .card,
        .printable-area .card-body,
        .printable-area .card-header,
        .printable-area .table-responsive,
        .printable-area .table {
            margin: 2px 0;
        }

        .printable-area .card-header,
        .printable-area .card-body {
            padding: 5px 10px;
        }

        .printable-area .card-body p {
            margin: 2px 0;
            font-size: 0.9rem;
        }

        .btn-purple {
            background-color: #6f42c1;
            color: white;
            border: none;
        }

        .btn-purple:hover {
            background-color: #5e3a9e;
            color: white;
        }

        /* تنسيق الطباعة: إخفاء النيف بار والفوتر والعناصر غير المرغوبة */
        @media print {
            .navbar, .footer, footer, .d-print-none {
                display: none !important;
            }

            /* إظهار قسم الطباعة البديل */
            .print-invoice {
                display: block !important;
                width: 100%;
                margin: 0;
                padding: 20px;
                font-size: 1rem;
                background-color: #fdfdfd;
                color: #000;
            }

            /* إعادة تعيين الهوامش والبادينغ لجسم الصفحة */
            body {
                margin: 0;
                padding: 0;
            }

            /* إجبار الطباعة على استخدام الألوان */
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            /* مثال لتلوين هيدر جدول المنتجات */
            .invoice-products thead {
                background-color: black !important;
                color: white !important;
            }

            /* تلوين رأس إذن التحويل */
            .invoice-header {
                color: #007bff !important;
            }

            .invoice-header hr {
                border: 1px solid #fff;
            }

            /* تقليل المسافات بين الأسطر في تفاصيل إذن التحويل */
            .invoice-info p {
                margin: 2px 0;
                line-height: 1.1;
            }

            /* تنسيق الجداول */
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 10px;
            }

            table, th, td {
                border: 1px solid #000;
                padding: 5px;
                text-align: center;
            }

            th {
                background-color: #3e3e3e;
                color: #ffffff;
            }

            .invoice-products thead {
                background-color: black !important;
                color: white !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            /* توقيعات */
            .signatures {
                margin-top: 40px;
                font-size: 12px;
            }
            .signatures hr {
                border-top: 1px solid #000;
            }
        }
    </style>
   
    <script>
    function downloadPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a4'
        });

        const element = document.querySelector('.print-invoice');

        // إظهار قسم الطباعة مؤقتًا
        element.classList.remove('d-none');
        element.classList.add('d-block');

        // تطبيق أنماط الطباعة يدويًا لضمان التوافق
        const printStyles = `
            .navbar, .footer, footer, .d-print-none { display: none !important; }
            .print-invoice { 
                display: block !important; 
                width: 100%; 
                margin: 0; 
                padding: 20px; 
                font-size: 1rem; 
                background-color: #fdfdfd; 
                color: #000; 
            }
            body { margin: 0; padding: 0; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            table, th, td { border: 1px solid #000; padding: 5px; text-align: center; }
            th { background-color: #3e3e3e; color: #ffffff; }
            .invoice-products thead { background-color: black !important; color: white !important; }
            .invoice-header { color: #007bff !important; }
            .invoice-info p { margin: 2px 0; line-height: 1.1; }
            .signatures { margin-top: 40px; font-size: 12px; }
            .signatures hr { border-top: 1px solid #000; }
        `;
        const styleSheet = document.createElement('style');
        styleSheet.textContent = printStyles;
        document.head.appendChild(styleSheet);

        // تحويل العنصر إلى PDF باستخدام html2canvas
        html2canvas(element, {
            scale: 2,
            useCORS: true,
            backgroundColor: '#fdfdfd'
        }).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const imgProps = doc.getImageProperties(imgData);
            const pdfWidth = doc.internal.pageSize.getWidth();
            const pdfHeight = doc.internal.pageSize.getHeight();
            const marginLeft = 20;
            const marginRight = 20;
            const contentWidth = pdfWidth - marginLeft - marginRight;
            const contentHeight = (imgProps.height * contentWidth) / imgProps.width;

            doc.addImage(imgData, 'PNG', marginLeft, 0, contentWidth, contentHeight);
            doc.save(`تحويل_مخزون_${ '{{ $transfer->invoice_number ?? 'غير_متوفر' }}' }.pdf`);

            element.classList.remove('d-block');
            element.classList.add('d-none');
            document.head.removeChild(styleSheet);
        }).catch(error => {
            console.error('خطأ أثناء تحويل إذن التحويل إلى PDF:', error);
            alert('حدث خطأ أثناء تحويل إذن التحويل إلى PDF.');
            element.classList.remove('d-block');
            element.classList.add('d-none');
            document.head.removeChild(styleSheet);
        });
    }
</script>
@endsection