{{-- Mục "Phòng học & thi" trong menu quản trị --}}
@php
    $ktDuyet = $ktCho = 0;
    if (\App\KiemTra\Kt::coBang()) {
        $ktDuyet = \App\KiemTra\Kt::b('ghi_danh')->where('tk_trang_thai', 'gui')->count();
        $ktCho = \App\KiemTra\Kt::b('bai_lam')->where('cho_gv', true)->count();
    }
    $ktMuc = [
        ['tong-quan', 'Tổng quan', 'fa-chart-line', ['tong-quan'], 0],
        ['lop-hoc', 'Lớp học', 'fa-chalkboard', ['lop-hoc', 'sua-lop', 'lop', 'phieu'], 0],
        ['hoc-vien', 'Học viên', 'fa-user-graduate', ['hoc-vien', 'mot-hoc-vien'], 0],
        ['cho-xem', 'Bài chờ xem', 'fa-pen-alt', ['cho-xem', 'bai'], $ktCho],
        ['duyet', 'Duyệt lên lớp', 'fa-check-double', ['duyet'], $ktDuyet],
        ['cai-dat', 'Cài đặt khu học', 'fa-sliders-h', ['cai-dat'], 0],
    ];
@endphp
<li class="nav-item mt-2"><small class="text-white-50 px-3">PHÒNG HỌC &amp; THI A1–B1</small></li>
@foreach ($ktMuc as [$ktR, $ktTen, $ktIcon, $ktMo, $ktSo])
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs(array_map(fn ($x) => 'admin.kt.' . $x, $ktMo)) ? 'active' : '' }}" href="{{ route('admin.kt.' . $ktR) }}">
            <i class="fas {{ $ktIcon }}"></i>
            {{ $ktTen }}
            @if ($ktSo)<span class="badge bg-danger ms-2">{{ $ktSo }}</span>@endif
        </a>
    </li>
@endforeach
