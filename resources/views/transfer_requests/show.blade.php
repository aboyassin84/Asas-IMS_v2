@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <div class="card shadow-lg border-0">
            <div class="card-header bg-gradient-primary text-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0">
                            <i class="fas fa-file-invoice"></i> تفاصيل طلب التحويل #{{ $request->request_number }}
                        </h4>
                    </div>
                    <button onclick="printTransferRequest()" class="btn btn-light btn-sm">
                        <i class="fas fa-print"></i> طباعة
                    </button>
                </div>
            </div>

            <div class="card-body" id="container">
                <!-- معلومات الطلب الأساسية -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border">
                            <h6 class="text-primary mb-2"><i class="fas fa-truck"></i> من مخزن (المطلوب منه)</h6>
                            <p class="mb-0 fw-bold fs-5">{{ $request->fromWarehouse->name ?? 'غير متوفر' }}</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border">
                            <h6 class="text-success mb-2"><i class="fas fa-warehouse"></i> إلى مخزن</h6>
                            <p class="mb-0 fw-bold fs-5">{{ $request->toWarehouse->name ?? 'غير متوفر' }}</p>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="p-3 bg-light rounded border">
                            <h6 class="text-info mb-2"><i class="fas fa-info-circle"></i> حالة الطلب</h6>
                            @if ($request->status == 'pending')
                                <span class="badge bg-warning text-dark fs-6 py-2 px-3">
                                    <i class="fas fa-clock"></i> في انتظار الموافقة
                                </span>
                            @else
                                <span class="badge bg-success fs-6 py-2 px-3">
                                    <i class="fas fa-check-circle"></i> تمت الموافقة
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- جدول المنتجات -->
                <div class="mb-4">
                    <h5 class="mb-3 pb-2 border-bottom border-primary">
                        <i class="fas fa-boxes"></i> تفاصيل الأصناف المطلوبة
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered align-middle">
                            <thead class="table-primary">
                                <tr>
                                    <th class="text-center" style="width: 5%;">#</th>
                                    <th class="text-center">اسم الصنف</th>
                                    <th class="text-center">الباركود</th>
                                    <th class="text-center" style="width: 20%;">الكمية المطلوبة</th>
                                    <th class="text-center" style="width: 25%;">الرصيد في مخزن
                                        {{ $request->fromWarehouse->name }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($request->products as $index => $item)
                                    <tr>
                                        <td class="text-center">{{ $index + 1 }}</td>
                                        <td>
                                            <i class="fas fa-cube text-muted me-2"></i>
                                            {{ $item->product->name ?? 'غير متوفر' }}
                                        </td>
                                        <td>
                                            <i class="fas fa-barcode text-muted me-2"></i>
                                            {{ !empty($item->product->barcodes) ? implode(' - ', $item->product->barcodes) : 'غير محدد' }}
                                        </td>

                                        <td class="text-center fw-bold text-danger">{{ floatval($item->quantity) }}</td>
                                        @php
                                            $stock = \App\Models\WarehouseProductStock::where(
                                                'warehouse_id',
                                                $request->from_warehouse_id,
                                            )
                                                ->where('product_id', $item->product_id)
                                                ->first();
                                            $balance = $stock ? $stock->stock : 0;
                                        @endphp
                                        <td class="text-center fw-bold text-success">{{ $balance }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">لا توجد أصناف مرتبطة بهذا
                                            الطلب</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- أزرار الإجراءات -->
                <div class="d-flex flex-wrap gap-2 justify-content-start">
                    @if ($request->status == 'pending' && auth()->user()->warehouses->pluck('id')->contains($request->from_warehouse_id))
                        <form action="{{ route('transfer-requests.approve', $request->id) }}" method="POST"
                            class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm px-4"
                                onclick="return confirm('هل أنت متأكد من الموافقة على هذا الطلب؟')">
                                <i class="fas fa-check-circle"></i> الموافقة على الطلب
                            </button>
                        </form>
                    @endif

                    @if ($request->status == 'pending' && auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id))
                        <a href="{{ route('transfer-requests.edit', $request->id) }}" class="btn btn-warning btn-sm px-4">
                            <i class="fas fa-edit"></i> تعديل الطلب
                        </a>
                        <!-- زر الحذف -->
                        <form action="{{ route('transfer-requests.destroy', $request->id) }}" method="POST"
                            class="d-inline"
                            onsubmit="return confirm('هل أنت متأكد من حذف هذا الطلب؟ لن يمكن التراجع بعد الحذف.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm px-4">
                                <i class="fas fa-trash-alt"></i> حذف الطلب
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('transfer-requests.index') }}" class="btn btn-secondary btn-sm px-4">
                        <i class="fas fa-arrow-left"></i> رجوع إلى القائمة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- نموذج الطباعة -->
    <div id="printTemplate" style="display: none;">
        <div class="print-header text-center mb-3" style="margin-top: 0; padding-top: 0;">
            <div class="company-logo" style="margin-bottom: 5px;">
                <!-- ضع هنا مسار اللوجو الخاص بالشركة -->
                <img src="{{ asset('img/logoo.png') }}" alt="شعار الشركة" style="max-width: 80px; height: auto;">
            </div>
            <h1 class="company-name" style="font-size: 20px; font-weight: bold; margin: 5px 0;">
                {{ config('app.company_name', 'اسم الشركة') }}
            </h1>
            <h2 class="document-title"
                style="font-size: 18px; color: #333; border-bottom: 2px solid #007bff; padding-bottom: 8px; margin-bottom: 15px;">
                إذن تحويل مخزني
            </h2>
        </div>

        <div class="print-info mb-3">
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 15px;">
                <tr>
                    <td style="width: 50%; padding: 6px; border: 1px solid #ddd;">
                        <strong>رقم الطلب:</strong> {{ $request->request_number }}
                    </td>
                    <td style="width: 50%; padding: 6px; border: 1px solid #ddd;">
                        <strong>تاريخ الإنشاء:</strong> {{ $request->created_at->format('Y-m-d') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 6px; border: 1px solid #ddd;">
                        <strong>من مخزن:</strong> {{ $request->fromWarehouse->name ?? 'غير متوفر' }}
                    </td>
                    <td style="padding: 6px; border: 1px solid #ddd;">
                        <strong>إلى مخزن:</strong> {{ $request->toWarehouse->name ?? 'غير متوفر' }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 6px; border: 1px solid #ddd;" colspan="2">
                        <strong>الحالة:</strong>
                        @if ($request->status == 'pending')
                            في انتظار الموافقة
                        @else
                            تمت الموافقة
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <div class="print-products">
            <h3
                style="font-size: 16px; margin-bottom: 12px; background: #f8f9fa; padding: 8px; border-right: 4px solid #007bff;">
                الأصناف المطلوبة
            </h3>
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #ddd;">
                <thead style="background: #007bff; color: white;">
                    <tr>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: center;">#</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: right;">اسم الصنف</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: right;">الباركود</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: center;">الكمية المطلوبة</th>
                        <th style="padding: 10px; border: 1px solid #ddd; text-align: center;">الرصيد المتاح</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($request->products as $index => $item)
                        @php
                            $stock = \App\Models\WarehouseProductStock::where(
                                'warehouse_id',
                                $request->from_warehouse_id,
                            )
                                ->where('product_id', $item->product_id)
                                ->first();
                            $balance = $stock ? $stock->stock : 0;
                        @endphp
                        <tr>
                            <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">{{ $index + 1 }}</td>
                            <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">
                                {{ $item->product->name ?? 'غير متوفر' }}</td>
                            
                            <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">
                                 {{ !empty($item->product->barcodes) ? implode(' - ', $item->product->barcodes) : 'غير محدد' }}</td>
                            <td
                                style="padding: 8px; border: 1px solid #ddd; text-align: center; font-weight: bold; color: #dc3545;">
                                {{ floatval($item->quantity) }}</td>
                            <td
                                style="padding: 8px; border: 1px solid #ddd; text-align: center; font-weight: bold; color: #28a745;">
                                {{ $balance }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="print-footer" style="margin-top: 25px;">
            <div style="text-align: center; margin-top: 20px; font-size: 11px; color: #666;">
                <p>تم الطباعة في: {{ now()->format('Y-m-d H:i') }}</p>
            </div>
        </div>
    </div>

    <style>
        .bg-gradient-primary {
            background: linear-gradient(135deg, #007bff, #0056b3);
        }

        .table-primary th {
            color: #000;
        }

        @media print {
            @page {
                margin: 5mm;
            }

            body * {
                visibility: hidden;
            }

            #printTemplate,
            #printTemplate * {
                visibility: visible;
            }

            #printTemplate {
                left: 0;
                top: 0;
                width: 100%;
                padding: 10px;
                background: white;
                margin: 0;
            }

            .print-header {
                margin-bottom: 15px;
                padding-top: 0;
                margin-top: 0;
            }

            .company-logo img {
                max-width: 70px !important;
                margin-bottom: 0;
            }

            .company-name {
                font-size: 18px !important;
                margin: 3px 0 !important;
            }

            .document-title {
                font-size: 16px !important;
                margin-bottom: 10px !important;
            }

            table {
                page-break-inside: auto;
            }

            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
        }
    </style>

    <script>
        function printTransferRequest() {
            var printContent = document.getElementById('printTemplate').innerHTML;
            var originalContent = document.body.innerHTML;

            document.body.innerHTML = printContent;
            window.print();
            document.body.innerHTML = originalContent;
            window.location.reload();
        }

        // بديل أكثر أماناً باستخدام نافذة جديدة
        function printTransferRequestSafe() {
            var printContent = document.getElementById('printTemplate').innerHTML;
            var printWindow = window.open('', '_blank', 'width=800,height=600');

            printWindow.document.write(`
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <title>طباعة إذن التحويل</title>
            <style>
                body {
                    font-family: 'Arial', 'Segoe UI', sans-serif;
                    margin: 0;
                    padding: 0;
                    line-height: 1.4;
                    color: #333;
                }
                .print-header {
                    text-align: center;
                    margin-bottom: 15px;
                    padding-top: 0;
                    margin-top: 0;
                }
                .company-logo {
                    margin: 0;
    padding: 0;
    display: block;
                }
                .company-logo img {
                    max-width: 70px;
                    height: auto;
                    margin: 0;
                    padding: 0;
                    margin-bottom: 0;
                }
                .company-name {
                    font-size: 18px;
                    font-weight: bold;
                    margin: 3px 0;
                }
                .document-title {
                    font-size: 16px;
                    color: #333;
                    border-bottom: 2px solid #007bff;
                    padding-bottom: 6px;
                    margin-bottom: 10px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin: 8px 0;
                }
                th, td {
                    padding: 8px;
                    border: 1px solid #ddd;
                    text-align: center;
                }
                th {
                    background: #007bff;
                    color: white;
                }
                
                @media print {
                    @page {
                        margin: 5mm;
                    }
                    body { 
                        margin: 0; 
                        padding: 0;
                    }
                    .print-header { 
                        margin-bottom: 10px; 
                        margin-top: 0;
                    }
                }
            </style>
        </head>
        <body>
            ${printContent}
        </body>
        </html>
    `);

            printWindow.document.close();
            printWindow.focus();

            setTimeout(function() {
                printWindow.print();
                printWindow.close();
            }, 500);
        }
    </script>
@endsection
