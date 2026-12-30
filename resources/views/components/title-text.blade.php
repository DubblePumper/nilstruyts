@props(['text', 'appendPeriod' => false])
@php
    $label = rtrim($text, '.');
    $periods = substr($text, strlen($label));
@endphp
{{ $label }}@if ($periods || $appendPeriod)<span class="period">{{ $periods ?: '.' }}</span>@endif
