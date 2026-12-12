@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Lớp học')
@section('noi-dung')
@php
    use App\ThiThuB1\{Db, Hien as H, ThongKe as T};
    $nay = Db::bayGio()->setTime(12, 0)->getTimestamp();
@endphp
@include('thi-thu-b1.phong.dau', ['o' => 'gv.lop'])
<main class="wrap trang">
    <div class="hang" style="gap:12px;align-items:flex-end">
        <div><h1>Lớp học</h1><p class="muted" style="margin-top:4px">Mức sẵn sàng từng kỹ năng của mỗi học viên: trung bình 3 lần thi thử gần nhất (chưa thi thì theo bài luyện).</p></div>
        @if (count($lop) > 1)
            <nav aria-label="Chọn lớp" class="cum" style="gap:6px">@foreach ($lop as $c)<a href="{{ route('thi-thu-b1.gv.lop') }}?lop={{ rawurlencode($c) }}" class="btn sm {{ $c === $cur ? '' : 'ghost' }}" @if ($c === $cur) aria-current="page" @endif>{{ $c ?: 'Chưa xếp lớp' }}</a>@endforeach</nav>
        @endif
    </div>
    @if (!$hang)
        <div class="card hop"><p class="muted">Chưa có học viên. Tạo tài khoản ở trang <a href="{{ route('thi-thu-b1.gv.hoc-vien') }}">Học viên</a>.</p></div>
    @else
        <section class="card hop20" aria-labelledby="tong-lop">
            <h2 id="tong-lop" class="h18">Lớp {{ $cur ?: 'chưa xếp lớp' }} · {{ count($hang) }} học viên · {{ $hd7 }} hoạt động trong 7 ngày</h2>
            <div class="spark-grid" style="margin-top:12px">
                @foreach (T::KY_NANG as $k => $ten)
                    @php $lv = T::muc($tb[$k]); @endphp
                    <div class="fb">
                        <div class="hang" style="gap:6px;align-items:center"><b class="kl">{{ $ten }}</b><span class="chip {{ $lv['cls'] }}">{{ H::icon($lv['icon'], 13) }} {{ $lv['label'] }}</span></div>
                        <div class="head num" style="font-size:24px;font-weight:600;margin-top:4px">{{ T::pc($tb[$k]) }}</div>
                        <div class="muted" style="font-size:12.5px">Trung bình lớp</div>
                    </div>
                @endforeach
            </div>
            @if ($yeuLop)
                <p style="margin-top:14px;font-size:14.5px">{{ H::icon('alert', 15, $yeuLop[1]['pct'] < T::AN_TOAN ? 'var(--red)' : 'var(--muted)') }} Phần yếu nhất của lớp: <b>{{ T::PHAN[$yeuLop[0]] }}</b> — đúng {{ T::pc($yeuLop[1]['pct']) }} ({{ $yeuLop[1]['correct'] }}/{{ $yeuLop[1]['total'] }} câu). Gợi ý cho buổi học tới.</p>
            @endif
        </section>
        <section class="card scroll-x" style="padding:8px">
            <table class="tbl">
                <thead><tr><th>Học viên</th><th>Thi thử</th><th>Luyện</th><th>Hoạt động gần nhất</th><th>Ngày thi</th>@foreach (T::KY_NANG as $ten)<th>{{ $ten }}</th>@endforeach<th>Phần yếu nhất</th><th></th></tr></thead>
                <tbody>
                    @foreach ($hang as $h)
                        <tr>
                            <td style="font-weight:600"><a href="{{ route('thi-thu-b1.gv.mot-hoc-vien', $h['s']->id) }}">{{ $h['s']->name }}</a></td>
                            <td class="num">{{ count($h['hist']) }}</td>
                            <td class="num">{{ $h['luyen'] }}</td>
                            <td class="num kl">@if ($h['cuoi']){{ H::ngay($h['cuoi']) }}@else<span class="muted">chưa vào</span>@endif</td>
                            <td class="num kl">@if ($h['s']->exam_date){{ H::vn($h['s']->exam_date) }} <span class="muted">({{ round((Db::ngay(H::ngay($h['s']->exam_date, 10) . ' 12:00')->getTimestamp() - $nay) / 86400) }} ngày)</span>@else<span class="muted">—</span>@endif</td>
                            @foreach (T::KY_NANG as $k => $_)
                                @php $v = $h['sanSang'][$k]['pct']; $lv = T::muc($v); @endphp
                                <td class="num">@if ($v === null)<span class="muted">—</span>@else<span class="chip {{ $lv['cls'] }}" title="{{ $lv['label'] }}">@if ($lv['cls'] !== 'green'){{ H::icon('alert', 12) }}@endif{{ T::pc($v) }}</span>@endif</td>
                            @endforeach
                            <td>@if ($h['yeu']){{ T::PHAN[$h['yeu'][0]] }} <span class="muted num">({{ T::pc($h['yeu'][1]['pct']) }})</span>@else<span class="muted">—</span>@endif</td>
                            <td class="kl">@if ($h['baiCuoi'])<a class="s14" href="{{ route('thi-thu-b1.ket-qua', $h['baiCuoi']) }}">Bài gần nhất</a>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</main>
@endsection
