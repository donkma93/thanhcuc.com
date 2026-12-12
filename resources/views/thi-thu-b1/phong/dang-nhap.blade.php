@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Đăng nhập phòng thi B1')
@section('noi-dung')
<main class="gridbg" style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px">
    <div class="card" style="width:100%;max-width:420px;padding:32px;color:var(--ink)">
        {{ App\ThiThuB1\Hien::logo() }}
        <h1 style="font-size:26px;margin-top:24px">Đăng nhập</h1>
        <p class="muted" style="margin:6px 0 24px">Dùng họ tên và mã PIN trung tâm đã cấp.</p>
        <form method="post" action="{{ route('thi-thu-b1.dang-nhap') }}" style="display:flex;flex-direction:column;gap:16px" data-mot-lan="Đang vào…">
            @csrf
            @if ($ve)<input type="hidden" name="ve" value="{{ $ve }}">@endif
            <div class="field"><label for="name">Họ tên</label><input class="input" id="name" name="name" autocomplete="username" required placeholder="Ví dụ: Nguyễn Thu Hà" value="{{ old('name') }}"></div>
            <div class="field"><label for="pin">Mã PIN</label><input class="input num" id="pin" name="pin" type="password" inputmode="numeric" autocomplete="current-password" required placeholder="4–8 chữ số"></div>
            @if (session('b1_loi'))<p class="alert err" role="alert">{{ session('b1_loi') }}</p>@endif
            <button class="btn" type="submit">Vào phòng thi</button>
        </form>
        <p class="muted s13" style="margin-top:18px">Dành cho học viên và giáo viên của trung tâm. <a href="{{ route('thi-thu-b1.quy-dinh') }}">Quy định sử dụng và dữ liệu</a> · <a href="{{ route('home') }}">Về trang Thanh Cúc</a></p>
    </div>
</main>
@endsection
