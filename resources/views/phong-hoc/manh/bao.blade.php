@if (session('kt_loi'))<p class="alert err" role="alert">{{ session('kt_loi') }}</p>@endif
@if (session('kt_ok'))<p class="alert ok" role="status">{{ session('kt_ok') }}</p>@endif
