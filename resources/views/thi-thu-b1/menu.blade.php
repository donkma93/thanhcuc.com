{{-- Mục menu của mô-đun "Thi thử tiếng Đức B1", được gọi một dòng trong layouts/app.blade.php --}}
<li class="nav-item dropdown b1-menu">
    <link href="{{ asset('css/thi-thu-b1.css') }}" rel="stylesheet">
    <a class="nav-link {{ Request::is('thi-thu-tieng-duc-b*') ? 'active' : '' }}" href="{{ route('thi-thu-b1.index') }}">
        <i class="fas fa-file-signature me-2"></i>THI THỬ TIẾNG ĐỨC B1
    </a>
    <ul class="dropdown-menu shadow-lg border-0" aria-label="Thi thử tiếng Đức B1">
        @foreach (config('thi_thu_b1.muc') as $khoa => $m)
            <li>
                <a class="dropdown-item fw-semibold py-2" href="{{ route('thi-thu-b1.vao', $khoa) }}">
                    <i class="fas {{ $m['icon'] }} fa-fw me-2 text-primary"></i>{{ $m['ten'] }}
                </a>
            </li>
        @endforeach
        @if (App\ThiThuB1\Kho::coCap('b2'))
            <li><hr class="dropdown-divider"></li>
            <li>
                <a class="dropdown-item fw-semibold py-2" href="{{ route('thi-thu-b1.index', ['capdo' => 'b2']) }}">
                    <i class="fas fa-graduation-cap fa-fw me-2 text-primary"></i>Thi thử tiếng Đức B2
                </a>
            </li>
        @endif
    </ul>
</li>
