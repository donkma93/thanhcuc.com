@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Luyện Viết')
@section('noi-dung')
@php $ai = App\ThiThuB1\AiCham::bat(); @endphp
@include('thi-thu-b1.phong.dau', ['o' => 'luyen-viet'])
<main class="wrap trang">
    <div>
        <h1>Luyện Viết · {{ $tong }} đề</h1>
        <p class="muted" style="margin-top:4px;max-width:760px">
            Mỗi đề là một lá thư theo đúng dạng telc B1: đọc thư, viết thư trả lời đủ 4 ý, khoảng 30 phút.
            {{ $ai ? 'Nộp xong AI chấm ngay theo 3 tiêu chí telc (điểm /45), chỉ ra ý còn thiếu và lỗi cần sửa.' : 'AI chấm chưa bật: bài vẫn được lưu để giáo viên xem.' }}
            Bạn đã viết {{ count($tot) }}/{{ $tong }} đề.@if ($ai && $con !== null) Mỗi ngày được AI chấm {{ \App\ThiThuB1\CaiDat::vietMoiNgay() }} bài (hôm nay còn {{ $con }}).@endif
        </p>
    </div>
    <nav class="cum" style="gap:6px" aria-label="Lọc theo chủ đề">
        <a href="{{ route('thi-thu-b1.luyen-viet') }}" class="chip {{ $cd ? 'gray' : 'amber' }}">Tất cả</a>
        @foreach ($chuDe as $c)<a href="{{ route('thi-thu-b1.luyen-viet', ['cd' => $c]) }}" class="chip {{ $cd === $c ? 'amber' : 'gray' }}">{{ $c }}</a>@endforeach
    </nav>
    <div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">
        @foreach ($de as $t)
            <a href="{{ route('thi-thu-b1.viet', $t['id']) }}" class="card" style="padding:18px;text-decoration:none;color:inherit;display:grid;gap:8px">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start"><span><b style="font-size:16px">{{ $t['ten'] }}</b><span class="muted s13" style="display:block">{{ $t['code'] }} · {{ $t['topic'] }}</span></span>
                    @if (isset($tot[$t['id']]))<span class="chip green num">{{ $tot[$t['id']] }}/45</span>@else<span class="chip gray">{{ array_key_exists($t['id'], $tot) ? 'Đã viết' : 'Chưa viết' }}</span>@endif
                </div>
                <span class="serif" style="font-size:15px">{{ preg_replace('/:$/', '.', $t['intro']) }}</span>
                <span class="muted s13">{{ implode(' · ', $t['points']) }}</span>
            </a>
        @endforeach
    </div>
</main>
@endsection
