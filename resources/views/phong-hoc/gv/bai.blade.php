@extends(App\KiemTra\Trang::khung())
@section('tieu-de', 'Bài của ' . $ten)
@section('trang')
@php
    use App\KiemTra\{Cham, De, HocPhan, Kt, Trang as T};
    use App\ThiThuB1\Hien as H;
    $luot = $cv['luot'] ?? [];
    $goc = $cv['chot'] ?? ($luot[0] ?? null);
    $dien = array_filter($cau, fn ($c) => $c['kieu'] === 'dien');
    $khac = array_filter($cau, fn ($c) => $c['kieu'] !== 'dien');
@endphp
<div class="wrap trang">
    <div><a class="btn ghost sm" href="{{ T::r('lop', ['id' => $lop->id, 'buoi' => $l->buoi_id]) }}">{{ H::icon('back', 16) }} {{ $lop->ten }}</a>
        <h1 style="margin-top:14px">{{ $ten }}, {{ HocPhan::BAI[$l->bai] }}</h1>
        <p class="muted" style="margin-top:4px">{{ $de['hoc_phan'] }}{{ $de['loai'] === 'lai' ? ', đề thi lại' : '' }}. Nộp {{ substr((string) $l->nop_luc, 11, 5) }} ngày {{ Kt::ngay($l->nop_luc) }}, rời trang {{ $l->roi_man }} lần.</p></div>
    @include('phong-hoc.manh.bao')
    @if ($l->cho_gv)<p class="alert goi-y"><b>Vì sao cần xem:</b> {{ implode('. ', json_decode((string) $l->ly_do, true) ?: []) }}.</p>@endif
    <section class="card hop"><div class="hang"><h2>Điểm</h2><b class="num">{{ $l->phan_tram === null ? 'Chưa chốt bài viết' : Kt::so($d['tong']) . ' / ' . $d['max'] . ' (' . Kt::so($l->phan_tram) . '%)' }}</b></div>
        @foreach ($d['kn'] as $k => [$a, $m]){{ T::thanh(Cham::KY_NANG[$k], $m ? $a / $m * 100 : 0, Kt::so($a) . ' / ' . Kt::so($m)) }}@endforeach
        @if ($l->phan_tram === null)<p class="muted s14">Phần Viết chưa cộng điểm bài viết.</p>@endif</section>
    <form method="post" action="{{ T::r('bai', $l->id) }}" style="display:grid;gap:20px" data-mot-lan="Đang lưu…">@csrf
        <section class="card hop" style="display:grid;gap:14px">
            <h2>Bài viết</h2>
            <p class="muted">{{ T::de($de['viet']['de']) }} {{ implode(' · ', $de['viet']['y']) }}</p>
            <p class="serif dong" style="font-size:18px">{{ $l->viet !== '' ? $l->viet : 'Bỏ trống' }}</p>
            @if (count($luot) === 2)
                <div class="sosanh">@foreach ($luot as $i => $c)<div><b>AI lượt {{ $i + 1 }}: {{ Kt::so($c['tong']) }} / {{ Kt::so($d['viet_max']) }}</b>@include('phong-hoc.manh.cham-viet', ['c' => $c, 'de' => $de])</div>@endforeach</div>
            @endif
            @if ($sua)
                <fieldset style="border:0;padding:0;margin:0;display:grid;gap:10px"><legend class="h18 head" style="font-weight:600;padding:0">Điểm bạn chốt</legend>
                    @foreach ($de['viet']['tieu_chi'] as $i => $t)
                        <div class="hang" style="align-items:center"><span>{{ $t['ten'] }}</span><span class="level">@foreach ([0, $t['toi_da'] / 2, $t['toi_da']] as $x)<label><input type="radio" name="diem[{{ $i }}]" value="{{ $x }}" required @checked($goc && (float) ($goc['diem'][$i] ?? -1) === (float) $x)><span>{{ Kt::so($x) }}</span></label>@endforeach</span></div>
                    @endforeach</fieldset>
                <div class="field"><label for="nx">Nhận xét cho học viên</label><textarea class="input" id="nx" name="nhan_xet" maxlength="1000" style="min-height:84px">{{ $goc['nhan_xet'] ?? '' }}</textarea></div>
            @elseif ($goc) @include('phong-hoc.manh.cham-viet', ['c' => $goc, 'de' => $de]) @endif
        </section>
        <section class="card hop"><h2>Biểu mẫu</h2><p class="muted" style="margin-top:4px">Máy đã nhận các cách viết thông thường. Cách viết khác mà vẫn đúng thì đổi thành Đúng.</p>
            <div class="tl"><table class="tbl"><thead><tr><th>Câu</th><th>Học viên viết</th><th>Đáp án</th><th>Điểm</th></tr></thead><tbody>
            @foreach ($dien as $n => $c)<tr><td>{{ $n }}. {{ $c['hoi'] }}</td><td><b class="{{ $d['cau'][$n] ? 'chu-dung' : 'chu-sai' }}">{{ $tl[$n] ?? 'bỏ trống' }}</b></td><td>{{ $c['dap_an'] }}@if ($c['giai_thich'])<br><span class="muted s13">{{ $c['giai_thich'] }}</span>@endif</td>
                <td>@if ($sua)<select class="optsel" name="o[{{ $n }}]" aria-label="Điểm câu {{ $n }}"><option value="1" @selected($d['cau'][$n])>Đúng</option><option value="0" @selected(!$d['cau'][$n])>Sai</option></select>@else {{ $d['cau'][$n] ? 'Đúng' : 'Sai' }} @endif</td></tr>@endforeach
            </tbody></table></div>
            @if ($sua)<div style="margin-top:16px"><button class="btn">Chốt điểm</button></div>@endif</section>
    </form>
    <section class="card hop"><h2>Các câu chọn đáp án</h2><div class="tl"><table class="tbl"><thead><tr><th>Câu</th><th>Học viên chọn</th><th>Đáp án</th><th>Kiến thức</th></tr></thead><tbody>
        @foreach ($khac as $n => $c)<tr><td class="serif">{{ $n }}. {{ T::de($c['hoi']) }}</td><td><b class="{{ $d['cau'][$n] ? 'chu-dung' : 'chu-sai' }}">{{ T::traLoi($c, $tl[$n] ?? null) }}</b></td><td>{{ T::traLoi($c, $c['dap_an']) }}</td><td class="muted s14">{{ $c['kien_thuc'] }}, bài {{ $c['bai'] }}</td></tr>@endforeach
    </tbody></table></div></section>
</div>
@endsection
