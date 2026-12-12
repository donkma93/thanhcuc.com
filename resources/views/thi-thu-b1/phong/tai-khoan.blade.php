@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Tài khoản')
@section('noi-dung')
@php $min = $toi->role === 'teacher' ? 6 : 4; @endphp
@include('thi-thu-b1.phong.dau')
<main class="wrap trang" style="max-width:560px;gap:18px">
    <h1 style="font-size:26px">Tài khoản</h1>
    <section class="card" style="padding:22px;display:grid;gap:6px">
        <div><span class="muted">Họ tên đăng nhập:</span> <b>{{ $toi->name }}</b></div>
        @if ($toi->class_name)<div><span class="muted">Lớp:</span> {{ $toi->class_name }}</div>@endif
        <div><span class="muted">Vai trò:</span> {{ $toi->role === 'teacher' ? 'Giáo viên' : 'Học viên' }}</div>
    </section>
    <section class="card" style="padding:22px;display:grid;gap:12px">
        <h2 class="h18">Đổi mã PIN</h2>
        <form action="{{ route('thi-thu-b1.tai-khoan') }}" method="post" style="display:grid;gap:12px">
            @csrf
            <div class="field"><label for="cur">Mã PIN hiện tại</label><input id="cur" name="current" type="password" inputmode="numeric" autocomplete="current-password" class="input num" required></div>
            <div class="field"><label for="np">Mã PIN mới ({{ $min }}–8 chữ số)</label><input id="np" name="pin" type="password" inputmode="numeric" autocomplete="new-password" class="input num" required pattern="\d{{ '{' . $min . ',8}' }}"></div>
            <div class="field"><label for="np2">Nhập lại mã PIN mới</label><input id="np2" name="pin2" type="password" inputmode="numeric" autocomplete="new-password" class="input num" required></div>
            @if (session('b1_loi'))<p class="alert err" role="alert">{{ session('b1_loi') }}</p>@endif
            @if (session('b1_ok'))<p class="alert ok" role="status">{{ session('b1_ok') }}</p>@endif
            <button class="btn">Đổi mã PIN</button>
        </form>
    </section>
    <p class="muted s14"><a href="{{ route('thi-thu-b1.quy-dinh') }}">Quy định sử dụng và dữ liệu</a></p>
</main>
@endsection
