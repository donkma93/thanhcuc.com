@php
    use App\ThiThuB1\Hien as H;
    $hinh = ['review' => 'alert', 'mock' => 'doc', 'practice' => 'book', 'vocab' => 'pen', 'diag' => 'trend'];
    $cl = $lich['conLai'];
@endphp
<section class="card hop" aria-labelledby="lich-hoc">
    <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:flex-start">
        <div>
            <h2 id="lich-hoc">Hôm nay nên làm</h2>
            <p class="muted s14">
                @if ($cl === null) Nhập ngày thi để có lịch học theo tuần.
                @elseif ($cl < 0) Ngày thi đã qua. Cập nhật ngày thi mới nếu bạn thi lại.
                @elseif ($cl === 0) Hôm nay là ngày thi. Chúc bạn thi tốt!
                @else Còn <b class="num">{{ $cl }}</b> ngày tới ngày thi · khoảng {{ array_sum(array_column($lich['viec'], 'minutes')) }} phút cho hôm nay.
                @endif
            </p>
        </div>
        <form action="{{ route('thi-thu-b1.ngay-thi') }}" method="post" style="display:flex;gap:6px;align-items:center">
            @csrf
            <label for="exam_date" style="font-size:13.5px;font-weight:600">Ngày thi</label>
            <input id="exam_date" name="exam_date" type="date" class="input" value="{{ H::ngay($toi->exam_date, 10) }}" style="min-height:40px">
            <button class="btn sm ghost" type="submit">Lưu</button>
        </form>
    </div>
    @if (!$lich['viec'])
        <p class="muted" style="margin-top:12px">Bạn đã làm hết việc gợi ý. Có thể luyện thêm bất kỳ phần nào ở bảng dưới.</p>
    @else
        <ol style="list-style:none;padding:0;margin:14px 0 0;display:grid;gap:8px">
            @foreach ($lich['viec'] as $t)
                <li class="fb" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                    <span class="tile" style="background:var(--{{ ['mock' => 'blue-soft', 'review' => 'amber-soft'][$t['kind']] ?? 'ground' }});color:var(--ink2)">{{ H::icon($hinh[$t['kind']]) }}</span>
                    <div style="flex:1 1 220px"><b>{{ $t['title'] }}</b><div class="muted" style="font-size:13.5px">{{ $t['detail'] }} · ~{{ $t['minutes'] }} phút</div></div>
                    @if (isset($t['examId']))
                        <form action="{{ route('thi-thu-b1.bat-dau', $t['examId']) }}" method="post">@csrf<button class="btn sm" type="submit">Bắt đầu {{ H::icon('arrow', 16) }}</button></form>
                    @else
                        <a class="btn sm" href="{{ $t['href'] }}">Làm {{ H::icon('arrow', 16) }}</a>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
    @if ($lich['tuan'])
        <details style="margin-top:16px" @if (count($lich['tuan']) <= 4) open @endif>
            <summary class="dam">Lịch {{ count($lich['tuan']) }} tuần tới ngày thi</summary>
            <div class="scroll-x" style="margin-top:8px">
                <table class="tbl">
                    <thead><tr><th>Tuần</th><th>Ngày</th><th>Thi thử</th><th>Trọng tâm</th></tr></thead>
                    <tbody>
                        @foreach ($lich['tuan'] as $w)
                            <tr><td class="num">{{ $w['n'] }}</td><td class="num kl">{{ $w['from'] }}–{{ $w['to'] }}</td>
                                <td>@if ($w['mock'])<span class="chip">{{ $w['mock'] }}</span>@else<span class="muted">— (hết đề mới)</span>@endif</td><td>{{ $w['focus'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($lich['soDeMoi'] < count($lich['tuan']))<p class="muted s13" style="margin-top:6px">Kho chỉ còn {{ $lich['soDeMoi'] }} đề bạn chưa thi thử; khi có đề mới, lịch sẽ tự cập nhật.</p>@endif
        </details>
    @endif
</section>
