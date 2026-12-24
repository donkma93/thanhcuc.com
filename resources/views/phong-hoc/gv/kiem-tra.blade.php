@php
    use App\KiemTra\{Cham, De, HocPhan, Kt, Trang as T};
    $so = $hv->count();
@endphp
@if ($mo)
    <section class="chieu">
        <div>@include('phong-hoc.manh.qr')</div>
        <div><p style="font-size:20px">Quét mã QR, đăng nhập, rồi nhập mã phòng</p><div class="ma num">{{ $mo->ma_phong }}</div>
            <p style="color:#A8CDD1">{{ HocPhan::BAI[$mo->bai] }}{{ $mo->loai === 'lai' ? ' (thi lại, làm bù)' : '' }}, {{ $lop->ten }}. Hoặc mở {{ request()->getHost() }}/phong-hoc. Chiếu màn hình này hoặc viết mã lên bảng.</p></div>
    </section>
    @if ($mo->nghe_chung)
        <section class="card hop"><h2>Phần Nghe cho cả lớp</h2><p class="muted" style="margin:4px 0 12px">{{ (int) $mo->bai === HocPhan::CUOI && $lop->hoc_phan === 'B1.2' ? 'Phát một lần, khoảng 90 phút sau khi bắt đầu, khi cả lớp đã xong Đọc và Ngữ pháp.' : 'Chờ cả lớp vào bài rồi phát một lần.' }} Đã có đủ khoảng nghỉ và phần đọc lặp lại.</p>
            <audio controls preload="metadata" src="{{ T::r('am-thanh', $mo->id) }}" style="width:100%"></audio></section>
    @endif
    <section class="card hop">
        <h2>Đang làm bài</h2>
        <div data-kt-theo-doi="{{ T::r('theo-doi', $lop->id, false) }}">@include('phong-hoc.manh.theo-doi')</div>
        <form method="post" action="{{ T::r('lop', $lop->id) }}" class="cum" style="margin-top:16px" data-kt-hoi="Đóng bài? Ai chưa nộp sẽ được nộp luôn, và học viên xem được kết quả.">@csrf
            <input type="hidden" name="viec" value="dong"><button class="btn">Đóng bài và công bố kết quả</button><span class="muted s14">Bấm sau khi cả lớp đã nộp.</span></form>
    </section>
@elseif (!HocPhan::coBai($lop->hoc_phan))
    <section class="card hop"><p>Lớp ôn không có bài kiểm tra. Học viên của lớp vào được khu ôn telc tại nhà.</p></section>
@elseif ($lop->trang_thai === 'dang')
    @if ($td['ke'])
        @php $k = $td['ke']; $de = De::lay(De::maDe($lop->hoc_phan, $k)); @endphp
        <section class="card hop" style="display:grid;gap:16px">
            <div><h2>{{ HocPhan::BAI[$k] }}</h2>
                <p class="muted" style="margin-top:4px">{{ ucfirst(HocPhan::baiHoc($lop->hoc_phan, $k)) }}{{ $de ? ", {$de['phut']} phút, {$de['diem']} điểm" : '' }}. Lớp có {{ $so }} học viên.{{ $td['ngay'] ? ' Dự kiến ngày ' . Kt::ngay($td['ngay']) . '.' : '' }}</p></div>
            @if (!$de)
                <p class="alert err">Đề {{ HocPhan::BAI[$k] }} {{ $lop->hoc_phan }} chưa được đưa lên web.</p>
            @elseif (!$so)
                <p class="alert err">Lớp chưa có học viên.</p>
            @else
                <form method="post" action="{{ T::r('lop', $lop->id) }}" style="display:grid;gap:16px" data-mot-lan="Đang mở…">@csrf<input type="hidden" name="viec" value="mo"><input type="hidden" name="bai" value="{{ $k }}">
                    <div class="field" style="max-width:380px"><label for="cach">Phần Nghe</label><select class="input" id="cach" name="nghe_chung"><option value="">Mỗi học viên nghe bằng tai nghe</option><option value="1">Nghe chung qua loa của lớp</option></select></div>
                    <div><button class="btn amber to">Mở bài cho lớp</button></div></form>
            @endif
        </section>
    @endif
    @foreach ($rieng as $b => $ds)
        @if ($ds)
            <section class="card hop"><h2>Thi lại và làm bù: {{ HocPhan::BAI[$b] }}</h2>
                <p class="muted" style="margin-top:4px">Dùng đề khác. Thi lại sau ít nhất 7 ngày, mỗi bài một lần.</p>
                <form method="post" action="{{ T::r('lop', $lop->id) }}" style="display:grid;gap:14px;margin-top:12px" data-mot-lan="Đang mở…">@csrf<input type="hidden" name="viec" value="mo"><input type="hidden" name="loai" value="lai"><input type="hidden" name="bai" value="{{ $b }}">
                    <div style="display:grid;gap:8px">@foreach ($ds as $x)<label class="cum"><input type="checkbox" name="gds[]" value="{{ $x['g']->id }}" @disabled($x['tu']) @checked(!$x['tu'] && $x['viec'] === 'bu') style="width:18px;height:18px"> <b>{{ $x['g']->name }}</b> <span class="muted s14">{{ $x['viec'] === 'bu' ? 'làm bù' : ($x['tu'] ? 'thi lại từ ngày ' . Kt::ngay($x['tu']) : 'thi lại') }}</span></label>@endforeach</div>
                    <div><button class="btn ghost">Mở buổi cho người đã chọn</button></div></form>
            </section>
        @endif
    @endforeach
