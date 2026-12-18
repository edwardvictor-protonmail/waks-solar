@props(['amountKobo'])

@php
    $amount = (int) $amountKobo;
    $isNegative = $amount < 0;
    $amount = abs($amount);
    $wholeNaira = intdiv($amount, 100);
    $fractionalKobo = str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
@endphp

<span {{ $attributes }}>{{ $isNegative ? '-₦' : '₦' }}{{ number_format($wholeNaira) }}.{{ $fractionalKobo }}</span>
