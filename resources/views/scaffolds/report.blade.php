@extends('layouts.app')
@section('title', 'تقرير أرصدة السقالات')

@section('content')
@include('scaffolds._theme')
<div class="sc-shell">
    <div class="sc-hero">
        <div>
            <h4>تقرير أرصدة السقالات والجكات</h4>
            <p>الأرصدة الحالية حسب المخزن.</p>
        </div>
        <div class="sc-hero-actions">
            <button class="btn btn-light" onclick="window.print()">طباعة</button>
            <a href="{{ route('scaffolds.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @forelse($reportData as $block)
        <div class="sc-panel">
            <div class="sc-panel-head">{{ $block['warehouse']->name }} — الإجمالي {{ number_format($block['total']) }}</div>
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-dark">
                    <tr><th>#</th><th>النوع</th><th>الصنف</th><th>الكمية</th><th>الأبعاد</th></tr>
                </thead>
                <tbody>
                    @foreach($block['items'] as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item['scaffold']->isScaffold() ? 'سقالة' : 'جاكة' }}</td>
                            <td>{{ $item['scaffold']->name }}</td>
                            <td><strong>{{ number_format($item['quantity']) }}</strong></td>
                            <td>{{ $item['scaffold']->dimensions }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <div class="sc-panel"><div class="sc-panel-body text-center text-muted">لا توجد أرصدة في مخازنك.</div></div>
    @endforelse
</div>
@endsection
