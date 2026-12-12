{{-- Đặt lại PIN · Khoá / Mở khoá · Xoá hẳn. Cần: u, kq, ve (địa chỉ gửi về) --}}
@php $minh = $u->id == $toi->id; $day = ($kq['o'] ?? '') === 'tk-' . $u->id; @endphp
<form action="{{ $ve }}" method="post" style="display:grid;gap:10px">
    @csrf
    <input type="hidden" name="id" value="{{ $u->id }}">
    <div class="cum">
        <button class="btn ghost" name="viec" value="pin">Đặt lại PIN</button>
        @unless ($minh)<button class="btn ghost" name="viec" value="{{ $u->active ? 'khoa' : 'mo' }}">{{ $u->active ? 'Khoá tài khoản' : 'Mở khoá' }}</button>@endunless
    </div>
</form>
@unless ($minh)
    <details style="margin-top:10px">
        <summary class="s14" style="color:var(--red)">Xoá hẳn tài khoản…</summary>
        <form action="{{ $ve }}" method="post" class="alert err" style="display:grid;gap:8px;margin-top:8px">
            @csrf
            <input type="hidden" name="id" value="{{ $u->id }}">
            <span>Xoá hẳn tài khoản <b>{{ $u->name }}</b> cùng mọi bài thi, bài luyện, Sổ từ. <b>Không khôi phục được.</b> Nếu học viên chỉ nghỉ học, nên dùng "Khoá tài khoản" để giữ lại kết quả. Gõ lại họ tên để xác nhận:</span>
            <div class="cum">
                <input class="input" name="xac_nhan" required placeholder="{{ $u->name }}" aria-label="Gõ lại họ tên để xác nhận xoá" autocomplete="off" style="flex:1 1 200px">
                <button class="btn" name="viec" value="xoa" style="background:var(--red);border-color:var(--red)">Xoá hẳn</button>
            </div>
        </form>
    </details>
@endunless
@if ($day)<div style="margin-top:10px">@include('thi-thu-b1.phong.manh.phieu-dang-nhap')</div>@endif
