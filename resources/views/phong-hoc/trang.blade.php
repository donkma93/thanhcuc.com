@extends('phong-hoc.khung')
@section('tieu-de', 'Trang của tôi')
@section('muc', 'kt.trang')
@section('trang')
@php
    use App\KiemTra\{Cham, De, HocPhan, Kt, TongKet, Trang as T};
    use App\ThiThuB1\Hien as H;
    $cho = collect($mo)->first(fn ($x) => !$x['l'] || in_array($x['l']->trang_thai, ['cho', 'lam'], true));
    $daNop = !$cho && $mo;
    $lop = $dangHoc->first();
    // Kết quả vừa có trong 7 ngày
    $moiCo = null;
    foreach ($lt as $x) {
        foreach ($x['lam'] as $ds) {
            foreach ($ds as $l) {
                if ($l->buoi_tt === 'dong' && $l->phan_tram !== null && $l->dong_luc > App\ThiThuB1\Db::bayGio()->subDays(7)->format('Y-m-d H:i:s') && (!$moiCo || $l->id > $moiCo->id)) {
                    $moiCo = $l;
                }
            }
        }
    }
    $ke = $lt[0] ?? null;
    $lich = $ke ? (json_decode((string) $ke['g']->lich, true) ?: []) : [];
    $sap = null;
    foreach (array_keys(HocPhan::BAI) as $i) {
        if ($ke && !isset($ke['lam'][$i]) && isset($lich[$i])) { $sap = [$i, $lich[$i]]; break; }
    }
@endphp
<section class="hero" data-lon="{{ $lop ? HocPhan::capLon($lop->hoc_phan) : '' }}"><div class="wrap"><div>
    @if ($cho)
        <h1>{{ HocPhan::BAI[$cho['b']->bai] }} đang mở</h1>
        <p style="margin:12px 0 22px;font-size:17px">{{ $cho['g']->lop_ten }}, {{ De::lay(De::maDe($cho['g']->hoc_phan, $cho['b']->bai))['phut'] }} phút. Chuẩn bị tai nghe rồi nhập mã phòng trên bảng.</p>
        <form class="maso" method="post" action="{{ route('kt.vao-phong') }}">@csrf
            <div class="field"><label for="ma-phong">Mã phòng</label><input class="input" id="ma-phong" name="ma" inputmode="numeric" pattern="[0-9 ]*" maxlength="4" required autocomplete="off"></div>
            <button class="btn amber to" type="submit">{{ $cho['l'] && $cho['l']->trang_thai === 'lam' ? 'Làm tiếp' : 'Vào làm bài' }} {{ H::icon('arrow', 18) }}</button>
        </form>
    @elseif ($daNop)
        <h1>Bạn đã nộp bài</h1>
        <p style="margin-top:12px;font-size:17px;max-width:48ch">Điểm và lời giải hiện ra khi giáo viên đóng bài cho cả lớp.</p>
    @elseif ($moiCo)
        <h1>Đã có kết quả {{ HocPhan::BAI[$moiCo->bai] }}</h1>
        <p style="margin:12px 0 22px;font-size:17px">Bạn được {{ Kt::so(json_decode($moiCo->diem, true)['tong']) }} trên {{ json_decode($moiCo->diem, true)['max'] }} điểm.</p>
        <a class="btn amber to" href="{{ route('kt.ket-qua', $moiCo->id) }}">Xem kết quả và lời giải {{ H::icon('arrow', 18) }}</a>
    @else
        <h1>Chào {{ $toi->name }}</h1>
        <p style="margin-top:12px;font-size:17px;max-width:50ch">
            @if ($sap) {{ $ke['g']->lop_ten }}. Sắp tới: {{ HocPhan::BAI[$sap[0]] }}, ngày {{ Kt::ngay($sap[1]) }}.
            @elseif ($ke) {{ $ke['g']->lop_ten }}. Bài kiểm tra làm tại lớp, giáo viên mở khi tới ngày.
            @elseif ($lop) {{ $lop->lop_ten }}. Vào khu ôn để làm đề bất cứ lúc nào.
            @elseif ($q['b1'] || $q['b2']) Bạn có quyền ôn tại nhà.
            @else Bạn chưa học lớp nào. Kết quả cũ vẫn xem được bên dưới. Muốn học tiếp, liên hệ trung tâm.
            @endif
        </p>
    @endif
