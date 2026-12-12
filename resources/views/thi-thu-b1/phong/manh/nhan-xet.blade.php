{{-- Nhận xét bài Viết. Cần: g (điểm), y (4 ý của đề); hienMuc = có hiện bảng điểm; bai = bài học viên viết (để tô lỗi ngay trong bài) --}}
@php
    use App\ThiThuB1\{AiCham, Cham, To};
    $ai = $g['ai'] ?? null;
    $phu = ['full' => ['Đạt', 'green'], 'partial' => ['Chưa đủ', 'amber'], 'missing' => ['Thiếu', 'red']];
    $tc = [
        'c1' => ['Nội dung: viết đủ 4 ý', 'Berücksichtigung der Leitpunkte'],
        'c2' => ['Cách viết thư: thứ tự ý, nối câu, lời lẽ, chào hỏi', 'Kommunikative Gestaltung'],
        'c3' => ['Ngữ pháp, dạng từ, chính tả', 'Formale Richtigkeit'],
    ];
    $lv = $ai['levels'] ?? null;
    $gvSua = $lv && ($lv['c1'] !== $g['c1'] || $lv['c2'] !== $g['c2'] || $lv['c3'] !== $g['c3'] || (int) $lv['bonus'] !== (int) $g['bonus']);
    $cau = $ai['sentences'] ?? [];
    $cauSai = array_filter($cau, fn ($c) => $c['errors']);
    $soLoi = array_sum(array_map(fn ($c) => count($c['errors']), $cauSai));
    $loai = array_count_values(array_merge(...array_values(array_map(fn ($c) => array_column($c['errors'], 'type'), $cauSai)) ?: [[]]));
    arsort($loai);
