<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#01505A">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('tieu-de', 'Phòng học & thi') · Thanh Cúc</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400..700;1,8..60,400..700&display=swap" rel="stylesheet">
    @foreach (['thi-thu-b1/phong.css', 'kiem-tra/phong-hoc.css'] as $f)
        <link href="{{ asset($f) }}?v={{ filemtime(public_path($f)) }}" rel="stylesheet">
    @endforeach
    <script>window.B1 = { maPhien: @json(route('kt.ma-phien', [], false)), dangNhap: @json(route('kt.vao')) };</script>
    @foreach (['thi-thu-b1/phong.js', 'kiem-tra/phong-hoc.js'] as $f)
        <script src="{{ asset($f) }}?v={{ filemtime(public_path($f)) }}" defer></script>
    @endforeach
</head>
<body>
@hasSection('trang')
@include('phong-hoc.dau')
<main>@yield('trang')</main>
@endif
@yield('noi-dung')
</body>
</html>
