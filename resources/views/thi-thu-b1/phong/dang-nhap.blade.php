@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Đăng nhập phòng thi ' . App\ThiThuB1\Cap::ten())
@section('noi-dung')
<main class="vao">
    <section class="hero"><div>
        <h1>Phòng thi thử {{ App\ThiThuB1\Cap::ten() }}</h1>
        <p style="margin-top:12px;font-size:17px">Đủ phần thi viết như ngày thi thật: 60 câu Đọc, Ngữ pháp, Nghe và một bài Viết. Cần 135 trên 225 điểm để đạt.</p>
    </div></section>
    <section class="o"><div style="width:100%;max-width:400px">
        {{ App\ThiThuB1\Hien::logo() }}
        <h2 style="font-size:28px;margin-top:28px">Đăng nhập</h2>
        <p class="muted" style="margin:6px 0 24px">Dùng họ tên và mã PIN trung tâm đã cấp.</p>
        <form method="post" action="{{ route('thi-thu-b1.dang-nhap') }}" style="display:flex;flex-direction:column;gap:16px" data-mot-lan="Đang vào…">
            @csrf
            @if ($ve)<input type="hidden" name="ve" value="{{ $ve }}">@endif
            <div class="field"><label for="name">Họ tên</label><input class="input" id="name" name="name" autocomplete="username" required placeholder="Ví dụ: Nguyễn Thu Hà" value="{{ old('name') }}"></div>
            <div class="field"><label for="pin">Mã PIN</label><input class="input num" id="pin" name="pin" type="password" inputmode="numeric" autocomplete="current-password" required placeholder="4–8 chữ số"></div>
            @if (session('b1_loi'))<p class="alert err" role="alert">{{ session('b1_loi') }}</p>@endif
            <button class="btn to" type="submit">Vào phòng thi</button>
        </form>
        <p class="muted s13" style="margin-top:18px">Dành cho học viên và giáo viên của trung tâm. <a href="{{ route('thi-thu-b1.quy-dinh') }}">Quy định sử dụng và dữ liệu</a> · <a href="{{ route('home') }}">Về trang Thanh Cúc</a></p>
    </div></section>
</main>
@endsection
