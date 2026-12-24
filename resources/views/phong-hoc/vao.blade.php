@extends('phong-hoc.khung')
@section('tieu-de', 'Đăng nhập Phòng học & thi')
@section('noi-dung')
<main class="vao">
    <section class="hero" data-lon="A1"><div>
        <h1>Phòng học &amp; thi tiếng Đức</h1>
        <p style="margin-top:12px;font-size:17px">Đăng nhập xong là thấy đúng lớp của mình, không phải chọn trình độ.</p>
    </div></section>
    <section class="o"><div style="width:100%;max-width:400px">
        {{ App\KiemTra\Trang::logo() }}
        @if ($u)
            <h2 style="font-size:28px;margin-top:28px">Khu này sắp mở</h2>
            <p class="muted" style="margin:6px 0 20px">Chào {{ $u->name }}. Bài kiểm tra tại lớp A1 đến B1 đang chạy thử. Khu ôn telc B1, B2 vẫn dùng như trước.</p>
            @include('phong-hoc.manh.bao')
            <div class="cum" style="margin-top:16px"><a class="btn" href="{{ route('thi-thu.chon') }}">Vào khu ôn telc</a>
                <form method="post" action="{{ route('kt.dang-xuat') }}">@csrf<button class="btn ghost">Đổi tài khoản</button></form></div>
        @elseif (!$co)
            <h2 style="font-size:28px;margin-top:28px">Khu này sắp mở</h2>
            <p class="muted" style="margin:6px 0 20px">Bài kiểm tra tại lớp A1 đến B1 đang được chuẩn bị.</p>
        @else
            <h2 style="font-size:28px;margin-top:28px">Đăng nhập</h2>
            <p class="muted" style="margin:6px 0 24px">Dùng mã học viên trên phiếu, hoặc họ tên.</p>
            <form method="post" action="{{ route('kt.dang-nhap') }}" style="display:flex;flex-direction:column;gap:16px" data-mot-lan="Đang vào…">
                @csrf
                <div class="field"><label for="name">Mã học viên hoặc họ tên</label><input class="input" id="name" name="name" autocomplete="username" required placeholder="Ví dụ: TC0125" value="{{ old('name') }}"></div>
                <div class="field"><label for="pin">Mã PIN</label><input class="input num" id="pin" name="pin" type="password" inputmode="numeric" autocomplete="current-password" required placeholder="4–8 chữ số"></div>
                @include('phong-hoc.manh.bao')
                <button class="btn to" type="submit">Đăng nhập</button>
            </form>
            <p class="muted s13" style="margin-top:18px">Quên mã PIN: báo giáo viên của lớp để được cấp lại ngay. <a href="{{ route('home') }}">Về trang Thanh Cúc</a></p>
        @endif
    </div></section>
</main>
@endsection
