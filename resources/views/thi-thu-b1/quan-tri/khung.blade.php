{{-- Trang giáo viên đặt trong khung quản trị của web --}}
@extends('admin.layouts.app')
@section('title')@yield('tieu-de') · Thi thử {{ App\ThiThuB1\Cap::ten() }} @endsection
@push('styles')
    @include('thi-thu-b1.quan-tri.kieu')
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
