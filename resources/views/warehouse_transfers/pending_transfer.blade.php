@extends('layouts.app')

<style>
    .status-pending {
        background-color: #fff3cd;
        color: #856404;
    }

    .status-in_transit {
        background-color: #cce5ff;
        color: #004085;
    }

    .status-completed {
        background-color: #d4edda;
        color: #155724;
    }

    .table th,
    .table td {
        text-align: center;
        vertical-align: middle;
    }
    
    .btn-action {
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    
    .modal-confirm {
        border-radius: 10px;
    }
    
    .modal-confirm .modal-header {
        background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
        color: white;
        border-radius: 10px 10px 0 0;
    }
    
    .modal-confirm .modal-icon {
        font-size: 4rem;
        margin-bottom: 20px;
    }
    
    .modal-confirm .btn-confirm {
        padding: 10px 30px;
        font-weight: bold;
        transition: all 0.3s;
    }
    
    .modal-confirm .btn-confirm:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
</style>

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-6 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-gradient" style="background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);">
                    <h4 class="mb-0"><i class="fas fa-exchange-alt me-2"></i> إدارة إذون النقل بين المخازن</h4>
                </div>
                <div class="card-body" id="container">

                    <div class="alert text-white text-center fw-bold bg-primary">
                        <h4 class="mb-0"><i class="fas fa-clock me-2"></i> أذون التحويل المعلقة</h4>
                    </div>

                    @include('partials.alerts')

                    <table id="transfersTable" class="table table-bordered table-striped DataTable">
                        <thead class="table-success">
                            <tr>
                                <th class="text-center">#</th>
                                <th class="text-center">رقم الإذن</th>
                                <th class="text-center">المخزن المصدر</th>
                                <th class="text-center">المخزن المستلم</th>
                                <th class="text-center">تاريخ الإنشاء</th>
                                <th class="text-center">تاريخ الخروج</th>
                                <th class="text-center">تاريخ الاستلام</th>
                                <th class="text-center">التفاصيل</th>
                                <th class="text-center">الحالة</th>
                                <th class="text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transfers as $transfer)
                                <tr class="status-{{ $transfer->status }}">
                                    <td>{{ $loop->iteration }}</td>
                                    <td><strong>{{ $transfer->invoice_number }}</strong></td>
                                    <td><i class="fas fa-warehouse text-primary me-1"></i> {{ $transfer->fromWarehouse->name ?? 'غير محدد' }}</td>
                                    <td><i class="fas fa-warehouse text-success me-1"></i> {{ $transfer->toWarehouse->name ?? 'غير محدد' }}</td>
                                    <td><i class="far fa-calendar-plus me-1"></i> {{ $transfer->created_at->format('Y-m-d h:i A') }}</td>
                                    <td>
                                        @if($transfer->dispatched_at)
                                            <i class="fas fa-truck-loading me-1"></i> {{ $transfer->dispatched_at }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($transfer->received_at)
                                            <i class="fas fa-check-circle me-1 text-success"></i> {{ $transfer->received_at }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('warehouse_transfers.show', $transfer->id) }}"
                                            class="btn btn-info btn-sm btn-action">
                                            <i class="fas fa-eye"></i> عرض التفاصيل
                                        </a>
                                    </td>
                                    <td>
                                        @if ($transfer->status == 'pending')
                                            <span class="badge bg-warning text-dark d-flex align-items-center justify-content-center gap-1"
                                                style="font-size: 1rem; padding: 8px 12px;">
                                                <i class="fas fa-clock"></i> معلقة
                                            </span>
                                        @elseif ($transfer->status == 'in_transit')
                                            <span class="badge bg-info text-white d-flex align-items-center justify-content-center gap-1"
                                                style="font-size: 1rem; padding: 8px 12px;">
                                                <i class="fas fa-truck-moving"></i> في الطريق
                                            </span>
                                        @else
                                            <span class="badge bg-success text-white d-flex align-items-center justify-content-center gap-1"
                                                style="font-size: 1rem; padding: 8px 12px;">
                                                <i class="fas fa-check-circle"></i> تم النقل
                                            </span>
                                        @endif
                                    </td>

                                    <td>
                                        @php
                                            $user = auth()->user();
                                        @endphp

                                        @can('warehouse_transfers.create')
                                            @if ($transfer->status == 'pending')
                                                <button type="button" class="btn btn-sm btn-primary btn-action" 
                                                    data-bs-toggle="modal" data-bs-target="#dispatchModal{{ $transfer->id }}">
                                                    <i class="fas fa-truck-loading"></i> تسجيل خروج الإذن
                                                </button>
                                            @elseif ($transfer->status == 'in_transit')
                                                <button type="button" class="btn btn-sm btn-success btn-action"
                                                    data-bs-toggle="modal" data-bs-target="#receiveModal{{ $transfer->id }}">
                                                    <i class="fas fa-check-circle"></i> تسجيل وصول الإذن
                                                </button>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>

                                <!-- Modal for Dispatch Confirmation -->
                                <div class="modal fade" id="dispatchModal{{ $transfer->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-confirm">
                                        <div class="modal-content">
                                            <div class="modal-header border-0">
                                                <h5 class="modal-title w-100 text-center">
                                                    <i class="fas fa-truck-loading me-2"></i>تأكيد خروج الإذن
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-center py-4">
                                                <div class="modal-icon text-primary">
                                                    <i class="fas fa-question-circle"></i>
                                                </div>
                                                <h4 class="mb-3">هل أنت متأكد من خروج إذن التحويل؟</h4>
                                                <div class="alert alert-info text-start">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <i class="fas fa-info-circle me-2"></i>
                                                        <strong>تفاصيل الإذن:</strong>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <small><strong>رقم الإذن:</strong> {{ $transfer->invoice_number }}</small>
                                                        </div>
                                                        <div class="col-6">
                                                            <small><strong>من:</strong> {{ $transfer->fromWarehouse->name ?? 'غير محدد' }}</small>
                                                        </div>
                                                        <div class="col-6 mt-1">
                                                            <small><strong>إلى:</strong> {{ $transfer->toWarehouse->name ?? 'غير محدد' }}</small>
                                                        </div>
                                                        <div class="col-6 mt-1">
                                                            <small><strong>السائق:</strong> {{ $transfer->driver_name }}</small>
                                                        </div>
                                                    </div>
                                                </div>
                                                <p class="text-muted">سيتم تسجيل خروج إذن التحويل رقم <strong>{{ $transfer->invoice_number }}</strong> من المخزن المصدر.</p>
                                            </div>
                                            <div class="modal-footer border-0 justify-content-center">
                                                <form action="{{ route('warehouse_transfers.dispatch', $transfer->id) }}" method="POST" class="w-100">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="row g-2">
                                                        <div class="col-4">
                                                            <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">
                                                                <i class="fas fa-times me-1"></i> إلغاء
                                                            </button>
                                                        </div>
                                                        <div class="col-8">
                                                            <button type="submit" class="btn btn-primary w-200 btn-confirm">
                                                                <i class="fas fa-check me-1"></i>تسجيل الخروج
                                                            </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal for Receive Confirmation -->
                                <div class="modal fade" id="receiveModal{{ $transfer->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered modal-confirm">
                                        <div class="modal-content">
                                            <div class="modal-header border-0" style="background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);">
                                                <h5 class="modal-title w-100 text-center">
                                                    <i class="fas fa-check-circle me-2"></i>تأكيد وصول الإذن
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-center py-4">
                                                <div class="modal-icon text-success">
                                                    <i class="fas fa-truck"></i>
                                                </div>
                                                <h4 class="mb-3">هل أنت متأكد من وصول إذن التحويل؟</h4>
                                                <div class="alert alert-success text-start">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <i class="fas fa-check-circle me-2"></i>
                                                        <strong>تفاصيل الإذن:</strong>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <small><strong>رقم الإذن:</strong> {{ $transfer->invoice_number }}</small>
                                                        </div>
                                                        <div class="col-6">
                                                            <small><strong>من:</strong> {{ $transfer->fromWarehouse->name ?? 'غير محدد' }}</small>
                                                        </div>
                                                        <div class="col-6 mt-1">
                                                            <small><strong>إلى:</strong> {{ $transfer->toWarehouse->name ?? 'غير محدد' }}</small>
                                                        </div>
                                                        <div class="col-6 mt-1">
                                                            <small><strong>السائق:</strong> {{ $transfer->driver_name }}</small>
                                                        </div>
                                                    </div>
                                                </div>
                                                <p class="text-muted">سيتم تسجيل وصول إذن التحويل رقم <strong>{{ $transfer->invoice_number }}</strong> إلى المخزن المستلم.</p>
                                            </div>
                                            <div class="modal-footer border-0 justify-content-center">
                                                <form action="{{ route('warehouse_transfers.receive', $transfer->id) }}" method="POST" class="w-100">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="row g-2">
                                                        <div class="col-4">
                                                            <button type="button" class="btn btn-secondary w-100" data-bs-dismiss="modal">
                                                                <i class="fas fa-times me-1"></i> إلغاء
                                                            </button>
                                                        </div>
                                                        <div class="col-8">
                                                            <button type="submit" class="btn btn-success w-230 btn-confirm">
                                                                <i class="fas fa-check me-1"></i>تسجيل الوصول
                                                            </button>
                                                        </div>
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

    @push('scripts')
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#transfersTable').DataTable({
                order: [],
                language: { 
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/ar.json',
                    searchPlaceholder: "🔍 ابحث في إذون التحويل..."
                },
                pageLength: 10,
                responsive: true,
                dom: '<"row"<"col-md-6"l><"col-md-6"f>>rt<"row"<"col-md-6"i><"col-md-6"p>>',
                initComplete: function() {
                    $('.dataTables_filter input').addClass('form-control');
                    $('.dataTables_length select').addClass('form-select');
                }
            });
            
            // إضافة تأثير عند فتح المودال
            $('.modal').on('show.bs.modal', function() {
                $(this).find('.modal-content').addClass('animate__animated animate__fadeInDown');
            });
            
            // إضافة تأثير عند إغلاق المودال
            $('.modal').on('hide.bs.modal', function() {
                $(this).find('.modal-content').removeClass('animate__animated animate__fadeInDown');
            });
        });
    </script>
    @endpush
@endsection