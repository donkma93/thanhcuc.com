{{-- Trang chung "Thi thử tiếng Đức": chọn trình độ B1 hoặc B2. Menu trên web dẫn vào đây --}}
@extends('layouts.app')

@section('title', 'Thi thử tiếng Đức B1 · B2 | Thanh Cúc')
@section('description', 'Thi thử và luyện tiếng Đức telc B1, B2 trực tuyến cho học viên Thanh Cúc: thi trọn đề, luyện từng phần, phiếu điểm chi tiết.')

@section('content')
<section class="b1-dau">
    <div class="container">
        <h1>Thi thử tiếng Đức&nbsp;B1 · B2</h1>
        <p>Chọn trình độ bạn đang ôn. Làm đề như ngày thi thật ngay trên máy tính hoặc điện thoại, nộp bài là có điểm, đáp án và lời giải thích bằng tiếng Việt.</p>
    </div>
</section>

<section class="b1-than">
    <div class="container">
        <h2 class="b1-tieu-de">Bạn đang ôn trình độ nào?</h2>
        <div class="b1-luoi">
            <article class="b1-the">
                <i class="fas fa-file-signature b1-icon" aria-hidden="true"></i>
                <h3>Thi thử B1</h3>
                <p>Đề theo cấu trúc telc Zertifikat Deutsch B1: Đọc, Ngữ pháp, Nghe, Viết. Có bài chẩn đoán 30 câu và Luyện Viết.</p>
                <a class="b1-nut" href="{{ route('thi-thu-b1.index', ['capdo' => 'b1']) }}">Vào thi thử B1</a>
            </article>
            @if (App\ThiThuB1\Kho::coCap('b2'))
                <article class="b1-the">
                    <i class="fas fa-file-signature b1-icon" aria-hidden="true"></i>
                    <h3>Thi thử B2</h3>
                    <p>Đề theo cấu trúc telc Deutsch B2: Đọc, Ngữ pháp, Nghe, Viết (chọn 1 trong 2 đề, ít nhất 150 từ). Có bài luyện từng phần.</p>
                    <a class="b1-nut" href="{{ route('thi-thu-b1.index', ['capdo' => 'b2']) }}">Vào thi thử B2</a>
                </article>
            @endif
            @if (App\KiemTra\Kt::daMo())
                <article class="b1-the">
                    <i class="fas fa-door-open b1-icon" aria-hidden="true"></i>
                    <h3>Kiểm tra tại lớp A1 – B1</h3>
                    <p>Bài kiểm tra và Thi cuối của lớp đang học, từ A1.1 đến B1.2. Giáo viên đọc mã phòng tại lớp.</p>
                    <a class="b1-nut" href="{{ route('kt.vao') }}">Vào Phòng học &amp; thi</a>
                </article>
            @endif
        </div>
        <div class="b1-duoi">
            <p><strong>Chưa có tài khoản?</strong> Học viên đang học nhận mã PIN từ giáo viên. Nếu bạn chưa học tại trung tâm, <a href="{{ route('contact') }}">liên hệ để được tư vấn</a>.</p>
        </div>
    </div>
</section>
@endsection
