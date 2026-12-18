{{-- Thanh đầu trang. Truyền "o" = tên trang đang mở --}}
@php
    use App\ThiThuB1\Hien as H;
    $gvien = $toi->role === 'teacher';
    $muc = $gvien
        ? ['gv.index' => 'Bài cần chấm', 'gv.lop' => 'Lớp học', 'gv.luyen-viet' => 'Bài Luyện Viết', 'gv.bao-cao-tuan' => 'Báo cáo tuần', 'gv.bao-loi' => 'Báo lỗi đề', 'gv.hoc-vien' => 'Học viên', 'phong' => 'Kho đề', 'luyen-viet' => 'Luyện Viết']
        : ['phong' => 'Trang của tôi', 'luyen-viet' => 'Luyện Viết', 'so-tu' => 'Sổ từ'];
    if (!count(App\ThiThuB1\Kho::viet())) {
        unset($muc['luyen-viet']); // B2 chưa có đề Luyện Viết riêng
    }
@endphp
<header class="gridbg no-print">
    <div class="wrap dau">
        <a href="{{ route($gvien ? 'thi-thu-b1.gv.index' : 'thi-thu-b1.phong') }}" style="text-decoration:none">{{ H::logo(true) }}</a>
        @include('thi-thu-b1.phong.manh.chon-cap', ['toi' => true])
        <nav aria-label="Điều hướng chính">
            @foreach ($muc as $k => $ten)
                <a href="{{ route('thi-thu-b1.' . $k) }}" @if (($o ?? '') === $k) aria-current="page" @endif>{{ $ten }}</a>
            @endforeach
            <a href="{{ route('home') }}">Về trang Thanh Cúc</a>
        </nav>
        <div class="dau-toi">
            <a href="{{ route('thi-thu-b1.tai-khoan') }}" title="Tài khoản · đổi mã PIN">{{ $toi->name }}{{ $toi->class_name ? ' · ' . $toi->class_name : '' }}</a>
            <form action="{{ route('thi-thu-b1.dang-xuat') }}" method="post">@csrf<button class="btn dark sm" type="submit" aria-label="Đăng xuất">{{ H::icon('out', 18) }}</button></form>
        </div>
    </div>
</header>
