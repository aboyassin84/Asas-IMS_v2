@php
    $tone = match ($status) {
        'overdue' => 'danger',
        'partial' => 'warning',
        'closed' => 'secondary',
        'return' => 'success',
        'transfer' => 'info',
        'damage' => 'dark',
        default => 'primary',
    };
@endphp
<span class="badge text-bg-{{ $tone }} c-pill">{{ $label }}</span>
