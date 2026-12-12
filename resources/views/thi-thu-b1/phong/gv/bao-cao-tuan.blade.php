@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Báo cáo tuần')
@section('noi-dung')
@php use App\ThiThuB1\{Db, Hien as H, ThongKe as T}; @endphp
@include('thi-thu-b1.phong.dau', ['o' => 'gv.bao-cao-tuan'])
<main class="wrap trang">
    <div class="hang" style="gap:12px;align-items:flex-end">
        <div><h1>Báo cáo tuần</h1><p class="muted" style="margin-top:4px">Từ {{ $tu->format('d/m/Y') }} đến {{ $den->format('d/m/Y') }} · lập lúc {{ Db::bayGio()->format('H:i d/m/Y') }}</p></div>
        <div class="no-print cum" style="gap:6px">
            <a class="btn sm ghost" href="{{ route('thi-thu-b1.gv.bao-cao-tuan', ['tuan' => $lui + 1]) }}">{{ H::icon('back', 16) }} Tuần trước</a>
            @if ($lui)<a class="btn sm ghost" href="{{ route('thi-thu-b1.gv.bao-cao-tuan', ['tuan' => $lui - 1]) }}">Tuần sau {{ H::icon('arrow', 16) }}</a>@endif
            <button class="btn sm" type="button" data-in>In / lưu PDF</button>
        </div>
    </div>
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
        @foreach ($o as $ten => $so)<div class="card" style="padding:16px"><div class="muted s13">{{ $ten }}</div><div class="head num" style="font-size:22px;font-weight:600">{{ $so }}</div></div>@endforeach
    </div>
    @foreach ($lop as $k)
        <section class="card hop20">
            <h2 class="h18">Lớp {{ $k['ten'] ?: 'chưa xếp lớp' }} · {{ $k['hd'] }}/{{ $k['so'] }} học viên hoạt động</h2>
            <ul style="margin:10px 0 0;padding-left:20px;display:grid;gap:6px;font-size:14.5px">
                <li>{{ $k['luyen'] }} lượt luyện · {{ $k['thi'] }} đề thi thử@if ($k['mc'] !== null) · trắc nghiệm trung bình <b class="num">{{ round($k['mc']) }}/180</b> ({{ round($k['mc'] / 180 * 100) }}%)@endif.</li>
                @if ($k['yeu'])<li>Phần yếu nhất tuần này: <b>{{ T::PHAN[$k['yeu'][0]] }}</b> — đúng {{ T::pc($k['yeu'][1]['pct']) }}{{ $k['yeu'][1]['pct'] < T::AN_TOAN ? '. Nên dành thời gian cho phần này ở buổi học tới.' : '.' }}</li>@endif
                @if (count($k['nghi']))<li>{{ H::icon('alert', 14, 'var(--red)') }} Chưa làm bài nào trong tuần ({{ count($k['nghi']) }}): @foreach ($k['nghi'] as $s)<a href="{{ route('thi-thu-b1.gv.mot-hoc-vien', $s->id) }}">{{ $s->name }}</a>{{ $loop->last ? '.' : ', ' }}@endforeach</li>@endif
                @if (!$k['hd'])<li class="muted">Lớp chưa có hoạt động trong tuần.</li>@endif
            </ul>
        </section>
    @endforeach
    <p class="muted no-print s13">Bấm "In / lưu PDF" để gửi báo cáo cho ban giám đốc.</p>
</main>
@endsection
