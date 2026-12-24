@extends('phong-hoc.khung')
@section('tieu-de', App\KiemTra\De::ten($de))
@section('noi-dung')
@php use App\ThiThuB1\Hien as H; @endphp
@if ($dl)
    <script type="application/json" id="kt-dl">{{ H::json($dl) }}</script>
    <div id="kt-man"><p class="wrap" style="padding-top:40px">Đang mở bài…</p></div>
    <noscript><p class="wrap">Trình duyệt đang tắt JavaScript nên không làm bài được.</p></noscript>
@else
    <section class="hero" data-lon="{{ substr($de['hoc_phan'], 0, 2) }}"><div class="wrap"><div>
        <h1>{{ App\KiemTra\HocPhan::BAI[$de['bai']] }} {{ $de['hoc_phan'] }}</h1>
        <p style="margin-top:12px;font-size:17px">{{ $de['phut'] }} phút, {{ $de['diem'] }} điểm. Đồng hồ chạy khi bạn bấm Bắt đầu.</p>
    </div></div></section>
    <main class="wrap trang">
        <section class="card hop" style="display:grid;gap:16px">
            <h2>Trước khi bắt đầu</h2>
            <ul style="margin:0;padding-left:20px;display:grid;gap:8px">
                <li>{{ $chung ? 'Phần Nghe do giáo viên phát qua loa cho cả lớp.' : 'Phần Nghe chỉ phát một lần, không dừng và không tua. Mỗi đoạn cần nghe hai lần đã được đọc hai lần trong file.' }}</li>
                <li>Câu trả lời được lưu ngay. Mất mạng hay lỡ đóng trang thì mở lại và làm tiếp.</li>
                <li>Hết giờ, bài tự nộp.</li>
                <li>Không dùng từ điển hoặc trang khác. Giáo viên thấy số lần bạn rời khỏi trang bài làm.</li>
            </ul>
            <div class="cum">
                @unless ($chung)<button class="btn ghost" type="button" data-kt-thu-tieng>{{ H::icon('vol', 18) }} Thử tai nghe</button>@endunless
                <form method="post" action="{{ route('kt.bat-dau', $l->id) }}" data-mot-lan="Đang mở…">@csrf<button class="btn amber to">Bắt đầu làm bài</button></form>
            </div>
        </section>
    </main>
@endif
@endsection
