@extends('layouts.app')

@section('title', 'تعديل متطلب المشروع')

@section('content')
<div class="container">
    <form action="{{ route('project_requirements.update', $requirement->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="col-lg-12 col-md-6 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark mb-0">
                    <h4 class="mb-0">✏️ تعديل متطلب المشروع</h4>
                </div>
                <div class="card-body" id="container">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    <div class="row">
                        <div class="col-md-6">
                            <label><b>المخزن:</b></label>
                            <select name="warehouse_id" id="warehouse_id" class="form-control select2" required>
                                <option value="">اختر المخزن</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ $requirement->warehouse_id == $warehouse->id ? 'selected' : '' }}>{{ $warehouse->name }}</option>
                                @endforeach
                            </select>
                            @error('warehouse_id')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label><b>وحدة المشروع:</b></label>
                            <select name="project_unit_id" id="project_unit_id" class="form-control select2">
                                <option value="">اختر وحدة المشروع (اختياري)</option>
                                @foreach ($projectUnits as $unit)
                                    <option value="{{ $unit->id }}" {{ $requirement->project_unit_id == $unit->id ? 'selected' : '' }}>{{ $unit->unit_name }}</option>
                                @endforeach
                            </select>
                            @error('project_unit_id')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <label><b>الصنف:</b></label>
                            <select name="product_id" id="product_id" class="form-control select2" required>
                                <option value="">اختر الصنف</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" {{ $requirement->product_id == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                                @endforeach
                            </select>
                            @error('product_id')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label><b>الكمية المطلوبة:</b></label>
                            <input type="number" name="required_quantity" id="required_quantity" class="form-control" value="{{ $requirement->required_quantity }}" required min="0.01" step="0.01">
                            @error('required_quantity')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-3">
                        
                         @php
                                    $user = auth()->user();
                                @endphp

                                @if ($user->can('منظومة') || $user->can('مدير المشروع'))
                        <button type="submit" class="btn btn-success">✅ حفظ التعديلات</button>
                        
                        @endif
                        <a href="{{ route('project_requirements.index') }}" class="btn btn-secondary">⬅️ العودة</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<style>
    .select2-container--default .select2-selection--single {
        height: 38px;
        line-height: 38px;
        padding: 0 10px;
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
        font-size: 0.9rem;
        text-align: right;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px;
        color: #495057;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 38px;
        left: 10px;
        right: auto;
    }

    .select2-container {
        width: 100% !important;
    }

    .select2-dropdown {
        z-index: 1055 !important;
        border: 1px solid #ced4da;
        text-align: right;
        direction: rtl;
    }

    .form-control {
        font-size: 0.9rem;
        text-align: left;
        direction: ltr;
    }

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
</style>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%',
            placeholder: 'اختر',
            allowClear: true,
            dir: 'rtl'
        });
    });
</script>
@endsection