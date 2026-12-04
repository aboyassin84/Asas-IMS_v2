@extends('layouts.app')

@section('title', 'إدارة تعيين المخازن للمستخدمين')

@section('content')
    <div class="container">
        <div class="col-lg-12 col-md-12 mx-auto">
            <div class="card shadow-sm">
                <div class="alert text-white text-center fw-bold bg-dark">
                    <h4 class="mb-0">📂 إدارة تعيين المخازن للمستخدمين</h4>
                </div>
                <div class="card-body" id="container">
                    @include('partials.alerts')

                    <!-- جدول المستخدمين -->
                    <div class="table-responsive">
                        <table id="userWarehousesTable" class="table table-bordered table-striped text-center DataTable">
                            <thead class="table-success">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th class="text-center">اسم المستخدم</th>
                                    <th class="text-center">البريد الإلكتروني</th>
                                    <th class="text-center">المخازن المعينة</th>
                                    <th class="text-center">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($users as $user)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $user->name }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>
                                            @if ($user->warehouses->isNotEmpty())
                                                <ul class="list-unstyled mb-0">
                                                    @foreach ($user->warehouses as $warehouse)
                                                        <li>{{ $warehouse->name }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>
                                            @can('users.update')
                                                <a href="{{ route('user_warehouses.edit', $user->id) }}"
                                                    class="btn btn-warning btn-sm"
                                                    style="font-size: 0.75rem; padding: 0.35rem 0.6rem;">
                                                    ✏ تعديل
                                                </a>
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
    </div>

@endsection
