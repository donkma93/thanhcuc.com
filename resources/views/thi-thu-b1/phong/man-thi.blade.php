{{-- Màn làm bài (thi thử, luyện, chẩn đoán): giao diện do public/thi-thu-b1/phong.js dựng từ dữ liệu bên dưới. Đề gửi xuống không kèm đáp án. --}}
@extends('thi-thu-b1.phong.khung')
@section('tieu-de', $tieuDe)
@section('noi-dung')
<div id="b1-man" style="min-height:100vh"><noscript><p style="padding:40px">Cần bật JavaScript để làm bài.</p></noscript></div>
<script type="application/json" id="b1-dl">{{ App\ThiThuB1\Hien::json($dl) }}</script>
@endsection
