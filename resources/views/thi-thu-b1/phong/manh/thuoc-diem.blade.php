{{-- Thước điểm phần thi viết 0–225, mốc đạt 135. Cần: diem = [L, S, H, W => điểm hoặc null] --}}
@php
    use App\ThiThuB1\{Cham, ThongKe as T};
    $coTong = array_sum(array_filter($diem, fn ($x) => $x !== null));
@endphp
<div class="thuoc" role="img" aria-label="{{ Cham::so($coTong) }} trên {{ Cham::TONG }} điểm, mốc đạt {{ Cham::DAT }}">
    <div class="day">@foreach ($diem as $k => $v)@if ($v)<span class="k-{{ $k }}" style="width:{{ $v / Cham::TONG * 100 }}%"></span>@endif @endforeach</div>
    <span class="moc" style="left:60%"><b>Đạt từ {{ Cham::DAT }}</b></span>
    <div class="dau-cuoi num"><span>0</span><span>{{ Cham::TONG }}</span></div>
</div>
<div class="chu-thich">@foreach ($diem as $k => $v)<span><i class="k-{{ $k }}"></i>{{ T::KY_NANG[$k] }} <b class="num">{{ $v === null ? 'chưa có' : Cham::so(round($v * 2) / 2) . '/' . T::TOI_DA[$k] }}</b></span>@endforeach</div>
