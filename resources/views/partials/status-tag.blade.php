@php
    $value = $value ?? '-';
    $lower = strtolower($value);
    $class = 'blue';
    if (str_contains($lower, 'aktif') || str_contains($lower, 'lunas') || str_contains($lower, 'selesai')) $class = 'green';
    elseif (str_contains($lower, 'servis') || str_contains($lower, 'proses') || str_contains($lower, 'menunggu')) $class = 'amber';
    elseif (str_contains($lower, 'rusak') || str_contains($lower, 'habis') || str_contains($lower, 'belum')) $class = 'red';
    elseif (str_contains($lower, 'arsip')) $class = 'purple';
@endphp
<span class="tag {{ $class }}">{{ $value }}</span>
