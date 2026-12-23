@php
    use App\KiemTra\{HocPhan, Kt, TongKet, Trang as T};
    $max = config('kiem_tra.noi_toi_da');
    $noi = Kt::b('noi')->whereIn('ghi_danh_id', $hv->pluck('id'))->orderBy('id')->get()->groupBy('ghi_danh_id');
    $p = fn ($x) => $x === null ? '–' : Kt::so($x) . '%';
    $du = $hv->filter(fn ($g) => $tk[$g->id]['goi_y'] && $g->tk_trang_thai !== 'gui')->count();
@endphp
<section class="card hop">
    <h2>Điểm Nói</h2>
    <p class="muted" style="margin-top:4px">Giáo viên chấm trực tiếp ở Thi cuối, tối đa {{ $max }} điểm, theo bước 0,5. Teil 1: 3 điểm, Teil 2: 6 điểm, Teil 3: 6 điểm.</p>
    <form method="post" action="{{ T::r('lop', $lop->id) }}" data-mot-lan="Đang lưu…">@csrf<input type="hidden" name="viec" value="noi">
        <div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Lần 1</th><th>Thi lại</th></tr></thead><tbody>
        @foreach ($hv as $g)
            @php $n = $noi[$g->id] ?? collect(); $k = $g->tk_trang_thai === 'gui'; @endphp
            <tr><td><b>{{ $g->name }}</b></td>
                <td><input class="input nho num" name="noi[{{ $g->id }}][0]" inputmode="decimal" aria-label="Điểm Nói của {{ $g->name }}" value="{{ isset($n[0]) ? Kt::so($n[0]->diem) : '' }}" @disabled($k)></td>
                <td>@if (isset($n[1]) || $tk[$g->id]['thi_lai_noi'])<input class="input nho num" name="noi[{{ $g->id }}][1]" inputmode="decimal" aria-label="Điểm Nói thi lại của {{ $g->name }}" value="{{ isset($n[1]) ? Kt::so($n[1]->diem) : '' }}" @disabled($k)>@else<span class="muted">–</span>@endif</td></tr>
        @endforeach</tbody></table></div>
        <div style="margin-top:14px"><button class="btn ghost">Lưu điểm Nói</button></div></form>
</section>
<section class="card hop">
    <h2>Tổng kết {{ $lop->hoc_phan }}</h2>
    <p class="muted" style="margin-top:4px">Ba bài kiểm tra 30%, bài viết Thi cuối 50%, Nói 20%. Mốc đạt 60%. Mở phiếu để kết luận và viết nhận xét.</p>
    <div class="tl"><table class="tbl"><thead><tr><th>Học viên</th><th>Ba bài</th><th>Bài viết</th><th>Nói</th><th>Tổng kết</th><th>Kết luận</th><th></th></tr></thead><tbody>
    @foreach ($hv as $g)
        @php $t = $tk[$g->id]; $kl = in_array($g->tk_trang_thai, ['nhap', 'gui', 'duyet'], true) ? $g->ket_luan : null; @endphp
        <tr><td><b>{{ $g->name }}</b></td><td class="num">{{ $p($t['tb']) }}</td><td class="num">{{ $p($t['v']) }}</td><td class="num">{{ $p($t['n']) }}</td><td class="num"><b>{{ $p($t['t']) }}</b></td>
            <td class="s14">@if ($t['goi_y']) {{ TongKet::tenKl($kl ?: $t['goi_y'][0], $lop->hoc_phan) }}<br><span class="muted">{{ ['nhap' => 'đã có phiếu', 'gui' => 'chờ quản lý duyệt', 'duyet' => 'đã duyệt'][$g->tk_trang_thai] ?? 'theo gợi ý' }}</span>@else<span class="muted">Còn thiếu: {{ implode(', ', $t['thieu']) }}</span>@endif</td>
            <td>@if ($t['goi_y'])<a class="btn ghost sm" href="{{ T::r('phieu', ['id' => $lop->id, 'gd' => $g->id]) }}">Phiếu tổng kết</a>@endif</td></tr>
    @endforeach</tbody></table></div>
    @if ($du)<form method="post" action="{{ T::r('lop', $lop->id) }}" style="margin-top:16px" data-kt-hoi="Gửi quản lý {{ $du }} học viên? Ai chưa mở phiếu thì lấy theo gợi ý của hệ thống.">@csrf<input type="hidden" name="viec" value="gui"><button class="btn">Gửi quản lý duyệt</button></form>@endif
</section>
