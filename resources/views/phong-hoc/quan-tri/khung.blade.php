{{-- Trang giáo viên và quản lý đặt trong khung quản trị của web --}}
@extends('admin.layouts.app')
@section('title')@yield('tieu-de') · Phòng học &amp; thi @endsection
@push('styles')
    @include('thi-thu-b1.quan-tri.kieu')
    <style>{{ App\ThiThuB1\Hien::cssQuanTri('kiem-tra/phong-hoc.css') }}</style>
@endpush
@section('content')
    <div class="b1-qt">@yield('trang')</div>
@endsection
@push('scripts')
    <script>window.B1 = { maPhien: @json(route('kt.ma-phien', [], false)), dangNhap: @json(route('admin.login')) };</script>
    @foreach (['thi-thu-b1/phong.js', 'kiem-tra/phong-hoc.js'] as $f)
        <script src="{{ asset($f) }}?v={{ filemtime(public_path($f)) }}"></script>
    @endforeach
@endpush
