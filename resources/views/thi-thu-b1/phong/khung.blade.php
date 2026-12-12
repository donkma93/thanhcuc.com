<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0E1A2B">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('tieu-de', 'Phòng thi thử B1') · Thanh Cúc</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400..700;1,8..60,400..700&display=swap" rel="stylesheet">
    <link href="{{ asset('thi-thu-b1/phong.css') }}?v={{ filemtime(public_path('thi-thu-b1/phong.css')) }}" rel="stylesheet">
    <script>window.B1 = { maPhien: @json(route('thi-thu-b1.ma-phien', [], false)), soTu: @json(route('thi-thu-b1.so-tu', [], false)), baoLoi: @json(route('thi-thu-b1.bao-loi', [], false)), phong: @json(route('thi-thu-b1.phong', [], false)), dangNhap: @json(route('thi-thu-b1.dang-nhap')) };</script>
    <script src="{{ asset('thi-thu-b1/phong.js') }}?v={{ filemtime(public_path('thi-thu-b1/phong.js')) }}" defer></script>
</head>
<body>
@yield('noi-dung')
</body>
</html>
