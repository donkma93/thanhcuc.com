@if ($a)
    <form method="post" action="{{ route('admin.thi-thu-b1.xem-de', $e['id']) }}">@csrf<input type="hidden" name="viec" value="hien"><button class="btn sm">Cho học viên thấy</button></form>
@else
    <details>
        <summary class="s14">Ẩn đề…</summary>
        <form method="post" action="{{ route('admin.thi-thu-b1.xem-de', $e['id']) }}" style="display:grid;gap:6px;margin-top:6px">@csrf<input type="hidden" name="viec" value="an"><input class="input" name="ly_do" maxlength="300" placeholder="Lý do (không bắt buộc)" aria-label="Lý do ẩn đề"><button class="btn sm ghost">Ẩn với học viên</button></form>
    </details>
@endif
