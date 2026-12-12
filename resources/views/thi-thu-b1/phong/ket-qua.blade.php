@extends(App\ThiThuB1\Hien::khung())
@section('tieu-de', 'Phiếu kết quả')
@section('muc', $toi->role === 'teacher' ? 'gv.index' : 'phong')
@section('trang')
@php
    use App\ThiThuB1\{Cham, Hien as H, ThongKe as T, To};
    $co = isset($s['writing']);
    $tong = $s['mc'] + ($s['writing'] ?? 0);
    $dat = $co && $tong >= Cham::DAT;
    $gv = $toi->role === 'teacher';
    $w = $e['parts']['W'] ?? [];
@endphp
<section class="hero">
    <div class="wrap hai">
        <div>
            <p>{{ $chu }} · {{ $e['title'] }}</p>
            <h1 style="margin-top:8px">{{ !$co ? 'Đã có điểm trắc nghiệm, chờ chấm Viết' : ($dat ? 'Bạn đạt bài thi thử' : 'Chưa đạt bài thi thử') }}</h1>
            <p style="margin-top:12px;font-size:17px;max-width:48ch">
                @if ($co){{ $dat ? 'Cao hơn mốc đạt ' . Cham::so($tong - Cham::DAT) . ' điểm.' : 'Còn thiếu ' . Cham::so(Cham::DAT - $tong) . ' điểm để tới mốc đạt.' }}@else Điểm cuối sẽ hiện khi bài Viết được chấm xong.@endif
                Nộp lúc {{ substr(H::ngay($a->submitted_at), 11, 5) }} ngày {{ H::vn((string) $a->submitted_at) }}.
            </p>
            @if ($a->retake)<p style="margin-top:14px;font-size:14px"><span class="chip amber">Thi lại</span> {{ T::GHI_CHU_LAI[$a->retake] ?? '' }}</p>@endif
        </div>
        <div class="bang-trang">
            <div class="hang"><h2 class="h18">Tổng điểm phần thi viết</h2><span class="head num" style="font-size:44px;font-weight:700;line-height:1">{{ Cham::so($tong) }}<span class="muted" style="font-size:19px"> / {{ $co ? Cham::TONG : 180 }}</span></span></div>
            @include('thi-thu-b1.phong.manh.thuoc-diem', ['diem' => ['L' => $s['lesen'], 'S' => $s['sprach'], 'H' => $s['hoeren'], 'W' => $s['writing'] ?? null]])
            @if (!$co)<div><span class="chip gray" @if ($choAi) data-cho-ai="{{ H::r('ai', $a->id, false) }}" @endif>{{ H::icon('clock', 14) }} {{ $choAi ? 'AI đang chấm Viết, chờ khoảng 1 phút' : 'Giáo viên đang chấm Viết' }}</span></div>@endif
        </div>
    </div>
