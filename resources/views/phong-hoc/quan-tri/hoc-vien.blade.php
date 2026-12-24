@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', 'Học viên')
@section('trang')
<div class="wrap trang">
    <div class="hang"><h1>Học viên</h1><form class="cum" method="get" role="search"><label for="tim" class="sr-only">Tìm học viên</label><input class="input" id="tim" name="tim" placeholder="Tên hoặc mã" value="{{ $tim }}"><button class="btn ghost">Tìm</button></form></div>
    @if ($loc)<p class="muted">Chỉ hiện người không ở lớp nào. <a href="{{ route('admin.kt.hoc-vien') }}">Hiện tất cả</a></p>@endif
    <section class="card hop20"><div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Mã</th><th>Lớp</th><th></th></tr></thead><tbody>
    @forelse ($ds as $u)<tr><td><b>{{ $u->name }}</b>{{ $u->active ? '' : ' (đã khoá)' }}</td><td class="num">{{ $u->ma ?: '–' }}</td><td>@forelse ($lop[$u->id] ?? [] as $l){{ $l->ten }}{{ $l->trang_thai === 'bao_luu' ? ' (bảo lưu)' : '' }}<br>@empty<span class="muted">Chưa có lớp{{ $u->class_name ? ', lớp cũ ' . $u->class_name : '' }}</span>@endforelse</td><td><a class="btn ghost sm" href="{{ route('admin.kt.mot-hoc-vien', $u->id) }}">Quyền và lớp</a></td></tr>
    @empty<tr><td colspan="4">Không tìm thấy học viên.</td></tr>@endforelse</tbody></table></div>
    @if ($ds->hasPages())<nav class="cum" style="margin-top:14px" aria-label="Trang">@if ($ds->previousPageUrl())<a class="btn ghost sm" href="{{ $ds->previousPageUrl() }}">Trang trước</a>@endif<span class="muted s14">Trang {{ $ds->currentPage() }} / {{ $ds->lastPage() }}</span>@if ($ds->nextPageUrl())<a class="btn ghost sm" href="{{ $ds->nextPageUrl() }}">Trang sau</a>@endif</nav>@endif</section>
</div>
@endsection
