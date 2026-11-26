@extends('layouts.app')

@section('title', 'إدارة متطلبات المشروع')

@section('content')
    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm">
                    <div class="alert text-white text-center fw-bold bg-dark mb-0">
                        <h4 class="mb-0">📋 إدارة متطلبات المشروع</h4>
                    </div>
                    <div class="card-body" id="container">
                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label><b>فلترة حسب المخزن:</b></label>
                                <select id="warehouse_filter" class="form-control select2">
                                    <option value="">جميع المخازن</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                            {{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                             @php
                                    $user = auth()->user();
                                @endphp

                                @if ($user->can('منظومة') || $user->can('مدير المشروع'))
                                <div class="col-md-4 text-end">
                                    <a href="{{ route('project_requirements.create') }}" class="btn btn-primary mt-4">➕ إضافة
                                        متطلب جديد</a>
                                </div>
                            @endif
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover text-center">
                                <thead class="table-success">
                                    <tr>
                                        <th>#</th>
                                        <th>المخزن</th>
                                        <th>وحدة المشروع</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($formattedRequirements as $index => $req)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $req['warehouse_name'] }}</td>
                                            <td>{{ $req['project_unit_name'] ?? '___' }}</td>
                                            <td>
                                                <a href="{{ route('project_requirements.showItems', [$req['warehouse_id'], $req['project_unit_id'] ?: 'null']) }}"
                                                    class="btn btn-primary btn-sm">👁️ عرض الأصناف</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .card {
            border-radius: 10px;
            overflow: hidden;
        }

        .btn {
            border-radius: 5px;
            transition: all 0.2s ease;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .table-hover tbody tr:hover {
            background-color: #f1f3f5;
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: 'اختر',
                allowClear: true,
                dir: 'rtl'
            });

            $('#warehouse_filter').on('change', function() {
                let warehouseId = $('#warehouse_filter').val();
                window.location.href = "{{ route('project_requirements.index') }}?warehouse_id=" +
                    warehouseId;
            });
        });
    </script>
@endsection
