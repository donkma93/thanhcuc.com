@extends('thi-thu-b1.quan-tri.khung')
@section('tieu-de', 'Kho đề')
@section('trang')
@php use App\ThiThuB1\Kho; @endphp
<div class="wrap trang">
    <div><h1>Kho đề</h1><p class="muted" style="margin-top:4px">{{ count($de) }} đề, học viên đang thấy {{ count($de) - count(array_intersect_key($an, array_column($de, null, 'id'))) }}. Ẩn đề thì kết quả cũ của học viên vẫn giữ nguyên.</p></div>
    <section class="card scroll-x">
        <table class="tbl">
            <thead><tr><th>Đề</th><th>Phần</th><th>Đã thi</th><th>Đã luyện</th><th>Học viên</th><th></th></tr></thead>
            <tbody>
                @forelse ($de as $e)
                    @php $a = array_key_exists($e['id'], $an); @endphp
                    <tr>
                        <td><a href="{{ route('admin.thi-thu-b1.xem-de', $e['id']) }}" style="font-weight:600">{{ $e['title'] }}</a><div class="muted s13">{{ $e['subtitle'] }}</div>@if ($a)<div class="s13" style="color:var(--amber-ink);max-width:52ch">{{ $an[$e['id']] }}</div>@endif</td>
                        <td class="s13">{{ Kho::tronDe($e) ? 'Trọn đề' : 'Chỉ luyện từng phần' }}<div class="muted num">{{ Kho::soCau($e) }} câu</div></td>
                        <td class="num">{{ $thi[$e['id']] ?? 0 }}</td>
                        <td class="num">{{ $luyen[$e['id']] ?? 0 }}</td>
                        <td><span class="chip {{ $a ? 'gray' : 'green' }}">{{ $a ? 'Đang ẩn' : 'Đang hiện' }}</span></td>
                        <td class="kl">@include('thi-thu-b1.quan-tri.an-hien', ['e' => $e, 'a' => $a])</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Chưa có đề nào trên máy chủ.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
    <section class="card hop20">
        <h2 class="h18">Đề Luyện Viết ({{ count($viet) }})</h2>
        <div style="margin-top:8px">
            @foreach ($viet as $t)
                <details style="border-bottom:1px solid var(--line);padding:8px 0"><summary><b>{{ $t['ten'] }}</b> · {{ $t['code'] }} · {{ $t['topic'] }}</summary>@include('thi-thu-b1.quan-tri.de-viet', ['t' => $t])</details>
            @endforeach
        </div>
    </section>
</div>
@endsection
