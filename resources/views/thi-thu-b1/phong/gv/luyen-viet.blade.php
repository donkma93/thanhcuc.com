@extends(App\ThiThuB1\Hien::khung())
@section('tieu-de', 'Bài Luyện Viết')
@section('muc', 'gv.luyen-viet')
@section('trang')
@php use App\ThiThuB1\{AiCham, Hien as H}; @endphp
<div class="wrap trang">
    <div><h1>Bài Luyện Viết{{ $hv ? ' của ' . $hv : '' }}</h1><p class="muted" style="margin-top:4px">Bài học viên tự luyện và điểm AI chấm.@if ($hv) <a href="{{ H::r('gv.luyen-viet') }}">Xem tất cả</a>@endif</p></div>
    <section class="card scroll-x">
        <table class="tbl">
            <thead><tr><th>Lúc</th><th>Học viên</th><th>Lớp</th><th>Đề</th><th>Số từ</th><th>Điểm</th><th></th></tr></thead>
            <tbody>
                @forelse ($ds as $b)
                    <tr>
                        <td class="num kl">{{ H::ngay($b->created_at) }}</td><td><a href="{{ H::r('gv.mot-hoc-vien', $b->user_id) }}" style="font-weight:600">{{ $b->name }}</a></td><td>{{ $b->class_name }}</td>
                        <td>{{ $de[$b->task_id]['code'] ?? $b->task_id }}<span class="muted"> · {{ $de[$b->task_id]['topic'] ?? '' }}</span></td><td class="num">{{ AiCham::soTu($b->text) }}</td>
                        <td>@if ($b->points !== null)<span class="chip {{ $b->points >= 27 ? 'green' : 'amber' }} num">{{ $b->points }}/45</span>@else<span class="chip gray" title="{{ $b->error }}">Chưa chấm</span>@endif</td>
                        <td><a href="{{ H::r('gv.xem-viet', $b->id) }}">Xem</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="muted">Chưa có bài nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    @if ($ds->hasPages())<div class="cum">@if (!$ds->onFirstPage())<a class="btn sm ghost" href="{{ $ds->previousPageUrl() }}">Mới hơn</a>@endif @if ($ds->hasMorePages())<a class="btn sm ghost" href="{{ $ds->nextPageUrl() }}">Cũ hơn</a>@endif</div>@endif
</div>
@endsection
