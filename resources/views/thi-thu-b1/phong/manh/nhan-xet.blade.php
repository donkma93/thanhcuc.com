{{-- Nhận xét bài Viết. Cần: g (điểm), y (4 ý của đề); hienMuc = có hiện mức A–D --}}
@php
    $ai = $g['ai'] ?? null;
    $phu = ['full' => ['Đủ', 'green'], 'partial' => ['Sơ sài', 'amber'], 'missing' => ['Thiếu', 'red']];
    $tc = ['c1' => 'I. Nội dung (4 ý)', 'c2' => 'II. Cách viết thư (xưng hô, mở – kết, liên kết)', 'c3' => 'III. Ngữ pháp, từ vựng, chính tả'];
    $lv = $ai['levels'] ?? null;
    $gvSua = $lv && ($lv['c1'] !== $g['c1'] || $lv['c2'] !== $g['c2'] || $lv['c3'] !== $g['c3'] || (int) $lv['bonus'] !== (int) $g['bonus']);
@endphp
<div style="display:grid;gap:16px">
    @if ($g['comment'])<p class="dong">{{ $g['comment'] }}</p>@endif
    @if ($ai)
        @if ($ai['points'])
            <div>
                <h3 class="h15" style="margin-bottom:6px">4 ý của đề</h3>
                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:8px">
                    @foreach ($ai['points'] as $i => $p)
                        <li style="display:flex;gap:10px;align-items:flex-start">
                            <span class="chip {{ $phu[$p['covered']][1] ?? 'gray' }}" style="flex-shrink:0">{{ $phu[$p['covered']][0] ?? $p['covered'] }}</span>
                            <span><span class="serif">{{ $y[$i] ?? 'Ý ' . ($i + 1) }}</span>@if ($p['note'])<span class="muted"> — {{ $p['note'] }}</span>@endif</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div style="display:grid;gap:6px">
            @foreach ($tc as $k => $ten)
                <div style="font-size:14.5px">@if ($hienMuc ?? true)<b class="num">{{ $g[$k] }} · </b>@endif<b>{{ $ten }}</b>@if ($ai['reasons'][$k])<span class="muted"> — {{ $ai['reasons'][$k] }}</span>@endif</div>
            @endforeach
        </div>
        @if ($ai['fixes'])
            <div class="scroll-x">
                <h3 class="h15" style="margin-bottom:6px">Lỗi cần sửa</h3>
                <table class="tbl">
                    <thead><tr><th>Bạn viết</th><th>Nên viết</th><th>Vì sao</th></tr></thead>
                    <tbody>
                        @foreach ($ai['fixes'] as $f)
                            <tr><td lang="de" style="color:var(--red);text-decoration:line-through;text-decoration-color:rgba(0,0,0,.3)">{{ $f['wrong'] }}</td><td lang="de" style="color:var(--green);font-weight:600">{{ $f['right'] }}</td><td class="muted">{{ $f['why'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($ai['tips'])<div class="alert" style="background:var(--blue-soft)"><b>Lần sau:</b> <span class="dong">{{ $ai['tips'] }}</span></div>@endif
        <p class="muted" style="font-size:12.5px">Nhận xét do AI ({{ $ai['model'] }}) viết theo tiêu chí telc, có thể chưa hoàn toàn chính xác.@if ($gvSua) Giáo viên đã sửa điểm (AI đề xuất I {{ $lv['c1'] }} · II {{ $lv['c2'] }} · III {{ $lv['c3'] }}{{ $lv['bonus'] ? ' +' . $lv['bonus'] : '' }}).@endif</p>
    @endif
</div>
