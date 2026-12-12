@extends(App\ThiThuB1\Hien::khung())
@section('tieu-de', $s->name)
@section('muc', 'gv.lop')
@section('trang')
@php use App\ThiThuB1\{Cham, Hien as H, Kho, ThongKe as T}; @endphp
<div class="wrap trang">
    <div>
        <a class="ve" href="{{ App\ThiThuB1\Hien::r('gv.lop') }}?lop={{ rawurlencode($s->class_name) }}">{{ H::icon('back', 16) }} Lớp {{ $s->class_name ?: 'chưa xếp lớp' }}</a>
        <h1 style="margin-top:6px">{{ $s->name }} @if (!$s->active)<span class="chip red" style="vertical-align:middle">Đã khoá</span>@endif</h1>
    </div>
    <section class="card hop20" style="display:grid;gap:10px">
        <h2 class="h18">Tài khoản</h2>
        <p class="muted s14">Học viên quên mã PIN: bấm "Đặt lại PIN" rồi đưa mã mới. Học viên nghỉ học hoặc học xong: "Khoá tài khoản" (kết quả vẫn giữ để báo cáo, mở lại được).</p>
        <div>@include('thi-thu-b1.phong.manh.viec-tai-khoan', ['u' => $s, 've' => App\ThiThuB1\Hien::r('gv.mot-hoc-vien', $s->id)])</div>
    </section>
    @include('thi-thu-b1.phong.manh.tien-bo', ['ten' => 'Tiến bộ'])
    <section class="card scroll-x hop20">
        <h2 class="h18">Các lần thi thử</h2>
        @if (!count($lan))
            <p class="muted" style="margin-top:8px">Chưa nộp đề nào.</p>
        @else
            <table class="tbl" style="margin-top:8px">
                <thead><tr><th>Đề</th><th>Nộp lúc</th><th>Đọc</th><th>Ngữ pháp</th><th>Nghe</th><th>Viết</th><th></th></tr></thead>
                <tbody>
                    @foreach ($lan as $a)
                        <tr>
                            <td style="font-weight:600">{{ Kho::de($a->exam_id)['title'] ?? $a->exam_id }} @if ($a->retake)<span class="chip gray" title="Lần này là {{ $a->retake }}: không tính vào tiến bộ">Thi lại</span>@endif</td>
                            <td class="num">{{ $a->submitted_at }}</td>
                            <td class="num">{{ Cham::so($a->s['lesen']) }}/75</td><td class="num">{{ Cham::so($a->s['sprach']) }}/30</td><td class="num">{{ Cham::so($a->s['hoeren']) }}/75</td>
                            <td>@if (isset($a->s['writing']))<span class="num">{{ Cham::so($a->s['writing']) }}/45</span>@else<a class="btn sm" href="{{ App\ThiThuB1\Hien::r('gv.cham', $a->id) }}">Chấm</a>@endif</td>
                            <td><a href="{{ App\ThiThuB1\Hien::r('ket-qua', $a->id) }}">Mở bài</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
    <div style="display:grid;gap:20px;grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr))">
        <section class="card hop20">
            <div class="hang"><h2 class="h18">Luyện gần đây</h2><a class="s14" href="{{ H::r('gv.luyen-viet', ['hv' => $s->id]) }}">Bài Luyện Viết</a></div>
            @if (!count($luyen))<p class="muted" style="margin-top:8px">Chưa luyện phần nào.</p>
            @else<table class="tbl" style="margin-top:8px"><tbody>@foreach ($luyen as $p)<tr><td>{{ Kho::ma(Kho::de($p->exam_id), $p->exam_id) }} · {{ T::PHAN[$p->part_id] ?? $p->part_id }}</td><td class="num">{{ $p->correct }}/{{ $p->total }}</td><td class="num muted">{{ substr($p->created_at, 5, 11) }}</td></tr>@endforeach</tbody></table>@endif
        </section>
        <section class="card hop20">
            <h2 class="h18">Bộ ôn · {{ array_sum(array_map(fn ($g) => count($g['sai']), $on)) }} câu đang sai, {{ array_sum(array_map(fn ($g) => count($g['dung']), $on)) }} câu đã đúng</h2>
            @php $on = array_filter($on, fn ($g) => $g['sai']); @endphp
            @if (!$on)<p class="muted" style="margin-top:8px">Không có câu nào đang sai.</p>
            @else<ul class="s14" style="margin:8px 0 0;padding-left:18px;display:grid;gap:4px">@foreach ($on as $g)<li>{{ Kho::ma(Kho::de($g['exam_id'])) }} · {{ T::PHAN[$g['part_id']] }}: câu sai {{ implode(', ', $g['sai']) }}</li>@endforeach</ul>@endif
        </section>
    </div>
</div>
@endsection
