@extends('layouts.app')

@section('title', 'Thi thử tiếng Đức B1 | Thanh Cúc')
@section('description', 'Thi thử và luyện tiếng Đức B1 trực tuyến cho học viên Thanh Cúc: thi trọn đề, luyện từng phần, luyện viết có AI chấm, phiếu điểm chi tiết.')

@section('content')
<section class="b1-dau">
    <div class="container">
        <h1>Thi thử tiếng Đức B1</h1>
        <p>Làm đề Đọc, Nghe, Viết ngay trên máy tính hoặc điện thoại, có điểm và giải thích sau khi nộp. Dành cho học viên của trung tâm, đăng nhập bằng họ tên và mã PIN được cấp.</p>
        @unless ($daMo)
            <p class="b1-bao" role="status"><i class="fas fa-clock me-2"></i>Phòng thi sắp mở. Trung tâm sẽ báo cho các lớp khi bắt đầu.</p>
        @endunless
    </div>
</section>

<section class="b1-than">
    <div class="container">
        <div class="b1-luoi">
            @foreach ($muc as $khoa => $m)
                <article class="b1-the" id="{{ $khoa }}">
                    <i class="fas {{ $m['icon'] }} b1-icon" aria-hidden="true"></i>
                    <h2>{{ $m['ten'] }}</h2>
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
        <p class="b1-nho">Bài luyện theo cấu trúc phần thi viết của kỳ thi B1, dùng để ôn tập trong trung tâm. Kết quả không thay thế chứng chỉ.</p>
    </div>
</section>
@endsection
