@extends('layouts.app')

@section('title', 'قائمة التلفيات')

@section('content')
    <div class="container">
        <div class="card shadow-sm">
            <div class="alert text-white text-center fw-bold bg-dark mb-0">
                <h4 class="mb-0">📋 قائمة التلفيات</h4>
            </div>
            <div class="card-body" id="container">
                @include('partials.alerts')

                <div class="mb-3">
                    @can('damaged_items.create')
                        <a href="{{ route('damaged_items.create') }}" class="btn btn-success">➕ إضافة تلفيات جديدة</a>
                    @endcan
                    <a href="{{ route('damaged_items.report') }}" class="btn btn-primary">📊 تقرير التلفيات</a>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover text-center DataTable">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">المخزن</th>
                                <th class="text-center">المنتج</th>
                                <th class="text-center">الكمية</th>
                                <th class="text-center">سبب التلف</th>
                                <th class="text-center">تاريخ التلف</th>
                                <th class="text-center">القيمة (دينار)</th>
                                <th class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($damagedItems as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $item->warehouse->name ?? 'غير محدد' }}</td>
                                    <td>{{ $item->product->name ?? 'غير محدد' }}</td>
                                    <td>{{ floatval($item->quantity) }}</td>
                                    <td>{{ $item->damage_reason }}</td>
                                    <td>{{ $item->damage_date }}</td>
                                    <td>{{ number_format($item->total_cost, 2) }}</td>
                                    <td>
                                        @can('damaged_items.update')
                                            <a href="{{ route('damaged_items.edit', $item->id) }}"
                                                class="btn btn-warning btn-sm"
                                                style="font-size: 0.75rem; padding: 0.4rem 0.6rem;">✏️ تعديل</a>
                                        @endcan
                                        @can('damaged_items.update')
                                            <form action="{{ route('damaged_items.destroy', $item->id) }}" method="POST"
                                                style="display:inline;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm"
                                                    style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                    onclick="return confirm('هل أنت متأكد من الحذف؟')">🗑️ حذف</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- تضمين مكتبات DataTables -->
    <link href="https://cdn.datatables.net/1.10.24/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://cdn.datatables.net/1.10.24/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.24/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.DataTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Arabic.json'
                },
                pageLength: 10,
                ordering: true,
                searching: true,
                responsive: true
            });
        });
    </script>

    <style>
        .table-success thead {
            background-color: #28a745;
            color: white;
        }

        .btn {
            border-radius: 5px;
            transition: all 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .card {
            EDIT_TABLE_HEAD
        }
    </style>
@endsection
