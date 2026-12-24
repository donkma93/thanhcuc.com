@extends('phong-hoc.khung')
@section('tieu-de', 'Kết quả ' . App\KiemTra\De::ten($de))
@section('trang')
@php
    use App\KiemTra\{Cham, HocPhan, Kt, Trang as T};
    $xong = $l->phan_tram !== null;
    $pt = (float) $l->phan_tram;
    $sai = array_filter($cau, fn ($c, $n) => !($d['cau'][$n] ?? 0), ARRAY_FILTER_USE_BOTH);
    $on = [];
    foreach ($sai as $c) { $on[$c['kien_thuc']] = $c['bai']; }
@endphp
<section class="hero" data-lon="{{ substr($de['hoc_phan'], 0, 2) }}"><div class="wrap hai"><div>
    @if ($xong)
        <h1>{{ Kt::so($d['tong']) }} / {{ $d['max'] }} điểm</h1>
        <p style="margin-top:12px;font-size:17px;max-width:44ch">{{ HocPhan::BAI[$de['bai']] }}, {{ $de['hoc_phan'] }}. {{ $pt >= 80 ? 'Bạn nắm vững ' . HocPhan::baiHoc($de['hoc_phan'], $de['bai']) . '.' : ($pt >= 60 ? 'Bạn học tiếp được, nhưng cần ôn các phần bên dưới.' : 'Bạn cần ôn lại rồi thi lại bằng đề khác, sau ít nhất 7 ngày.') }}</p>
        <div style="margin-top:14px">{{ T::chip(Cham::muc($pt)[0] . ', ' . Kt::so($pt) . '%', Cham::muc($pt)[1]) }}</div>
    @else
        <h1>Đang chấm bài viết</h1>
        <p style="margin-top:12px;font-size:17px;max-width:44ch">{{ $l->cho_gv ? 'Giáo viên sẽ xem bài viết của bạn rồi chốt điểm.' : 'Các phần khác đã có điểm. Mở lại trang này sau ít phút.' }}</p>
    @endif
</div><div class="bang-trang" style="gap:0">
    @foreach ($d['kn'] as $k => [$a, $m])
        @if ($k === 'viet' && !$xong)
            {{ T::thanh(Cham::KY_NANG[$k], 100, 'đang chấm') }}
        @else
            {{ T::thanh(Cham::KY_NANG[$k], $m ? $a / $m * 100 : 0, Kt::so($a) . ' / ' . Kt::so($m)) }}
        @endif
    @endforeach
</div></div></section>
<div class="wrap trang">
    @include('phong-hoc.manh.bao')
    @unless ($xong || $l->cho_gv)<span hidden data-kt-cham="{{ route('kt.cham', $l->id, false) }}" data-lai="1"></span>@endunless
    @if ($on)
        <section class="card hop"><h2>Cần ôn</h2>
            <div class="cum" style="margin-top:12px">@foreach ($on as $k => $b){{ T::chip($b ? "$k, bài $b" : $k, 'amber') }}@endforeach</div>
            @if (array_filter($on))<p class="muted s14" style="margin-top:12px">Số bài là bài trong sách Menschen. Ôn đúng các bài này trước.</p>@endif
        </section>
    @endif
    <section class="card hop">
        <h2>{{ $sai ? 'Câu làm sai (' . count($sai) . ')' : 'Bạn làm đúng tất cả các câu' }}</h2>
        @foreach ($sai as $n => $c)
            <div class="sai"><div class="de">{{ $n }}. @isset($c['noi']){{ $c['noi'] }}: @endisset{{ T::de($c['hoi']) }}</div>
                <div class="s14">Bạn trả lời: <b class="chu-sai">{{ T::traLoi($c, $tl[$n] ?? null) }}</b>. Đáp án: <b class="chu-dung">{{ T::traLoi($c, $c['dap_an']) }}</b></div>
                @if ($c['giai_thich'])<div class="muted s14">{{ T::de($c['giai_thich']) }}</div>@endif
                @if (!empty($c['loi_thoai']) || !empty($c['bai_doc']))
                    <details class="s14"><summary>{{ !empty($c['loi_thoai']) ? 'Xem lời thoại' : 'Xem bài đọc' }}</summary><div class="serif" style="margin-top:6px;font-size:16px">@foreach ((array) ($c['loi_thoai'] ?? $c['bai_doc']) as $x)<div>{{ T::de(is_array($x) ? implode(': ', $x) : $x) }}</div>@endforeach</div></details>
                @endif
            </div>
        @endforeach
    </section>
    <section class="card hop" style="display:grid;gap:12px">
        <h2>Bài viết</h2>
        @include('phong-hoc.manh.de-viet')
        <p class="serif dong" style="font-size:17px">{{ $l->viet !== '' ? $l->viet : 'Bỏ trống' }}</p>
        @if ($xong && isset($cv['chot'])) @include('phong-hoc.manh.cham-viet', ['c' => $cv['chot'], 'de' => $de]) @endif
        <details><summary class="dam">Bài mẫu</summary><p class="serif dong" style="font-size:17px;margin-top:8px">{{ T::de($de['viet']['bai_mau']) }}</p></details>
    </section>
    @if ($l->trang_thai === 'xong')
        <section class="card hop">
            @if ($l->cho_gv)
                <p>Bạn đã xin xem lại điểm. Giáo viên sẽ xem.</p>
            @else
                <details><summary class="dam">Xin giáo viên xem lại điểm</summary>
                    <form method="post" action="{{ route('kt.xem-lai', $l->id) }}" style="display:grid;gap:12px;margin-top:12px" data-mot-lan="Đang gửi…">@csrf
                        <div class="field"><label for="ly-do">Câu nào, vì sao</label><textarea class="input" id="ly-do" name="ly_do" maxlength="300" required></textarea></div>
                        <div><button class="btn ghost">Gửi giáo viên</button></div>
                    </form></details>
            @endif
        </section>
    @endif
</div>
@endsection
