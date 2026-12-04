@extends('layouts.app')

@section('title', 'طلبات التحويل بين المخازن')

@section('content')
<div class="container">
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white text-center">
            <h4 class="mb-0">📥 طلبات التحويل بين المخازن</h4>
        </div>
        <div class="card-body" id="container">
           @can('transfer_requests.create')
                <a href="{{ route('transfer-requests.create') }}" class="btn btn-success mb-3">
                    <i class="fas fa-plus"></i> إنشاء طلب تحويل جديد
                </a>
          @endcan

            @if($requests->isEmpty())
                <div class="alert alert-info text-center">
                    لا توجد طلبات تحويل.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover text-center DataTable">
                        <thead class="table-primary">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">رقم الطلب</th>
                                <th class="text-center">من مخزن</th>
                                <th class="text-center">إلى مخزن</th>
                                <th class="text-center">التاريخ</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($requests as $request)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $request->request_number }}</td>
                                    <td>{{ $request->fromWarehouse->name }}</td>
                                    <td>{{ $request->toWarehouse->name }}</td>
                                    <td>{{ $request->request_date }}</td>
                                    <td>
                                        @if($request->status === 'pending')
                                            <span class="badge bg-warning text-dark">في انتظار الموافقة</span>
                                        @else
                                            <span class="badge bg-success text-white">تمت الموافقة</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('transfer-requests.show', $request->id) }}" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i> 
                                        </a>

                                        {{-- زر التعديل: يظهر فقط إذا كنت المرسِل والحالة pending --}}
                                        @if($request->status === 'pending' && auth()->user()->warehouses->pluck('id')->contains($request->to_warehouse_id))
                                            <a href="{{ route('transfer-requests.edit', $request->id) }}" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i> 
                                            </a>
                                        @endif

                                        
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection