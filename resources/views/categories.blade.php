@extends('layouts.app')
@section('title', 'الفئات')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-10 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📂 إدارة الفئات</h4>
                </div>
                <div class="card-body" id="container">

                    {{-- رسائل النجاح والخطأ --}}
                    @include('partials.alerts')

                    {{-- بطاقات الإحصائيات --}}
                    @php
                        $totalCategories = $categories->count();
                        $totalActiveProducts = $categories->sum('active_products_count');
                        $totalInactiveProducts = $categories->sum('inactive_products_count');
                        $totalProducts = $totalActiveProducts + $totalInactiveProducts;
                    @endphp

                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card text-white bg-primary">
                                <div class="card-body text-center">
                                    <h5 class="card-title">📚 إجمالي الفئات</h5>
                                    <h3>{{ $totalCategories }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-success">
                                <div class="card-body text-center">
                                    <h5 class="card-title">✅ الأصناف النشطة</h5>
                                    <h3>{{ $totalActiveProducts }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-danger">
                                <div class="card-body text-center">
                                    <h5 class="card-title">❌ الأصناف غير النشطة</h5>
                                    <h3>{{ $totalInactiveProducts }}</h3>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-info">
                                <div class="card-body text-center">
                                    <h5 class="card-title">📦 إجمالي الأصناف</h5>
                                    <h3>{{ $totalProducts }}</h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    @can('categories.create')
                        <!-- زر إضافة فئة جديدة -->
                        <button class="btn btn-primary mb-3 w-100" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            ➕ إضافة فئة جديدة
                        </button>
                    @endcan

                    <!-- جدول الفئات -->
                    <div class="table-responsive">
                        <table id="categoriesTable" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">اسم الفئة</th>
                                    <th class="text-center">الوصف</th>
                                    <th class="text-center">✅ نشط</th>
                                    <th class="text-center">❌ غير نشط</th>
                                    <th class="text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($categories as $category)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <strong>{{ $category->name }}</strong>
                                            @if($category->products_count > 0)
                                                <br>
                                                <small class="text-muted">📦 {{ $category->products_count }} صنف</small>
                                            @endif
                                        </td>
                                        <td>{{ $category->description ?? '—' }}</td>
                                        <td>
                                            @php
                                                $activeCount = $category->active_products_count ?? 0;
                                            @endphp
                                            @if($activeCount > 0)
                                                <a href="{{ route('products.index', ['category_id' => $category->id, 'status' => 'active']) }}"
                                                   class="badge bg-success text-decoration-none">
                                                    {{ $activeCount }}
                                                </a>
                                            @else
                                                <span class="badge bg-light text-muted">0</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $inactiveCount = $category->inactive_products_count ?? 0;
                                            @endphp
                                            @if($inactiveCount > 0)
                                                <a href="{{ route('products.index', ['category_id' => $category->id, 'status' => 'inactive']) }}"
                                                   class="badge bg-danger text-decoration-none">
                                                    {{ $inactiveCount }}
                                                </a>
                                            @else
                                                <span class="badge bg-light text-muted">0</span>
                                            @endif
                                        </td>
                                        <td>
                                            @can('categories.update')
                                                <button class="btn btn-warning btn-sm"
                                                        style="font-size: 0.75rem; padding: 0.35rem 0.6rem;"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editCategoryModal{{ $category->id }}"
                                                        title="تعديل الفئة">
                                                    ✏ تعديل
                                                </button>
                                            @endcan
                                        </td>
                                    </tr>

                                    <!-- مودال تعديل الفئة -->
                                    <div class="modal fade" id="editCategoryModal{{ $category->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">✏ تعديل الفئة: {{ $category->name }}</h5>
                                                    <button type="button" class="btn-close"
                                                            data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form action="{{ route('categories.update', $category->id) }}"
                                                          method="POST" class="edit-category-form">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="mb-3">
                                                            <label class="form-label">اسم الفئة</label>
                                                            <input type="text" class="form-control" name="name"
                                                                   value="{{ $category->name }}" required>
                                                            <small class="text-muted">سيتم تحديث الباركودات تلقائياً عند تغيير اسم الفئة</small>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">الوصف</label>
                                                            <textarea class="form-control" name="description"
                                                                      rows="3">{{ $category->description }}</textarea>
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
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            🚫 لا توجد فئات حالياً
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- مودال إضافة فئة جديدة -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">➕ إضافة فئة جديدة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('categories.store') }}" method="POST" id="addCategoryForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">اسم الفئة <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" id="categoryName" required
                                   placeholder="أدخل اسم الفئة">
                            <div class="invalid-feedback" id="nameError"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea class="form-control" name="description" id="categoryDescription"
                                      rows="3" placeholder="أدخل وصف الفئة (اختياري)"></textarea>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <small>سيتم إنشاء باركود تلقائي لكل صنف يتم إضافته لهذه الفئة</small>
                        </div>
                        <div class="d-flex justify-content-between">
                            @can('categories.create')
                                <button type="submit" class="btn btn-primary w-50" id="submitCategory">
                                    ✅ إضافة
                                </button>
                            @endcan
                            <button type="button" class="btn btn-secondary w-50" data-bs-dismiss="modal">❌ إغلاق</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            // تفعيل DataTable مع إعدادات محسنة
            $('#categoriesTable').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/ar.json'
                },
                order: [[0, 'asc']],
                pageLength: 25,
                responsive: true,
                dom: 'Bfrtip',
                buttons: [
                    {
                        text: '🔄 تحديث',
                        className: 'btn btn-secondary btn-sm',
                        action: function() {
                            location.reload();
                        }
                    }
                ]
            });

            // تحقق من صحة اسم الفئة عند الإضافة
            $('#categoryName').on('input', function() {
                const name = $(this).val().trim();
                if (name.length < 2) {
                    $(this).addClass('is-invalid');
                    $('#nameError').text('اسم الفئة يجب أن يكون على الأقل حرفين');
                } else {
                    $(this).removeClass('is-invalid');
                    $('#nameError').text('');
                }
            });

            // إضافة تأثير عند إرسال النموذج
            $('#addCategoryForm').on('submit', function() {
                const name = $('#categoryName').val().trim();
                if (name.length < 2) {
                    $('#categoryName').addClass('is-invalid');
                    $('#nameError').text('اسم الفئة يجب أن يكون على الأقل حرفين');
                    return false;
                }
                $('#submitCategory').html('<span class="spinner-border spinner-border-sm" role="status"></span> جاري الإضافة...');
                $('#submitCategory').prop('disabled', true);
            });

            // عند تعديل الفئة - تحقق من اسم الفئة
            $('.edit-category-form').on('submit', function() {
                const name = $(this).find('input[name="name"]').val().trim();
                if (name.length < 2) {
                    Swal.fire({
                        icon: 'error',
                        title: 'خطأ!',
                        text: 'اسم الفئة يجب أن يكون على الأقل حرفين',
                        timer: 3000,
                        showConfirmButton: true
                    });
                    return false;
                }
                $(this).find('button[type="submit"]').html('<span class="spinner-border spinner-border-sm" role="status"></span> جاري الحفظ...');
                $(this).find('button[type="submit"]').prop('disabled', true);
            });

            // رسائل نجاح متحركة
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'نجاح!',
                    text: '{{ session('success') }}',
                    timer: 3000,
                    showConfirmButton: false,
                    toast: true,
                    position: 'top-end'
                });
            @endif

            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'خطأ!',
                    text: '{{ session('error') }}',
                    timer: 5000,
                    showConfirmButton: true,
                    toast: true,
                    position: 'top-end'
                });
            @endif
        });
    </script>
    @endpush
@endsection