@endif

@if ($choCham && !$mo)<p class="alert goi-y" role="status" data-kt-cham-sot data-url="{{ T::r('cham-sot', $lop->id, false) }}">AI đang chấm bài viết, còn {{ $choCham }} bài. Bạn làm việc khác được.</p>@endif
@if ($xem)
    @if ($buoi->count() > 1)
        <nav class="cum" aria-label="Chọn buổi">@foreach ($buoi as $b)<a class="btn sm {{ $b->id === $xem->id ? '' : 'ghost' }}" href="{{ T::r('lop', ['id' => $lop->id, 'buoi' => $b->id]) }}">{{ HocPhan::BAI[$b->bai] }}{{ $b->loai === 'lai' ? ', thi lại' : '' }}, {{ Kt::ngay($b->mo_luc) }}</a>@endforeach</nav>
    @endif
    <div class="hai2">
        <section class="card hop"><div class="hang"><h2>Kết quả {{ HocPhan::BAI[$xem->bai] }}{{ $xem->loai === 'lai' ? ', thi lại' : '' }}</h2>@if ($kq['tb'] !== null)<span class="muted s14">Trung bình {{ Kt::so($kq['tb']) }}%</span>@endif</div>
            <div class="tl"><table class="tbl"><thead><tr><th>Học viên</th>@foreach (Cham::KY_NANG as $t)<th>{{ explode(',', $t)[0] }}</th>@endforeach<th>Tổng</th><th>Kết quả</th></tr></thead><tbody>
            @foreach ($kq['lam'] as $l)
                @php $d = json_decode($l->diem, true); @endphp
                <tr><td><a href="{{ T::r('bai', $l->id) }}"><b>{{ $l->name }}</b></a>@if ($l->roi_man > 2)<br><span class="s13 chu-sai">rời trang {{ $l->roi_man }} lần</span>@endif</td>
                    @foreach (Cham::KY_NANG as $k => $_)
                        @php [$a, $m] = $d['kn'][$k] ?? [0, 0]; $ch = $k === 'viet' && $l->phan_tram === null; @endphp
                        <td class="num {{ !$ch && $m && $a / $m < 0.5 ? 'chu-sai' : '' }}">{{ $ch ? '…' : Kt::so($a) }}</td>
                    @endforeach
                    <td class="num"><b>{{ $l->phan_tram === null ? '…' : Kt::so($d['tong']) }}</b></td>
                    <td>{{ $l->cho_gv ? T::chip('Chờ bạn xem', 'gray') : ($l->phan_tram === null ? T::chip('Đang chấm viết', 'gray') : T::muc((float) $l->phan_tram)) }}</td></tr>
            @endforeach
            @foreach ($kq['vang'] as $g)<tr><td><b>{{ $g->name }}</b></td><td colspan="5" class="muted">Không làm bài</td><td>{{ T::chip('Làm bù bằng đề khác', 'gray') }}</td></tr>@endforeach
            </tbody></table></div></section>
        <section class="card hop"><h2>Cả lớp còn yếu</h2>
            <div style="margin-top:10px">@forelse ($kq['yeu'] as [$t, $p, $b])<div style="padding:8px 0"><div class="hang s14"><span>{{ $t }}{{ $b ? ', bài ' . $b : '' }}</span><b class="num">{{ $p }}% đúng</b></div><div class="thanh" style="margin-top:6px"><i style="width:{{ $p }}%"></i></div></div>@empty<p class="muted">Không có phần nào dưới 60% (tính từ 3 người làm trở lên).</p>@endforelse</div>
            @if ($kq['yeu'])<p class="muted s14" style="margin-top:10px">Nên ôn 10 phút đầu buổi sau.</p>@endif</section>
    </div>
@endif
