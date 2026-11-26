
    @extends('layouts.app')

    @section('title', 'تعديل تعيين المخازن للمستخدم')

    @section('content')
        <div class="container">
            <div class="col-lg-12 col-md-12 mx-auto">
                <div class="card shadow-sm">
                    <div class="alert text-white text-center fw-bold bg-dark">
                        <h4 class="mb-0">✏ تعديل تعيين المخازن للمستخدم: {{ $user->name }}</h4>
                    </div>
                    <div class="card-body" id="container">
                        @include('partials.alerts')

                        <!-- طباعة عدد المخازن للتحقق -->
                        @if (isset($warehouses) && $warehouses->isNotEmpty())
                            <div class="alert alert-info">
                                عدد المخازن المتاحة: {{ $warehouses->count() }}
                            </div>
                        @else
                            <div class="alert alert-warning">
                                لا توجد مخازن متاحة للاختيار.
                            </div>
                        @endif

                        <form action="{{ route('user_warehouses.update', $user->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label class="form-label">المخازن:</label>
                                <select name="warehouse_ids[]" id="warehouse_select" class="form-control" multiple required>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}"
                                            {{ $user->warehouses->contains($warehouse->id) ? 'selected' : '' }}>
                                            {{ $warehouse->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="d-flex justify-content-between">
                                <button type="submit" class="btn btn-success w-50">💾 حفظ</button>
                                <a href="{{ route('user_warehouses.index') }}" class="btn btn-secondary w-50">❌ إلغاء</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- تحميل Choices.js -->
        <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                console.log('Initializing Choices.js'); // للتصحيح

                const selectElement = document.querySelector('#warehouse_select');
                if (selectElement) {
                    const choices = new Choices(selectElement, {
                        removeItemButton: true, // زر إزالة العناصر المختارة
                        placeholderValue: 'اختر المخازن',
                        noResultsText: 'لا توجد مخازن متاحة',
                        noChoicesText: 'لا توجد خيارات للاختيار',
                        itemSelectText: '',
                        direction: 'rtl', // دعم اللغة العربية
                        shouldSort: false // منع إعادة ترتيب الخيارات
                    });

                    // سجل للتحقق من فتح القائمة
                    selectElement.addEventListener('showDropdown', function() {
                        console.log('Choices dropdown opened');
                    });

                    // سجل للتحقق من إغلاق القائمة
                    selectElement.addEventListener('hideDropdown', function() {
                        console.log('Choices dropdown closed');
                    });
                } else {
                    console.error('Element #warehouse_select not found');
                }
            });

            // إصلاح محتمل لإعادة تحميل ديناميكي (مثل Turbolinks أو Livewire)
            document.addEventListener('turbolinks:load', function() {
                const selectElement = document.querySelector('#warehouse_select');
                if (selectElement && !selectElement.classList.contains('choices__input')) {
                    new Choices(selectElement, {
                        removeItemButton: true,
                        placeholderValue: 'اختر المخازن',
                        noResultsText: 'لا توجد مخازن متاحة',
                        noChoicesText: 'لا توجد خيارات للاختيار',
                        itemSelectText: '',
                        direction: 'rtl',
                        shouldSort: false
                    });
                }
            });
        </script>
        <!-- نمط CSS لتحسين الشكل -->
        <style>
            .choices__inner {
                min-height: 38px;
                padding: 0.375rem 0.75rem;
                border: 1px solid #ced4da;
                border-radius: 0.375rem;
                background-color: #fff;
            }
            .choices__list--multiple .choices__item {
                background-color: #0d6efd;
                border: 1px solid #0d6efd;
                color: #fff;
                margin-right: 8px; /* مسافة بين الأصناف المختارة */
                margin-bottom: 4px; /* مسافة عمودية بين الأصناف */
                padding: 2px 8px;
                border-radius: 4px;
            }
            .choices__list--dropdown {
                z-index: 9999; /* لضمان ظهور القائمة فوق العناصر الأخرى */
            }
            .choices[data-type*="select-multiple"] .choices__button {
                background: transparent;
                border-left: 1px solid #fff;
                margin-left: 8px; /* مسافة بين النص وزر الإزالة */
                margin-right: 12px; /* مسافة بين النص وزر الإزالة */
                padding-left: 8px;
                color: #fff;
                font-size: 14px;
                line-height: 1;
                /* استبدال رمز الإزالة (×) برمز 🗑 */
                background-image: none;
                text-indent: 0;
                width: auto;
                opacity: 1;
            }
            .choices[data-type*="select-multiple"] .choices__button::before {
                content: '🗑'; /* رمز سلة المحذوفات */
                display: inline-block;
                vertical-align: middle;
            }
            .choices__list--multiple .choices__item--selectable {
                padding-right: 24px; /* مساحة إضافية لزر الإزالة */
            }
        </style>
    @endsection
