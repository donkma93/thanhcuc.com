@extends(App\KiemTra\Trang::khung())
@section('tieu-de', 'Phiếu tổng kết ' . $g->name)
@section('trang')
@php
    use App\KiemTra\{Cham, HocPhan, Kt, TongKet, Trang as T};
    use App\ThiThuB1\Hien as H;
    [$hb, $hv, $hn] = array_values(TongKet::HE_SO);
    if ($tk['tb'] === null) { $hb = 0; $hv = 50 / 70 * 100; $hn = 20 / 70 * 100; }
    $kl = old('ket_luan', in_array($g->tk_trang_thai, ['nhap', 'gui', 'duyet'], true) ? $g->ket_luan : ($tk['goi_y'][0] ?? null));
@endphp
<div class="wrap trang">
    <div><a class="btn ghost sm" href="{{ T::r('lop', ['id' => $lop->id, 'muc' => 'len-lop']) }}">{{ H::icon('back', 16) }} {{ $lop->ten }}</a>
        <h1 style="margin-top:14px">Phiếu tổng kết {{ $lop->hoc_phan }}: {{ $g->name }}</h1></div>
    @include('phong-hoc.manh.bao')
    <section class="card hop cot2 rong">
        <div><h2 class="h18">Điểm tổng kết</h2><div class="head num" style="font-size:44px;font-weight:700;line-height:1.2">{{ $tk['t'] === null ? 'Chưa đủ' : Kt::so($tk['t']) . '%' }}</div>
            @if ($tk['thieu'])<p class="muted">Còn thiếu: {{ implode(', ', $tk['thieu']) }}.</p>@endif
            <table class="tbl"><tbody>@foreach ([['Ba bài kiểm tra', $tk['tb'], $hb], ['Thi cuối, bài viết', $tk['v'], $hv], ['Thi cuối, Nói', $tk['n'], $hn]] as [$t, $p, $w])
                <tr><td>{{ $t }}</td><td class="num">{{ $p === null ? '–' : Kt::so($p) . '%' }}</td><td class="num muted">× {{ Kt::so($w) }}%</td><td class="num"><b>{{ $p === null ? '–' : Kt::so($p * $w / 100) }}</b></td></tr>@endforeach</tbody></table></div>
        <div><h2 class="h18">Ba bài kiểm tra</h2>
            @foreach ([1, 2, 3] as $i){{ T::thanh('Bài ' . $i, is_float($tk['bai'][$i]) ? $tk['bai'][$i] : null, is_float($tk['bai'][$i]) ? Kt::so($tk['bai'][$i]) . '%' : ($tk['bai'][$i] === 'bo' ? 'bỏ' : '–')) }}@endforeach
            <h2 class="h18" style="margin-top:14px">Kỹ năng ở Thi cuối</h2>
            @foreach ($tk['kn'] as $k => $p){{ T::thanh(Cham::KY_NANG[$k], $p, Kt::so($p) . '%') }}@endforeach
            @foreach ($tk['lan'] as $i => $l)@if (count($l) > 1)<p class="muted s14">{{ HocPhan::BAI[$i] }}, hai lần: {{ implode(', ', array_map(fn ($x) => Kt::so($x) . '%', $l)) }}</p>@endif @endforeach
            @if (count($tk['lan_noi']) > 1)<p class="muted s14">Nói, hai lần: {{ implode(', ', array_map(fn ($x) => Kt::so($x) . '%', $tk['lan_noi'])) }}</p>@endif</div>
    </section>
    @if ($tk['goi_y'])
        <section class="card hop" style="display:grid;gap:16px">
            <p class="alert goi-y"><b>Hệ thống gợi ý: {{ TongKet::tenKl($tk['goi_y'][0], $lop->hoc_phan) }}.</b> {{ $tk['goi_y'][1] }}</p>
            <form method="post" action="{{ T::r('phieu', ['id' => $lop->id, 'gd' => $g->id]) }}" style="display:grid;gap:16px" data-mot-lan="Đang lưu…">@csrf
                <div class="field" style="max-width:380px"><label for="kl">Kết luận của giáo viên</label><select class="input" id="kl" name="ket_luan" @disabled($khoa)>@foreach (array_keys(TongKet::KET_LUAN) as $k)<option value="{{ $k }}" @selected($kl === $k)>{{ TongKet::tenKl($k, $lop->hoc_phan) }}</option>@endforeach</select></div>
                <div class="field"><label for="nx">Nhận xét cho học viên. Chọn khác gợi ý thì ghi thêm lý do</label><textarea class="input" id="nx" name="nhan_xet" maxlength="1500" @disabled($khoa)>{{ old('nhan_xet', $g->nhan_xet) }}</textarea></div>
                @if ($khoa)<p class="muted">{{ $g->tk_trang_thai === 'gui' ? 'Đang chờ quản lý duyệt.' : 'Quản lý đã duyệt.' }}</p>@else<div><button class="btn">Lưu phiếu</button></div>@endif
            </form>
        </section>
    @endif
</div>
@endsection
