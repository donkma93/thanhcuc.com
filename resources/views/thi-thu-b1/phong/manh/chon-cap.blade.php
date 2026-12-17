{{-- Chuyển trình độ B1 | B2: chỉ hiện khi kho B2 đã có đề. "toi" = đặt trên nền tối --}}
@php use App\ThiThuB1\{Cap, Hien as H, Kho}; @endphp
@if (Kho::coCap('b2'))
    <nav class="loc{{ !empty($toi) ? ' toi' : '' }}" aria-label="Chọn trình độ">
        @foreach (Cap::DS as $c => $ten)
            <a href="{{ H::sangCap($c) }}" data-cap="{{ $c }}" @if (Cap::ma() === $c) aria-current="true" @endif>{{ $ten }}</a>
        @endforeach
    </nav>
@endif