</div></div></section>
<div class="wrap trang">
    @include('phong-hoc.manh.bao')
    @foreach ($cham as $id)<span hidden data-kt-cham="{{ route('kt.cham', $id, false) }}"></span>@endforeach
    @foreach ($lt as $x)
        @php $mb = collect($mo)->first(fn ($y) => $y['g']->id === $x['g']->id); $lh = json_decode((string) $x['g']->lich, true) ?: []; @endphp
        <section class="card hop">
            <div class="hang"><h2>Lộ trình {{ $x['g']->hoc_phan }}</h2><span class="muted s14">{{ $x['g']->lop_ten }}</span></div>
            <div class="lotrinh">
                @foreach (HocPhan::BAI as $i => $ten)
                    @php
                        $ds = $x['lam'][$i] ?? [];
                        $co = collect($ds)->filter(fn ($l) => $l->phan_tram !== null && $l->buoi_tt === 'dong')->sortByDesc('phan_tram')->first();
                        $dm = $mb && (int) $mb['b']->bai === $i;
                        $lam = $dm && (!$mb['l'] || in_array($mb['l']->trang_thai, ['cho', 'lam'], true));
                    @endphp
                    @if ($lam)
                        <div class="o4 mo"><h3>{{ $ten }}</h3><span class="s14" style="font-weight:600">Đang mở tại lớp</span></div>
                    @elseif ($co)
                        <div class="o4"><h3>{{ $ten }}</h3><span class="diem num">{{ Kt::so($co->phan_tram) }}%</span><span>{{ T::muc((float) $co->phan_tram) }}</span>
                            @if (count($ds) > 1)<span class="muted s13">Hai lần: {{ collect($ds)->map(fn ($l) => $l->phan_tram === null || $l->buoi_tt !== 'dong' ? 'đang chờ' : Kt::so($l->phan_tram) . '%')->implode(', ') }}. Lấy lần cao hơn.</span>@endif
                            <a class="s14" href="{{ route('kt.ket-qua', $co->id) }}">Xem lời giải</a></div>
                    @elseif ($ds)
                        <div class="o4"><h3>{{ $ten }}</h3><span>{{ T::chip($ds[0]->buoi_tt === 'dong' ? 'Đang chấm bài viết' : 'Đã nộp, chờ kết quả', 'gray') }}</span>@if ($ds[0]->buoi_tt === 'dong')<a class="s14" href="{{ route('kt.ket-qua', $ds[0]->id) }}">Xem các phần đã chấm</a>@endif</div>
                    @elseif ($i < 4 && $x['tk']['bai'][$i] === 'bo')
                        <div class="o4 khoa"><h3>{{ $ten }}</h3><span class="s14">Không tính, vì bạn vào lớp sau bài này</span></div>
                    @else
                        <div class="o4 khoa"><h3>{{ $ten }}</h3><span class="s14 cum">{{ H::icon('lock', 16) }} {{ isset($lh[$i]) ? 'Tại lớp, ngày ' . Kt::ngay($lh[$i]) : 'Giáo viên mở tại lớp' }}</span></div>
                    @endif
                @endforeach
            </div>
            @if ($x['g']->tk_trang_thai === 'duyet' && $x['g']->ket_luan === 'thi_lai')
                <p style="margin-top:16px"><b>Tổng kết {{ $x['g']->hoc_phan }}: {{ Kt::so(json_decode($x['g']->tk_so, true)['t'] ?? null) }}%. Ôn và thi lại.</b> {{ $x['g']->nhan_xet }}</p>
            @endif
        </section>
    @endforeach
    @foreach (['b1' => 'B1', 'b2' => 'B2'] as $k => $ten)
        @if ($q[$k])
            <section class="card hop">
                <div class="hang"><h2>Ôn và thi thử telc {{ $ten }}</h2>{{ T::chip('Làm tại nhà', 'green') }}</div>
                <p class="muted" style="margin:6px 0 14px">Đề thi thử đủ các phần và bài luyện từng kỹ năng.@if (!empty($q['han'][$k])) Dùng được đến {{ Kt::ngay($q['han'][$k]) }}.@endif</p>
                <a class="btn" href="{{ route('thi-thu-b1.phong', ['capdo' => $k]) }}">Vào khu ôn {{ $ten }} {{ H::icon('arrow', 18) }}</a>
            </section>
        @endif
    @endforeach
    @if ($cu)
        <section class="card hop">
            <h2>Kết quả các học phần trước</h2>
            <p class="muted" style="margin-top:4px">Chỉ xem lại, không làm lại bài.</p>
            <div class="tl"><table class="tbl"><thead><tr><th>Học phần</th><th>Bài 1</th><th>Bài 2</th><th>Bài 3</th><th>Thi cuối</th><th>Tổng kết</th></tr></thead><tbody>
            @foreach ($cu as $x)
                <tr><td><b>{{ $x['g']->hoc_phan }}</b></td>
                    @foreach (array_keys(HocPhan::BAI) as $i)
                        @php $co = collect($x['lam'][$i] ?? [])->whereNotNull('phan_tram')->where('buoi_tt', 'dong')->sortByDesc('phan_tram')->first(); @endphp
                        <td class="num">@if ($co)<a href="{{ route('kt.ket-qua', $co->id) }}">{{ Kt::so($co->phan_tram) }}%</a>@else – @endif</td>
                    @endforeach
                    <td>@if ($x['g']->tk_trang_thai === 'duyet')<b>{{ Kt::so(json_decode($x['g']->tk_so, true)['t'] ?? null) }}%</b>, {{ TongKet::tenKl($x['g']->ket_luan, $x['g']->hoc_phan) }}@else – @endif</td></tr>
                @if ($x['g']->tk_trang_thai === 'duyet' && $x['g']->nhan_xet)<tr><td></td><td colspan="5" class="s14">Nhận xét của giáo viên: {{ $x['g']->nhan_xet }}</td></tr>@endif
            @endforeach
            </tbody></table></div>
        </section>
    @endif
    <p class="muted s14">Mã học viên của bạn: <b class="num">{{ $ma }}</b>. <a href="{{ route('thi-thu-b1.tai-khoan', ['capdo' => 'b1']) }}">Đổi mã PIN</a></p>
</div>
@endsection
