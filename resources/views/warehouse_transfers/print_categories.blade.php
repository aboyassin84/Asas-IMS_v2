<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقرير التحويل بين المخازن - {{ config('app.name') }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            size: A4 portrait;
            margin: 8mm 8mm;
        }

        @media print {
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-after: always;
            }
        }

        body {
            font-family: 'Segoe UI', 'Tahoma', 'Arial', sans-serif;
            background: #ffffff;
            color: #2c3e50;
            padding: 8px;
            direction: rtl;
        }

        /* ===== Header ===== */
        .print-header {
            text-align: center;
            padding: 15px 20px 12px 20px;
            border-bottom: 4px solid #2c3e50;
            margin-bottom: 18px;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: 12px;
        }

        .print-header .logo-container {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 18px;
            flex-wrap: wrap;
        }

        .print-header .logo {
            max-height: 60px;
            width: auto;
        }

        .print-header .company-name {
            font-size: 22px;
            font-weight: 700;
            color: #1a1a2e;
            letter-spacing: 1px;
        }

        .print-header .company-name span {
            color: #667eea;
        }

        .print-header .report-title {
            font-size: 18px;
            font-weight: 600;
            margin-top: 6px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: inline-block;
            padding: 5px 30px;
            border-radius: 30px;
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

      

        /* ===== User Info ===== */
        .user-info {
            text-align: left;
            font-size: 13px;
            color: #495057;
            margin-bottom: 15px;
            padding: 6px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            border-right: 4px solid #667eea;
        }

        .user-info strong {
            color: #2c3e50;
        }

        .user-info .highlight {
            color: #667eea;
            font-weight: 700;
        }

        /* ===== Statistics Cards ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 10px;
            padding: 12px 8px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border: 1px solid #e9ecef;
        }

        .stat-card .stat-icon {
            font-size: 20px;
            margin-bottom: 2px;
        }

        .stat-card .stat-label {
            font-size: 10px;
            color: #6c757d;
            font-weight: 500;
            margin-bottom: 3px;
        }

        .stat-card .stat-value {
            font-size: 18px;
            font-weight: 700;
        }

        /* Colors for stat cards */
        .stat-card.primary { border-top: 4px solid #667eea; }
        .stat-card.success { border-top: 4px solid #28a745; }
        .stat-card.info { border-top: 4px solid #17a2b8; }
        .stat-card.danger { border-top: 4px solid #dc3545; }
        .stat-card.warning { border-top: 4px solid #ffc107; }
        .stat-card.purple { border-top: 4px solid #6f42c1; }

        .stat-card .text-primary { color: #667eea; }
        .stat-card .text-success { color: #28a745; }
        .stat-card .text-info { color: #17a2b8; }
        .stat-card .text-danger { color: #dc3545; }
        .stat-card .text-warning { color: #d39e00; }
        .stat-card .text-purple { color: #6f42c1; }

        /* ===== Special Total Cost Card ===== */
        .stat-card.total-cost {
            background: linear-gradient(135deg, #dc3545 0%, #c0392b 100%);
            border-top: 4px solid #a93226;
            border-radius: 10px;
            padding: 12px 8px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
            border: none;
        }

        .stat-card.total-cost .stat-label {
            color: rgba(255,255,255,0.8);
            font-size: 11px;
        }

        .stat-card.total-cost .stat-value {
            color: #ffffff;
            font-size: 22px;
            font-weight: 800;
            text-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .stat-card.total-cost .stat-icon {
            color: rgba(255,255,255,0.9);
        }

        /* ===== Warehouse Stats ===== */
        .warehouse-stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-bottom: 15px;
            padding: 10px 16px;
            background: #f8f9fa;
            border-radius: 10px;
            border: 1px dashed #dee2e6;
            flex-wrap: wrap;
        }

        .warehouse-stats .ws-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
        }

        .warehouse-stats .ws-item .ws-icon {
            font-size: 16px;
        }

        .warehouse-stats .ws-item .ws-label {
            color: #6c757d;
        }

        .warehouse-stats .ws-item .ws-value {
            font-weight: 700;
            color: #2c3e50;
            background: white;
            padding: 2px 12px;
            border-radius: 15px;
            border: 1px solid #dee2e6;
        }

        /* ===== Table ===== */
        .table-container {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.04);
            border: 1px solid #e9ecef;
            margin-bottom: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        table thead {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
        }

        table thead th {
            padding: 10px 10px;
            text-align: center;
            font-weight: 600;
            font-size: 12px;
            letter-spacing: 0.3px;
            border: 1px solid #2c3e50;
        }

        table tbody td {
            padding: 8px 10px;
            text-align: center;
            border: 1px solid #dee2e6;
            font-size: 12px;
        }

        table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        table tbody tr:hover {
            background-color: #e9ecef;
        }

        /* ===== Table Footer Total ===== */
        table tfoot {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-weight: 700;
        }

        table tfoot td {
            padding: 10px 10px;
            border: 1px solid #dee2e6;
            text-align: center;
            font-size: 13px;
        }

        table tfoot .total-cost-value {
            color: #dc3545;
            font-size: 16px;
            font-weight: 800;
            background: rgba(220, 53, 69, 0.1);
            border-radius: 6px;
            padding: 4px 12px;
            display: inline-block;
        }

        /* ===== Badges ===== */
        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }

        .badge-primary { background: #667eea; color: white; }
        .badge-success { background: #28a745; color: white; }
        .badge-info { background: #17a2b8; color: white; }
        .badge-warning { background: #ffc107; color: #212529; }
        .badge-danger { background: #dc3545; color: white; }

        /* ===== Footer ===== */
        .print-footer {
            margin-top: 15px;
            text-align: center;
            font-size: 11px;
            color: #6c757d;
            border-top: 2px solid #dee2e6;
            padding-top: 12px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 12px 16px;
        }

        .print-footer .footer-grid {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .print-footer .footer-grid span {
            color: #2c3e50;
        }

        .print-footer .footer-grid strong {
            color: #2c3e50;
        }

        .print-footer .footer-by {
            margin-top: 5px;
            font-size: 12px;
            color: #667eea;
            font-weight: 600;
        }

        .print-footer .footer-by i {
            font-style: normal;
        }

        /* ===== No Data ===== */
        .no-data {
            text-align: center;
            padding: 30px 20px;
            color: #6c757d;
        }
        .no-data i {
            font-size: 40px;
            display: block;
            margin-bottom: 10px;
            opacity: 0.4;
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .warehouse-stats {
                flex-wrap: wrap;
                gap: 10px;
            }
            .print-header .company-name {
                font-size: 18px;
            }
            .print-header .report-title {
                font-size: 15px;
                padding: 4px 18px;
            }
            table {
                font-size: 10px;
            }
            table thead th,
            table tbody td {
                padding: 5px 6px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 6px;
            }
            .stat-card .stat-value {
                font-size: 14px;
            }
            .stat-card.total-cost .stat-value {
                font-size: 17px;
            }
        }

        /* ===== Print Button ===== */
        .print-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
        }
        .print-btn:hover {
            transform: scale(1.05);
        }
        .close-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-right: 10px;
            transition: all 0.3s ease;
        }
        .close-btn:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>

    <!-- ===== HEADER ===== -->
    <div class="print-header">
        <div class="logo-container">
            @if(file_exists(public_path('/img/logoo.png')))
                <img src="{{ asset('/img/logoo.png') }}" alt="شعار الشركة" class="logo">
            @else
                <span style="font-size: 35px;">🏢</span>
            @endif
            <div>
                <div class="company-name">{{ config('app.company_name', 'الشركة') }}</div>
                <div class="report-title">📊 تقرير التحويل بين المخازن</div>
                
            </div>
        </div>
    </div>



    <!-- ===== STATISTICS CARDS ===== -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">📦</div>
            <div class="stat-label">إجمالي الأصناف</div>
            <div class="stat-value text-primary">{{ $statistics['total_items'] }}</div>
        </div>

        <div class="stat-card success">
            <div class="stat-icon">📊</div>
            <div class="stat-label">إجمالي الكميات</div>
            <div class="stat-value text-success">{{ $statistics['total_quantity'] }}</div>
        </div>

        <div class="stat-card info">
            <div class="stat-icon">🔄</div>
            <div class="stat-label">عدد التحويلات</div>
            <div class="stat-value text-info">{{ $statistics['total_transfers'] }}</div>
        </div>

        <!-- ===== إجمالي التكلفة مميز ===== -->
        <div class="stat-card total-cost" style="grid-column: span 1;">
            <div class="stat-icon">💰</div>
            <div class="stat-label">إجمالي التكلفة</div>
            <div class="stat-value">{{ $statistics['total_cost'] }}</div>
            <div style="color: rgba(255,255,255,0.6); font-size: 10px; margin-top: 2px;">د.ل</div>
        </div>

        <div class="stat-card warning">
            <div class="stat-icon">🏭</div>
            <div class="stat-label">مخازن المصدر</div>
            <div class="stat-value text-warning">{{ $statistics['warehouses_from_count'] }}</div>
        </div>

        <div class="stat-card purple">
            <div class="stat-icon">🏢</div>
            <div class="stat-label">مخازن الوجهة</div>
            <div class="stat-value text-purple">{{ $statistics['warehouses_to_count'] }}</div>
        </div>
    </div>

    <!-- ===== WAREHOUSE STATS ===== -->
    <div class="warehouse-stats">
        <div class="ws-item">
            <span class="ws-icon">📅</span>
            <span class="ws-label">فترة التقرير:</span>
            <span class="ws-value">
                {{ \Carbon\Carbon::parse($statistics['date_from'])->format('d/m/Y') }}
                -
                {{ \Carbon\Carbon::parse($statistics['date_to'])->format('d/m/Y') }}
            </span>
        </div>
        <div class="ws-item">
            <span class="ws-icon">📋</span>
            <span class="ws-label">إجمالي الفئات:</span>
            <span class="ws-value">{{ count($result) }}</span>
        </div>
        <div class="ws-item">
            <span class="ws-icon">👤</span>
            <span class="ws-label">بواسطة:</span>
            <span class="ws-value" style="color: #667eea;">محمود جمعة</span>
        </div>
    </div>

    <!-- ===== TABLE ===== -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width: 7%;">#</th>
                    <th style="width: 28%;">اسم الفئة</th>
                    <th style="width: 15%;">عدد الأصناف</th>
                    <th style="width: 17%;">إجمالي الكمية</th>
                    <th style="width: 18%;">إجمالي القيمة</th>
                    <th style="width: 15%;">عدد التحويلات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($result as $item)
                    <tr>
                        <td><strong>{{ $item['index'] }}</strong></td>
                        <td style="text-align: right; padding-right: 15px;">
                            <strong>{{ $item['category_name'] }}</strong>
                        </td>
                        <td>
                            <span class="badge badge-primary">{{ $item['product_count'] }}</span>
                        </td>
                        <td><strong>{{ $item['total_quantity'] }}</strong></td>
                        <td><strong style="color: #28a745;">{{ $item['total_value'] }}</strong></td>
                        <td>
                            <span class="badge badge-info">{{ $item['transfer_count'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="no-data">
                                <i>📭</i>
                                لا توجد بيانات لعرضها
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if(count($result) > 0)
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align: center; font-size: 13px;">
                            <span style="color: #2c3e50;">📊 الإجمالي الكلي</span>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge badge-primary" style="font-size: 12px; padding: 3px 14px;">
                                {{ $statistics['total_items'] }}
                            </span>
                        </td>
                        <td style="text-align: center; font-size: 13px; color: #2c3e50;">
                            {{ $statistics['total_quantity'] }}
                        </td>
                        <td style="text-align: center;">
                            <span class="total-cost-value">
                                {{ $statistics['total_cost'] }}
                            </span>
                            <small style="display: block; color: #6c757d; font-size: 9px;">د.ل</small>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge badge-info" style="font-size: 12px; padding: 3px 14px;">
                                {{ $statistics['total_transfers'] }}
                            </span>
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <!-- ===== FOOTER ===== -->
    <div class="print-footer">
        <div class="footer-grid">
            <span>
                <strong>{{ config('app.name', 'الشركة') }}</strong>
                - منظومة إدارة المخازن والتوريدات
            </span>
            <span>
                📅 {{ now()->format('d/m/Y h:i A') }}
            </span>
        </div>
        <div class="footer-by">
            <i>✍️</i> تم إنشاء هذا التقرير بواسطة: <strong style="color: #667eea;">محمود جمعة</strong>
            <span style="margin-right: 15px; color: #adb5bd; font-weight: 400; font-size: 11px;">
                هذا التقرير آلي وموثق بشكل إلكتروني
            </span>
        </div>
    </div>

    <!-- ===== PRINT BUTTONS ===== -->
    <div style="text-align: center; margin-top: 20px; padding-bottom: 20px;" class="no-print">
        <button onclick="window.print()" class="print-btn">
            🖨️ طباعة التقرير
        </button>
        <button onclick="window.close()" class="close-btn">
            ✖ إغلاق
        </button>
    </div>

    <script>
        // طباعة تلقائية عند التحميل (يمكن تفعيلها بإزالة التعليق)
        // window.onload = function() { 
        //     setTimeout(function() { window.print(); }, 500);
        // }
    </script>

</body>
</html>