</section>
<div class="wrap trang">
    <section class="card hop">
        <h2>Bảng điểm chi tiết</h2>
        <div class="scroll-x" style="margin-top:12px">
            <table class="tbl">
                <thead><tr><th>Phần thi</th><th>Câu đúng</th><th>Điểm mỗi câu</th><th>Điểm</th></tr></thead>
                <tbody>
                    @foreach ($e['parts'] as $pid => $p)
                        @continue($p['kind'] === 'letter' || empty($s['parts'][$pid]))
                        @php $x = $s['parts'][$pid]; @endphp
                        <tr><td><b>{{ $p['title'] }}</b></td><td class="num">{{ $x['correct'] }}/{{ $x['total'] }}</td><td class="num">{{ Cham::so($p['points']) }}</td><td class="num"><b>{{ Cham::so($x['points']) }}</b> / {{ Cham::so($x['max']) }}</td></tr>
                    @endforeach
                    <tr><td><b>Schriftlicher Ausdruck (Viết)</b></td>@if ($co)<td colspan="2" class="num">{{ Cham::cachTinhViet($g) }} <span class="muted">· chấm bởi {{ $g['grader'] }}</span></td><td class="num"><b>{{ Cham::so($s['writing']) }}</b> / 45</td>@else<td colspan="3">Chờ chấm</td>@endif</tr>
                    <tr style="background:var(--ground)"><td><b>Tổng</b></td><td colspan="2">Đạt từ {{ Cham::DAT }} điểm (60%)</td><td class="num"><b style="font-size:17px">{{ Cham::so($tong) }}</b> / {{ Cham::TONG }}</td></tr>
                </tbody>
            </table>
        </div>
        <p class="muted s14" style="margin-top:10px">Kỳ thi thật còn phần Nói 75 điểm, cần từ 45 điểm. Xem <a href="{{ route('thi-thu-b1.quy-dinh') }}#thang-diem">thang điểm đầy đủ và cách xếp loại</a>.</p>
    </section>

    @if ($g && ($g['comment'] || !empty($g['ai'])))
        <div class="card hop" style="display:grid;gap:14px">
            <h2>Nhận xét bài Viết</h2>
            @include('thi-thu-b1.phong.manh.nhan-xet', ['g' => $g, 'y' => $w['points'] ?? [], 'bai' => (string) $a->writing])
        </div>
    @endif

    <section class="card hop20">
        <h2 class="h18">Xem lại từng câu</h2>
        <p class="muted s14" style="margin-top:4px">Bấm vào từng phần để xem đáp án và giải thích. Câu sai được mở sẵn giải thích. Mọi câu, cả đúng lẫn sai, đã vào mục Ôn tập cá nhân.</p>
        <div style="display:grid;gap:10px;margin-top:12px">
            @foreach ($e['parts'] as $pid => $p)
                @continue($p['kind'] === 'letter')
                @php $cum = To::cum($p['explain'] ?? null); @endphp
                <details style="border:1px solid var(--line);border-radius:14px;padding:12px 16px">
                    <summary style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                        <b>{{ $p['title'] }}</b>
                        <span style="display:flex;gap:4px;flex-wrap:wrap;align-items:center">
                            @foreach ($p['items'] as $it)<span title="Câu {{ $it['n'] }}" style="width:10px;height:10px;border-radius:3px;background:var(--{{ Cham::dung($p, $ans, $it['n']) ? 'green' : 'red' }});display:inline-block"></span>@endforeach
                            <span class="num muted" style="margin-left:8px">{{ $s['parts'][$pid]['correct'] ?? 0 }}/{{ $s['parts'][$pid]['total'] ?? 0 }} · {{ Cham::so($s['parts'][$pid]['points'] ?? 0) }} đ</span>
                        </span>
                    </summary>
                    <div style="margin-top:10px">
                        @foreach ($p['items'] as $it)
                            @php
                                $n = $it['n'];
                                $ok = Cham::dung($p, $ans, $n);
                                $ex = $p['explain'][$n] ?? null;
                                $cau = $it['stem'] ?? ($p['kind'] !== 'headings' ? ($it['text'] ?? null) : null);
                                $mau = $ok ? 'green' : 'red';
                            @endphp
                            <div class="qrow" style="padding:10px 0">
                                <span class="qn num" style="background:var(--{{ $mau }}-soft);color:var(--{{ $mau }});border-color:transparent">{{ $n }}</span>
                                <div style="flex:1;min-width:0">
                                    @if ($cau)<p class="serif" style="font-size:15.5px">{{ $cau }}</p>@endif
                                    <p class="s14" style="margin-top:2px"><span class="muted">Bạn chọn:</span> <b style="color:var(--{{ $mau }})">{{ H::dapAn($p, $it, $ans[$n] ?? null) }}</b>@if (!$ok) · <span class="muted">Đáp án:</span> <b>{{ H::dapAn($p, $it, $p['key'][$n]) }}</b>@endif</p>
                                    @if ($ex && $ok)
                                        <details style="margin-top:4px"><summary class="muted" style="font-size:13.5px">Giải thích</summary><p class="s14 dong" style="margin-top:4px">{{ $ex }}</p></details>
                                    @elseif ($ex)
                                        <p class="s14 dong" style="margin-top:6px;padding:8px 12px;background:var(--amber-soft);border-radius:10px">{{ $ex }}</p>
                                    @endif
                                    @if ($cuaMinh)<span data-bao-loi='@json([$a->exam_id, $pid, $n])'></span>@endif
                                </div>
                            </div>
                        @endforeach
                        @php
                            $bai = [];
                            if ($cum && empty($p['audio'])) {
                                if ($p['kind'] === 'headings') foreach ($p['items'] as $it) $bai[] = ["Text {$it['n']}", $it['text'] ?? ''];
                                if ($p['kind'] === 'mc_text') foreach ($p['passages'] ?? [] as $x) $bai[] = [$x['title'] ?? '', $x['text']];
                                if ($p['kind'] === 'ads') foreach ($p['options'] ?? [] as $o) $bai[] = [$o['key'] . (!empty($o['title']) ? " · {$o['title']}" : ''), $o['text']];
                            }
                        @endphp
                        @if ($bai)
                            <details style="margin-top:8px"><summary class="dam s14">Bài đọc · tô vàng câu chứa đáp án</summary>
                                <div class="paper" style="padding:16px;margin-top:8px;font-size:15.5px;display:grid;gap:10px">
                                    @foreach ($bai as [$dau, $chu2])<div>@if ($dau)<b style="font-family:var(--f-ui);font-size:13.5px">{{ $dau }}</b>@endif{!! To::doan($chu2, $cum) !!}</div>@endforeach
                                </div>
                            </details>
                        @endif
                        @if ($cuaMinh)<p style="margin-top:10px"><a class="btn sm soft" href="{{ route('thi-thu-b1.luyen', [$a->exam_id, $pid]) }}">Luyện lại phần này</a></p>@endif
                        @if (!empty($p['transcript']))
                            <details style="margin-top:8px"><summary class="dam s14">Lời thoại bài nghe · tô vàng câu chứa đáp án</summary><div class="paper" style="padding:16px;margin-top:8px;font-size:15px">{!! To::doan($p['transcript'], $cum) !!}</div></details>
                        @endif
                    </div>
                </details>
            @endforeach
        </div>
    </section>

    @if (trim((string) $a->writing) !== '')
        <section class="card hop20">
            <h2 class="h18">Bài viết đã nộp</h2>
            <div class="paper dong" style="padding:20px;margin-top:10px" lang="de">{{ $a->writing }}</div>
            @if (!empty($w['sample']) && $co)
                <details style="margin-top:12px"><summary class="dam">Bài mẫu tham khảo</summary><div class="paper dong" style="padding:20px;margin-top:8px" lang="de">{{ $w['sample'] }}</div></details>
            @endif
        </section>
    @endif
    <div><a class="btn ghost" href="{{ $gv ? H::r('gv.index') : route('thi-thu-b1.phong') }}">{{ H::icon('back', 18) }} Quay lại</a></div>
</div>
@endsection
