@extends('layouts.app')

@section('title', 'Thi thử tiếng Đức ' . App\ThiThuB1\Cap::ten() . ' | Thanh Cúc')
@section('description', 'Thi thử và luyện tiếng Đức ' . App\ThiThuB1\Cap::ten() . ' trực tuyến cho học viên Thanh Cúc: thi trọn đề, luyện từng phần, luyện viết có AI chấm, phiếu điểm chi tiết.')

@section('content')
<section class="b1-dau">
    <div class="container b1-dau-luoi">
        <div>
            @php $b2 = App\ThiThuB1\Cap::b2(); @endphp
            @include('thi-thu-b1.phong.manh.chon-cap', ['toi' => true])
            <h1>Thi thử tiếng Đức&nbsp;{{ App\ThiThuB1\Cap::ten() }}</h1>
            <p>Làm đề như ngày thi thật ngay trên máy tính hoặc điện thoại. Nộp bài là có điểm, đáp án và lời giải thích bằng tiếng Việt.</p>
            @if ($daMo)
                <div class="b1-hai-nut"><a class="b1-nut b1-nut-vang" href="{{ route('thi-thu-b1.vao', 'thi-thu') }}">Vào thi thử</a>@if ($b2)<a class="b1-nut b1-nut-trong" href="{{ route('thi-thu-b1.vao', 'luyen-tung-phan') }}">Luyện từng phần</a>@else<a class="b1-nut b1-nut-trong" href="{{ route('thi-thu-b1.vao', 'chan-doan') }}">Làm bài chẩn đoán 30 câu</a>@endif</div>
            @else
                <p class="b1-bao" role="status"><i class="fas fa-clock me-2"></i>Phòng thi sắp mở. Trung tâm sẽ báo cho các lớp khi bắt đầu.</p>
            @endif
        </div>
        {{-- Hình minh hoạ phòng thi, không phải đề thật --}}
        <div class="b1-may" aria-hidden="true">
            <div class="b1-may-dau"><b>{{ App\ThiThuB1\Cap::ten() }}</b><span class="dang">Đọc 1</span><span>Đọc 2</span><span>Đọc 3</span><em>74:20</em></div>
            <div class="b1-may-than">
                <div><strong>Markt am Samstag</strong><i></i><i></i><i class="ngan"></i><i></i><i class="vang"></i><i></i><i class="ngan"></i></div>
                <div><p><u>1</u><b>a</b><b class="chon">b</b><b>c</b></p><p><u>2</u><b class="chon">a</b><b>b</b><b>c</b></p><p><u>3</u><b>a</b><b>b</b><b class="chon">c</b></p><p><u>4</u><b>a</b><b>b</b><b>c</b></p></div>
            </div>
            <div class="b1-may-diem"><span>Đạt</span><strong>172 / 225</strong></div>
        </div>
    </div>
</section>

<section class="b1-cau-truc">
    <div class="container">
        <h2>Phần thi viết có 225 điểm, cần 135 điểm để đạt</h2>
        <div class="b1-thuoc">
            @foreach ([['Đọc', 75, '20 câu'], ['Ngữ pháp', 30, '20 câu'], ['Nghe', 75, '20 câu'], ['Viết', 45, $b2 ? '1 lá thư, chọn 1 trong 2 đề' : '1 lá thư']] as $i => [$ten, $diem, $tin])
                <div class="b1-k{{ $i }}" style="flex:{{ $diem }} 1 0"><b>{{ $diem }}</b><span>{{ $ten }}</span><small>{{ $tin }}</small></div>
            @endforeach
        </div>
        @if ($b2)
            <p>Đọc và Ngữ pháp 90 phút, Nghe khoảng 20 phút (mỗi bài nghe phát một lần), Viết 30 phút, ít nhất 150 từ. Bài Viết chấm theo 3 tiêu chí như kỳ thi telc Deutsch B2.</p>
        @else
            <p>Đọc và Ngữ pháp 90 phút, Nghe khoảng 30 phút, Viết 30 phút. Bài Viết chấm theo 3 tiêu chí của thang điểm Zertifikat Deutsch B1.</p>
        @endif
    </div>
</section>

<section class="b1-than">
    <div class="container">
        <h2 class="b1-tieu-de">Bạn muốn làm gì hôm nay?</h2>
        <div class="b1-luoi">
            @foreach ($muc as $khoa => $m)
                <article class="b1-the{{ $loop->first ? ' b1-the-chinh' : '' }}" id="{{ $khoa }}">
                    <i class="fas {{ $m['icon'] }} b1-icon" aria-hidden="true"></i>
                    <h3>{{ $m['ten'] }}</h3>
                    <p>{{ $m['mo_ta'] }}</p>
                    @if ($daMo)
                        <a class="b1-nut" href="{{ route('thi-thu-b1.vao', $khoa) }}">{{ $m['nut'] }}</a>
                    @else
                        <span class="b1-nut b1-nut-tat">Sắp mở</span>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="b1-duoi">
            <p><strong>Chưa có tài khoản?</strong> Học viên đang học nhận mã PIN từ giáo viên. Nếu bạn chưa học tại trung tâm, <a href="{{ route('contact') }}">liên hệ để được tư vấn</a>.</p>
            @if ($daMo)
                <p id="giao-vien"><a href="{{ route('thi-thu-b1.vao', 'giao-vien') }}">Giáo viên đăng nhập</a></p>
            @endif
        </div>
        @if (App\ThiThuB1\Kho::coCap('b2'))
            <p class="b1-nho">{!! $b2 ? 'Đang ở B2. <a href="' . e(route('thi-thu-b1.index', ['capdo' => 'b1'])) . '">Chuyển sang thi thử B1 →</a>' : 'Có cả B2. <a href="' . e(route('thi-thu-b1.index', ['capdo' => 'b2'])) . '">Chuyển sang thi thử B2 →</a>' !!}</p>
        @endif
        <p class="b1-nho">Bài luyện theo cấu trúc phần thi viết của kỳ thi {{ App\ThiThuB1\Cap::ten() }}, dùng để ôn tập trong trung tâm. Kết quả không thay thế chứng chỉ.</p>
    </div>
</section>
@endsection
