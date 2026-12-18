{{-- Mục "Thi thử B1" trong menu quản trị --}}
@php
    try {
        $b1Cho = \App\ThiThuB1\Db::caHai('attempts')->where('status', 'submitted')->count();
        $b1Loi = \App\ThiThuB1\Db::caHai('reports')->where('status', 'open')->count();
    } catch (\Throwable $e) {
        $b1Cho = $b1Loi = 0; // chưa tạo bảng
    }
    $b1Muc = [
        ['index', 'Bài cần chấm', 'fa-pen-alt', ['index', 'cham', 'ket-qua'], $b1Cho],
        ['lop', 'Lớp học', 'fa-school', ['lop'], 0],
        ['hoc-vien', 'Tài khoản học viên', 'fa-user-graduate', ['hoc-vien', 'mot-hoc-vien'], 0],
        ['luyen-viet', 'Bài Luyện Viết', 'fa-feather-alt', ['luyen-viet', 'xem-viet'], 0],
        ['bao-cao-tuan', 'Báo cáo tuần', 'fa-chart-bar', ['bao-cao-tuan'], 0],
        ['kho-de', 'Kho đề', 'fa-folder-open', ['kho-de', 'xem-de'], 0],
        ['bao-loi', 'Báo lỗi đề', 'fa-bug', ['bao-loi'], $b1Loi],
        ['cai-dat', 'Cài đặt phòng thi', 'fa-sliders-h', ['cai-dat'], 0],
    ];
@endphp
<li class="nav-item mt-2"><small class="text-white-50 px-3">THI THỬ TIẾNG ĐỨC B1 · B2</small></li>
@foreach ($b1Muc as [$b1R, $b1Ten, $b1Icon, $b1Mo, $b1So])
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs(array_map(fn ($x) => 'admin.thi-thu-b1.' . $x, $b1Mo)) ? 'active' : '' }}" href="{{ route('admin.thi-thu-b1.' . $b1R) }}">
            <i class="fas {{ $b1Icon }}"></i>
            {{ $b1Ten }}
            @if ($b1So)<span class="badge bg-danger ms-2">{{ $b1So }}</span>@endif
        </a>
    </li>
@endforeach
