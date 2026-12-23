{{-- Điểm bài viết theo tiêu chí. $c = một lượt chấm hoặc điểm đã chốt --}}
@php $bo = App\KiemTra\Cham::yBo($de, $c['diem']); $tinh = App\KiemTra\Cham::cachTinhViet($de, $c['diem']); @endphp
<div class="tl"><table class="tbl"><thead><tr><th>Tiêu chí</th><th>Điểm</th><th>Vì sao</th></tr></thead><tbody>
@foreach ($de['viet']['tieu_chi'] as $i => $t)
    <tr @class(['muted' => $bo === $i])><td><b>{{ $t['ten'] }}</b>@if ($bo === $i)<br><span class="s13">không tính, vì chỉ cần ba ý</span>@endif</td><td class="num kl">{{ App\KiemTra\Kt::so($c['diem'][$i] ?? 0) }} / {{ App\KiemTra\Kt::so($t['toi_da']) }}</td><td class="s14">{{ $c['ly_do'][$i] ?? '' }}</td></tr>
@endforeach
</tbody></table></div>
@if ($tinh)<p class="s14 muted">{{ $tinh }}</p>@endif
@if (!empty($c['loi']))
    <div><b>Sửa lỗi</b>
        @foreach ($c['loi'] as $x)<div class="sai s14"><div><b class="chu-sai">{{ $x['sai'] }}</b> → <b class="chu-dung">{{ $x['dung'] }}</b></div><div class="muted">{{ $x['vi_sao'] }}</div></div>@endforeach
    </div>
@endif
@if (!empty($c['nhan_xet']))<p>{{ $c['nhan_xet'] }}</p>@endif
