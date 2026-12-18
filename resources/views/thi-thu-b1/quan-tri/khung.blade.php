{{-- Trang giáo viên đặt trong khung quản trị của web --}}
@extends('admin.layouts.app')
@section('title')@yield('tieu-de') · Thi thử {{ App\ThiThuB1\Cap::ten() }} @endsection
@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,400..700;1,8..60,400..700&display=swap" rel="stylesheet">
    <style>
        /* Trả lại mặc định những chỗ Bootstrap và khung quản trị đặt khác */
        .b1-qt .card { display: block; color: inherit; transition: none; }
        .b1-qt .card:hover { transform: none; box-shadow: var(--shadow); }
        .b1-qt .alert { margin: 0; border: 0; }
        .b1-qt table { margin: 0; }
        .b1-qt sup { top: 0; }
        {{ App\ThiThuB1\Hien::cssQuanTri() }}
        .b1-qt { background: none; }
        .b1-qt .wrap { max-width: none; padding-left: 0; padding-right: 0; }
        .b1-qt .trang { padding-top: 0; padding-bottom: 8px; }
        .b1-qt .gridbg { border-radius: 18px; }
        .b1-qt .hero { border-radius: 16px; margin-bottom: 16px; }
        .b1-qt .hero > .wrap { padding: 28px; }
        .b1-qt h1, .b1-qt h2, .b1-qt h3 { font-weight: 700; margin: 0; }
        .b1-qt .gridbg .wrap { padding-left: 24px; padding-right: 24px; }
        .b1-qt .gridbg + .luoi { padding-left: 16px; padding-right: 16px; }
        @media print { .sidebar, main > .navbar, .messagebox-container { display: none !important; } main { width: 100% !important; } .main-content { box-shadow: none; margin: 0; padding: 0; } }
    </style>
@endpush
@section('content')
    <div class="b1-qt"><div data-cap="{{ App\ThiThuB1\Cap::ma() }}">
        <div class="cum" style="justify-content:flex-end;margin-bottom:12px"><span class="muted s14">Trình độ</span>@include('thi-thu-b1.phong.manh.chon-cap')</div>
        @yield('trang')
    </div></div>
@endsection
@push('scripts')
    <script>window.B1 = { maPhien: @json(route('thi-thu-b1.ma-phien', [], false)), dangNhap: @json(route('admin.login')) };</script>
    <script src="{{ asset('thi-thu-b1/phong.js') }}?v={{ filemtime(public_path('thi-thu-b1/phong.js')) }}"></script>
@endpush
