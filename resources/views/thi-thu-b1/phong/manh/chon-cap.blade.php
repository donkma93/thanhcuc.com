{{-- Chuyển trình độ B1 | B2: chỉ hiện khi kho B2 đã có đề. "toi" = đặt trên nền tối --}}
@php use App\ThiThuB1\{Cap, Hien as H, Kho}; @endphp
@php
    $capDs = Cap::DS;
    if (App\KiemTra\Kt::gioiHan() && ($capU = request()->attributes->get('b1'))) {
        $capDs = array_filter($capDs, fn ($c) => $c === Cap::ma() || App\KiemTra\Quyen::vaoKhu($capU, $c), ARRAY_FILTER_USE_KEY);
    }
@endphp
@if (Kho::coCap('b2') && count($capDs) > 1)
    <nav class="loc{{ !empty($toi) ? ' toi' : '' }}" aria-label="Chọn trình độ">
        @foreach ($capDs as $c => $ten)
            <a href="{{ H::sangCap($c) }}" data-cap="{{ $c }}" @if (Cap::ma() === $c) aria-current="true" @endif>{{ $ten }}</a>
        @endforeach
    </nav>
@endif
