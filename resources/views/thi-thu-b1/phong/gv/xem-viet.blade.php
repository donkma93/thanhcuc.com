@extends(App\ThiThuB1\Hien::khung())
@section('tieu-de', 'Bài Luyện Viết')
@section('muc', 'gv.luyen-viet')
@section('trang')
@php use App\ThiThuB1\{AiCham, Hien as H}; @endphp
<div class="wrap trang">
    <div>
        <a class="ve" href="{{ H::r('gv.luyen-viet') }}">{{ H::icon('back', 16) }} Bài Luyện Viết</a>
        <h1 style="margin-top:6px">{{ $chu->name ?? '' }} · {{ isset($t) ? $t['ten'] . ' (' . $t['code'] . ')' : $b->task_id }}</h1>
        <p class="muted">{{ $b->created_at }} · {{ AiCham::soTu($b->text) }} từ · {{ $b->points !== null ? $b->points . '/45 điểm' : 'Chưa chấm' . ($b->error ? ': ' . $b->error : '') }}</p>
    </div>
    @if ($t)<details class="card hop20"><summary class="dam">Đề: {{ $t['topic'] }}</summary>@include('thi-thu-b1.quan-tri.de-viet', ['t' => $t])</details>@endif
    <section class="card hop20"><h2 class="h18">Bài học viên viết</h2><div class="paper dong" style="padding:18px;margin-top:10px" lang="de">{{ $b->text }}</div></section>
    @if ($g)<section class="card hop20" style="display:grid;gap:12px"><h2 class="h18">Nhận xét</h2>@include('thi-thu-b1.phong.manh.nhan-xet', ['g' => $g, 'y' => $t['points'] ?? [], 'bai' => $b->text])</section>@endif
</div>
@endsection
