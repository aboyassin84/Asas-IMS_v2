@extends('layouts.app')

@section('title', 'المخازن')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-10 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📂 إدارة المخازن ( المشاريـع )</h4>
                </div>
                <div class="card-body" id="container">

                    {{-- رسائل النجاح والخطأ --}}

                    @include('partials.alerts')

                    @can('إضافة')
                        <!-- زر إضافة مخزن جديد -->
                        @can('منظومة')
                            <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addWarehouseModal">
                                ➕ إضافة مخزن جديد
                            </button>
                        @endcan
                    @endcan

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <a href="{{ route('project_units.index') }}" class="btn btn-info w-100">
                                📋 إدارة وحدات المشروع
                            </a>
                        </div>
                        @can('مدير المخزن')
                            <div class="col-md-6">
                                <a href="{{ route('user_warehouses.index') }}" class="btn btn-info w-100">
                                    📋 تحديد مستخدمين المخازن
                                </a>
                            </div>
                        @endcan
                    </div>

                    <!-- جدول عرض المخازن -->
                    <div class="table-responsive">
                        <table id="" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">اسم المخزن</th>
                                    <th class="text-center">الوصف</th>
                                    <th class="text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($warehouses as $warehouse)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $warehouse->name }}</td>
                                        <td>{{ $warehouse->description }}</td>
                                        <td>
                                            @can('تعديل')
                                                <button class="btn btn-warning btn-sm"
                                                    style="font-size: 0.75rem; padding: 0.35rem 0.6rem;" data-bs-toggle="modal"
                                                    data-bs-target="#editWarehouseModal{{ $warehouse->id }}">
                                                    ✏ تعديل
                                                </button>
                                            @endcan
                                            @can('حذف')
                                                <form action="{{ route('warehouses.destroy', $warehouse->id) }}" method="POST"
                                                    class="d-inline delete-category-form">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm"
                                                        style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                        onclick="return confirm('هل أنت متأكد من حذف الفئة: {{ $warehouse->name }}؟')">
                                                        🗑 حذف
                                                    </button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>

                                    <!-- مودال تعديل المخزن -->
                                    <div class="modal fade" id="editWarehouseModal{{ $warehouse->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">✏ تعديل المخزن</h5>
                                                    <button type="button" class="btn-close"
                                                        data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form action="{{ route('warehouses.update', $warehouse->id) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="mb-3">
                                                            <label class="form-label">اسم المخزن</label>
                                                            <input type="text" name="name" class="form-control"
                                                                value="{{ $warehouse->name }}" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">الوصف</label>
                                                            <textarea name="description" class="form-control">{{ $warehouse->description }}</textarea>
                                                        </div>
                                                        <div class="d-flex justify-content-between">
                                                            <button type="submit" class="btn btn-success w-50">💾
                                                                حفظ</button>
                                                            <button type="button" class="btn btn-secondary w-50"
                                                                data-bs-dismiss="modal">❌ إغلاق</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- مودال إضافة مخزن جديد -->
    <div class="modal fade" id="addWarehouseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">➕ إضافة مخزن جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('warehouses.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">اسم المخزن</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea name="description" class="form-control"></textarea>
                        </div>
                        <div class="d-flex justify-content-between">
                            @can('إضافة')
                                <button type="submit" class="btn btn-primary w-50">✅ إضافة</button>
                            @endcan
                            <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌
                                إغلاق</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
