{{-- Bảng tiến bộ: thẻ sẵn sàng · đường điểm · tỉ lệ đúng từng phần. Cần: hist, phan, sanSang, yeu, ten --}}
@php
    use App\ThiThuB1\Hien as H;
    use App\ThiThuB1\ThongKe as T;
    $coSo = $hist || array_filter($phan, fn ($p) => $p['total']);
@endphp
<section class="card hop" aria-labelledby="tien-bo">
    <div class="hang">
        <h2 id="tien-bo">{{ $ten }}</h2>
        <span class="muted" style="font-size:13.5px">Mốc an toàn: {{ T::AN_TOAN }}% mỗi kỹ năng (telc cần 60% để đạt)</span>
    </div>
    @if (!$coSo)
        <p class="muted" style="margin-top:8px">Chưa có số liệu. Làm một đề thi thử hoặc luyện một phần để bắt đầu theo dõi.</p>
    @else
        <h3 class="h15" style="margin-top:18px">Thẻ sẵn sàng thi</h3>
        <div class="spark-grid" style="margin-top:10px">
            @foreach (T::KY_NANG as $k => $tenKn)
                @php $r = $sanSang[$k]; $lv = T::muc($r['pct']); @endphp
                <div class="fb" style="display:grid;gap:6px">
                    <div class="hang" style="gap:6px;align-items:center"><b class="kl">{{ $tenKn }}</b><span class="chip {{ $lv['cls'] }}">{{ H::icon($lv['icon'], 13) }} {{ $lv['label'] }}</span></div>
                    <div class="head num" style="font-size:26px;font-weight:600">{{ T::pc($r['pct']) }}</div>
                    <div class="muted" style="font-size:12.5px">{{ $r['basis'] ? 'Theo ' . $r['basis'] : ($k === 'W' ? 'Chờ chấm bài Viết' : 'Chưa làm phần này') }}</div>
                    @php
                        $n = max(1, count($hist) - 1);
                        $diem = [];
                        foreach ($hist as $i => $h) {
                            if ($h['pct'][$k] !== null) {
                                $diem[] = [round(6 + $i / $n * 188, 1), round(48 - $h['pct'][$k] / 100 * 42, 1), round($h['pct'][$k]), $h];
                            }
                        }
                    @endphp
                    @if (count($diem) > 1)
                        <svg viewBox="0 0 200 54" width="100%" height="54" role="img" aria-label="{{ $tenKn }} qua {{ count($diem) }} lần thi: {{ implode(', ', array_map(fn ($d) => $d[2] . '%', $diem)) }}">
                            <line x1="6" x2="194" y1="22.8" y2="22.8" stroke="var(--line2)" stroke-dasharray="3 3"/>
                            <polyline points="{{ implode(' ', array_map(fn ($d) => "$d[0],$d[1]", $diem)) }}" fill="none" stroke="var(--blue)" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                            @foreach ($diem as $d)
                                <circle cx="{{ $d[0] }}" cy="{{ $d[1] }}" r="4" fill="var(--blue)" stroke="#fff" stroke-width="2"><title>{{ $d[3]['exam'] }} · {{ H::ngay($d[3]['date'], 10) }}: {{ $d[2] }}%</title></circle>
                            @endforeach
                        </svg>
                    @endif
                </div>
            @endforeach
        </div>
        <h3 class="h15" style="margin-top:22px">Tỉ lệ đúng từng phần <span class="muted s13" style="font-weight:400">(5 lần gần nhất, gồm thi thử và luyện)</span></h3>
        @if ($yeu && $yeu[1]['pct'] < T::AN_TOAN)
            <p class="s14" style="margin-top:6px">{{ H::icon('alert', 14, 'var(--red)') }} Phần yếu nhất: <b>{{ T::PHAN[$yeu[0]] }}</b> ({{ T::pc($yeu[1]['pct']) }}). Nên luyện phần này trước.</p>
        @endif
        <div style="display:grid;gap:8px;margin-top:10px" role="table" aria-label="Tỉ lệ đúng từng phần">
            @foreach ($phan as $id => $p)
                @php $lv = T::muc($p['pct']); @endphp
                <div role="row" style="display:grid;grid-template-columns:minmax(120px,170px) 1fr 120px;gap:12px;align-items:center;font-size:14px">
                    <span role="cell">{{ T::PHAN[$id] }}</span>
                    <span role="cell" class="prog" style="position:relative;height:10px;border-radius:5px" title="{{ $p['total'] ? $p['correct'] . '/' . $p['total'] . ' câu đúng' : 'Chưa làm' }}">
                        <span style="width:{{ $p['pct'] ?? 0 }}%;height:10px;border-radius:5px;background:var(--{{ $lv['cls'] === 'gray' ? 'line2' : $lv['cls'] }})"></span>
                        <span aria-hidden="true" style="position:absolute;left:{{ T::AN_TOAN }}%;top:-3px;bottom:-3px;width:2px;background:var(--ink2);opacity:.35"></span>
                    </span>
                    <span role="cell" class="num" style="text-align:right">@if ($p['total'])<b>{{ T::pc($p['pct']) }}</b> <span class="muted">· {{ $p['correct'] }}/{{ $p['total'] }}</span>@else<span class="muted">chưa làm</span>@endif</span>
                </div>
            @endforeach
        </div>
    @endif
</section>
