@extends(App\ThiThuB1\Hien::khung())
@section('tieu-de', 'Bài cần chấm')
@section('muc', 'gv.index')
@section('trang')
@php use App\ThiThuB1\{AiCham, Cham, Kho}; $ai = AiCham::bat(); @endphp
<div class="wrap trang" @if (count($sotAi)) data-sot-ai='@json($sotAi->map(fn ($id) => App\ThiThuB1\Hien::r('ai', $id, false)))' @endif>
    <div>
        <h1>Bài cần chấm</h1>
        <p class="muted" style="margin-top:4px">{{ $cho }} bài Viết đang chờ. Trắc nghiệm đã được chấm tự động.{{ App\ThiThuB1\Cap::b2() ? ' Bài Viết B2 do giáo viên chấm, AI chưa chấm B2.' : ($ai ? ' Bài Viết được AI chấm ngay khi nộp; giáo viên chỉ cần xem lại khi muốn.' : ' AI chấm Viết chưa bật (xem THI_THU_B1_GUIDE.md).') }}</p>
    </div>
    <section class="card scroll-x" style="padding:8px">
        <table class="tbl">
            <thead><tr><th>Học viên</th><th>Lớp</th><th>Đề</th><th>Nộp lúc</th><th>Trắc nghiệm</th><th>Số từ</th><th>Viết</th><th></th></tr></thead>
            <tbody>
                @forelse ($ds as $a)
                    @php $co = isset($a->s['writing']); @endphp
                    <tr>
                        <td style="font-weight:600">{{ $a->name }} @if ($a->retake)<span class="chip gray" title="Lần này là {{ $a->retake }}: không tính vào tiến bộ">Thi lại</span>@endif</td>
                        <td>{{ $a->class_name }}</td>
                        <td>{{ Kho::de($a->exam_id)['title'] ?? $a->exam_id }}</td>
                        <td class="num">{{ $a->submitted_at }}</td>
                        <td class="num">{{ Cham::so($a->s['mc']) }}/180</td>
                        <td class="num">{{ AiCham::soTu((string) $a->writing) }}</td>
                        <td>
                            @if ($co)<span class="cum kl" style="gap:4px;flex-wrap:nowrap"><span class="chip green num">{{ Cham::so($a->s['writing']) }}/45</span>@if ($a->boiAi)<span class="chip gray" title="Do AI chấm">AI</span>@endif</span>
                            @elseif ($a->ai_note)<span class="chip red" title="{{ $a->ai_note }}">AI lỗi · chờ GV</span>
                            @else<span class="chip amber">{{ $ai ? 'AI đang chấm' : 'Chờ chấm' }}</span>@endif
                        </td>
                        <td class="kl"><a class="btn sm {{ $co ? 'ghost' : '' }}" href="{{ App\ThiThuB1\Hien::r('gv.cham', $a->id) }}">{{ $co ? 'Sửa điểm' : 'Chấm' }}</a> <a class="s14" href="{{ App\ThiThuB1\Hien::r('ket-qua', $a->id) }}">Phiếu</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">Chưa có bài nộp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@endsection
