@if(($inCustody ?? 0) > 0.0001)
    <small class="custody-hint">الرصيد الحالي {{ (float) $onHand }} و بالعهدة {{ (float) $inCustody }}</small>
@endif