@endphp
<div style="display:grid;gap:26px">
    @if ($hienMuc ?? true)
        <div>
            <div class="diem4">
                @foreach ($tc as $k => [$ten, $de])
                    <div class="dongdiem">
                        <div><b>{{ $ten }}</b><div class="muted s13" lang="de">{{ $de }}</div></div>
                        <div class="moc4" role="img" aria-label="{{ Cham::mucDiem($g[$k]) }} trên 5 điểm">@foreach (['D', 'C', 'B', 'A'] as $l)<span class="num{{ $g[$k] === $l ? ' co' : '' }}">{{ Cham::mucDiem($l) }}</span>@endforeach</div>
                        @if (!empty($ai['reasons'][$k]))<p class="s14" style="grid-column:1/-1">{{ $ai['reasons'][$k] }}</p>@endif
                    </div>
                @endforeach
            </div>
            <div class="phep" style="margin-top:8px"><span>Tổng 3 tiêu chí × 3{{ Cham::viet($g) > Cham::vietTho($g) * 3 ? ', cộng điểm thưởng' : '' }}</span><b class="num">{{ Cham::cachTinhViet($g) }}&nbsp;/&nbsp;45</b></div>
        </div>
    @endif
    @if ($g['comment'])<div><h3 class="h18" style="margin-bottom:6px">Nhận xét chung</h3><p class="dong">{{ $g['comment'] }}</p></div>@endif
    @if ($ai)
        @if ($cau)
            <div>
                <h3 class="h18">{{ $soLoi ? "$soLoi lỗi cần sửa, trong " . count($cauSai) . '/' . count($cau) . ' câu' : 'Không tìm thấy lỗi trong bài' }}</h3>
                @if ($loai)<div class="cum" style="margin-top:8px">@foreach ($loai as $l => $so)<span class="chip gray">{{ AiCham::LOAI_LOI[$l] ?? $l }} <b class="num">{{ $so }}</b></span>@endforeach</div>@endif
                @if ($soLoi && !empty($bai))
                    <article class="paper dong bai-sua" lang="de" style="margin-top:14px">{!! To::suaBai($bai, $cau) !!}</article>
                    <p class="muted s13" style="margin-top:6px">Đỏ gạch ngang: chỗ sai trong bài của bạn. Xanh: cách viết đúng.</p>
                @endif
                <div style="display:grid;gap:12px;margin-top:14px">
                    @foreach ($cauSai as $c)
                        <div class="loi-cau">
                            <p class="cu" lang="de">{!! To::danhLoi($c['text'], array_column($c['errors'], 'wrong')) !!}</p>
                            <ul>@foreach ($c['errors'] as $e)<li><span class="chip {{ $e['severe'] ? 'red' : 'gray' }}" style="padding:2px 9px">{{ AiCham::LOAI_LOI[$e['type']] ?? $e['type'] }}</span> <span lang="de"><b style="color:var(--red)">{{ $e['wrong'] }}</b> → <b style="color:var(--green)">{{ $e['right'] }}</b></span><br>{{ $e['why'] }}</li>@endforeach</ul>
                            @if ($c['right'])<p class="moi" lang="de">✓ {{ $c['right'] }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif (!empty($ai['fixes']))
            <div class="scroll-x">
                <h3 class="h18" style="margin-bottom:6px">Lỗi cần sửa</h3>
                <table class="tbl">
                    <thead><tr><th>Bạn viết</th><th>Nên viết</th><th>Vì sao</th></tr></thead>
                    <tbody>@foreach ($ai['fixes'] as $f)<tr><td lang="de" style="color:var(--red)">{{ $f['wrong'] }}</td><td lang="de" style="color:var(--green);font-weight:600">{{ $f['right'] }}</td><td>{{ $f['why'] }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        @endif
        @if ($ai['points'])
            <div>
                <h3 class="h18" style="margin-bottom:10px">4 ý của đề</h3>
                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:14px">
                    @foreach ($ai['points'] as $i => $p)
                        <li style="display:grid;grid-template-columns:84px minmax(0,1fr);gap:12px">
                            <span><span class="chip {{ $phu[$p['covered']][1] ?? 'gray' }}">{{ $phu[$p['covered']][0] ?? $p['covered'] }}</span></span>
                            <div><b class="serif" style="font-size:16px">{{ $y[$i] ?? 'Ý ' . ($i + 1) }}</b>
                                @if (!empty($p['quote']))<p class="serif muted" lang="de">„{{ $p['quote'] }}“</p>@endif
                                @if ($p['note'])<p class="s14">{{ $p['note'] }}</p>@endif
                                @if (!empty($p['suggest']) && $p['covered'] !== 'full')<span class="goi-y"><b style="font-family:var(--f-ui);font-size:13px">Có thể viết:</b> <span lang="de">{{ $p['suggest'] }}</span></span>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if (!empty($ai['form']))
            <div>
                <h3 class="h18" style="margin-bottom:10px">Cách viết thư</h3>
                <ul style="list-style:none;padding:0;margin:0;display:grid;gap:14px">
                    @foreach (AiCham::HINH_THUC as $k => $ten)
                        @php $f = $ai['form'][$k] ?? null; @endphp
                        @continue(!$f)
                        <li style="display:grid;grid-template-columns:84px minmax(0,1fr);gap:12px">
                            <span><span class="chip {{ $f['ok'] ? 'green' : 'amber' }}">{{ $f['ok'] ? 'Tốt' : 'Cần sửa' }}</span></span>
                            <div><b>{{ $ten }}</b>@if ($f['note'])<p class="s14">{{ $f['note'] }}</p>@endif
                                @if ($f['suggest'] && !$f['ok'])<span class="goi-y"><b style="font-family:var(--f-ui);font-size:13px">Có thể viết:</b> <span lang="de">{{ $f['suggest'] }}</span></span>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($ai['tips'])<div style="background:var(--blue-soft);border-radius:12px;padding:16px 18px"><h3 class="h18" style="margin-bottom:6px">Lần sau nhớ</h3><p class="dong">{{ $ai['tips'] }}</p></div>@endif
        <p class="muted s13">Nhận xét do AI ({{ $ai['model'] }}) viết theo thang điểm Zertifikat Deutsch B1, có thể chưa hoàn toàn chính xác. Chỗ nào chưa rõ, hãy hỏi giáo viên.@if ($gvSua) Giáo viên đã sửa điểm (AI đề xuất {{ Cham::mucDiem($lv['c1']) }} · {{ Cham::mucDiem($lv['c2']) }} · {{ Cham::mucDiem($lv['c3']) }}{{ $lv['bonus'] ? ' +' . $lv['bonus'] : '' }}).@endif</p>
    @endif
</div>
