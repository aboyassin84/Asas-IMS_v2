@extends('layouts.app')
@section('title', 'تقرير تركيبات السقالات')

@section('content')
@include('scaffolds._theme')
<div class="sc-shell">
    <div class="sc-hero">
        <div>
            <h4>تقرير التركيبات الممكنة</h4>
            <p>كم مجموعة يمكن تكوينها من المكونات المتوفرة في كل مخزن.</p>
        </div>
        <div class="sc-hero-actions">
            <button class="btn btn-light" onclick="window.print()">طباعة</button>
            <a href="{{ route('scaffolds.index') }}" class="btn btn-ghost">رجوع</a>
        </div>
    </div>
    @forelse($reportData as $warehouseId => $block)
        <div class="sc-panel">
            <div class="sc-panel-head">{{ $block['warehouse']->name }}</div>
            <div class="sc-panel-body">
                <h6 class="fw-bold mb-3">التركيبات الممكنة</h6>
                @forelse($assembliesReport[$warehouseId] ?? [] as $row)
                    <div class="mb-3 p-3 rounded" style="background:#f8fafc;border:1px solid #e7eef5;">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>{{ $row['assembly']->name }}</strong>
                            <span class="badge" style="background:#1a2029;">يمكن تكوين {{ number_format($row['possible_count']) }}</span>
                        </div>
                        <ul class="mb-0 mt-2">
                            @foreach($row['components'] as $comp)
                                <li>{{ $comp['name'] }} — مطلوب {{ $comp['required'] }} / متوفر {{ $comp['available'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-muted">لا توجد تركيبات معرفة.</p>
                @endforelse
                <h6 class="fw-bold mt-4">الأرصدة المتبقية بعد التكوين النظري</h6>
                <table class="table table-sm table-bordered">
                    <thead class="table-dark"><tr><th>الصنف</th><th>الرصيد</th><th>المتبقي</th></tr></thead>
                    <tbody>
                        @foreach($block['items'] as $item)
                            <tr>
                                <td>{{ $item['scaffold']->name ?? '—' }}</td>
                                <td>{{ number_format($item['quantity']) }}</td>
                                <td>{{ number_format($item['remaining']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="sc-panel"><div class="sc-panel-body text-center text-muted">لا توجد بيانات.</div></div>
    @endforelse
</div>
@endsection
