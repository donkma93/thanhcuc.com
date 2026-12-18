@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Phòng thi thử ' . App\ThiThuB1\Cap::ten())
@section('noi-dung')
@php
    use App\ThiThuB1\{Cap, Cham, Hien as H, Kho, ThongKe as T};
    $cuoi = $xong[0]->s ?? null;
@endphp
@include('thi-thu-b1.phong.dau', ['o' => 'phong'])
@php
    $cl = $lich['conLai'];
    $dau = $lich['viec'][0] ?? null;
    $uoc = [];
    foreach (T::TOI_DA as $k => $max) {
        $uoc[$k] = $sanSang[$k]['pct'] === null ? null : $sanSang[$k]['pct'] / 100 * $max;
    }
    $duSo = !in_array(null, $uoc, true);
    $tongUoc = array_sum(array_filter($uoc));
@endphp
<section class="hero">
    <div class="wrap hai">
        <div>
            <h1>Chào {{ $toi->name }}</h1>
            <p style="margin-top:12px;font-size:17px;max-width:46ch">
                @if ($cl !== null && $cl > 0)Còn <b style="color:var(--amber)">{{ $cl }} ngày</b> tới ngày thi.@elseif ($cl === 0)Hôm nay là ngày thi. Chúc bạn thi tốt!@else Làm đề như thi thật, biết ngay mình đang ở đâu.@endif
                @if ($dau)Việc nên làm trước: {{ mb_strtolower(mb_substr($dau['title'], 0, 1)) . mb_substr($dau['title'], 1) }}, khoảng {{ $dau['minutes'] }} phút.@endif
            </p>
            <div class="cum" style="margin-top:22px;gap:10px">
                @if ($dau && isset($dau['examId']))
                    <form action="{{ route('thi-thu-b1.bat-dau', $dau['examId']) }}" method="post">@csrf<button class="btn amber to" type="submit">{{ isset($dangLam[$dau['examId']]) ? 'Làm tiếp bài thi' : 'Bắt đầu thi thử' }} {{ H::icon('arrow', 18) }}</button></form>
                @elseif ($dau)
                    <a class="btn amber to" href="{{ $dau['href'] }}">Bắt đầu {{ H::icon('arrow', 18) }}</a>
                @endif
                <a class="btn trong to" href="#kho-de">Chọn đề thi</a>
            </div>
        </div>
        <div class="bang-trang">
            @if ($duSo)
                <div class="hang"><h2 class="h18">Ước tính điểm phần thi viết</h2><span class="head num" style="font-size:30px;font-weight:700">{{ Cham::so(round($tongUoc)) }}<span class="muted" style="font-size:16px"> / {{ Cham::TONG }}</span></span></div>
            @else
                <div><h2 class="h18">Bạn đang có bao nhiêu điểm?</h2><p class="s14" style="margin-top:4px">Làm đủ Đọc, Ngữ pháp, Nghe và Viết để thấy điểm ước tính so với mốc đạt.</p></div>
            @endif
            @include('thi-thu-b1.phong.manh.thuoc-diem', ['diem' => $uoc])
            @if ($duSo)<p class="s14">{{ $tongUoc >= Cham::DAT ? 'Theo kết quả gần đây, bạn đang trên mốc đạt ' . Cham::so(round($tongUoc) - Cham::DAT) . ' điểm.' : 'Theo kết quả gần đây, bạn còn thiếu khoảng ' . Cham::so(Cham::DAT - round($tongUoc)) . ' điểm để đạt.' }}</p>@endif
        </div>
    </div>
</section>
<nav class="mucluc no-print" aria-label="Các mục trong trang"><div class="wrap">
    <a href="#lich-hoc">Hôm nay</a><a href="#kho-de">Thi thử trọn đề</a><a href="#luyen">Luyện kỹ năng lẻ</a><a href="#on-tap">Ôn câu đã làm</a><a href="#tien-bo">Tiến bộ</a><a href="#lich-su">Lịch sử</a>
</div></nav>
<main class="wrap trang">
    @include('thi-thu-b1.phong.manh.lich-hoc')

    <section class="card hop" aria-labelledby="kho-de">
        <h2 id="kho-de">Thi thử trọn đề {{ Cap::ten() }}</h2>
        <p class="muted" style="margin-top:4px">Làm cả bài thi viết theo đúng thứ tự và thời gian như phòng thi thật. Nộp xong có phiếu điểm ngay.@if (Cap::b2()) Ở B2, bài nghe phát một lần; phần Viết chọn 1 trong 2 đề, ít nhất 150 từ, giáo viên chấm.@endif</p>
        <div class="ds-de">
            @foreach ($de as $e)
                @continue(!Kho::tronDe($e))
                @php $do = isset($dangLam[$e['id']]); $l = $gv ? null : ($lai[$e['id']] ?? null); @endphp
                <article class="the-de {{ $do ? 'do' : ($l ? 'xong' : '') }}">
                    <div class="bia"><b>{{ Kho::ma($e) }}</b><span class="s14" style="font-weight:600;text-align:right">{{ $do ? 'Đang làm dở' : ($l === 'thi lại' ? 'Đã thi' : ($l ? 'Đã luyện' : 'Đề mới')) }}</span></div>
                    <div class="than">
                        <div>
                            @php $ten = preg_replace('/^telc Deutsch B[12] – ' . preg_quote(Kho::ma($e), '/') . '\s*\((.*)\)$/u', '$1', $e['title']); @endphp
                            <h3 style="font-size:17px">{{ $ten }}</h3>
                            @php $phu = trim(preg_replace('/^' . preg_quote(Kho::ma($e), '/') . '( · )?|( · )?Thi thử$/u', '', $e['subtitle'])); if (preg_match('/^telc Deutsch B[12]$/u', $phu)) $phu = ''; @endphp
                            @if ($phu !== '')<p class="muted s14" style="margin-top:2px">{{ $phu }}</p>@endif
                            @if ($gv && !empty($e['status']) && $e['status'] !== 'Đã duyệt')<span class="chip gray" style="margin-top:8px" title="Giáo viên chưa duyệt xong đáp án của đề này">{{ $e['status'] }}</span>@endif
                            @if (isset($an[$e['id']]))<span class="chip red" style="margin-top:8px" title="{{ $an[$e['id']] }}">Ẩn với học viên</span>@endif
                        </div>
                        @php $phut = Cap::b2() ? array_column($e['blocks'], 'minutes', 'id') + ['LS' => 90, 'H' => 20, 'W' => 30] : ['LS' => 90, 'H' => 30, 'W' => 30]; @endphp
                        <div class="gio3"><span style="border-color:#01505A">Đọc, Ngữ pháp {{ $phut['LS'] }}’</span><span style="border-color:#F57F25">Nghe {{ $phut['H'] }}’</span><span style="border-color:#F9D200">Viết {{ $phut['W'] }}’</span></div>
                        @if ($l && !$do)<p class="muted s13">{{ $l === 'thi lại' ? 'Thi lại được, nhưng điểm không tính vào tiến bộ.' : 'Bạn đã xem đáp án một phần, điểm không tính vào tiến bộ.' }}</p>@endif
                        <form action="{{ route('thi-thu-b1.bat-dau', $e['id']) }}" method="post">@csrf<button class="btn {{ $l && !$do ? 'ghost' : '' }}" type="submit">{{ $do ? 'Làm tiếp' : ($l === 'thi lại' ? 'Thi lại' : 'Bắt đầu thi') }} {{ H::icon('arrow', 18) }}</button></form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="card hop" aria-labelledby="luyen">
        @php
            $nguonPhan = [];
            foreach ($de as $e) {
                foreach (T::PHAN as $pid => $_) {
                    if (isset($e['parts'][$pid])) $nguonPhan[$pid][Kho::luyenLe($e) ? 'on' : 'de'][] = $e;
                }
            }
        @endphp
        <h2 id="luyen">Luyện kỹ năng lẻ {{ Cap::ten() }}</h2>
        <p class="muted" style="margin-top:4px;max-width:76ch">Chọn một phần để luyện riêng. Không tính giờ; bấm <b>Kiểm tra</b> là có đáp án, giải thích và câu chứa đáp án được tô trong bài. Nút có số là phần bạn đã làm (số là kết quả tốt nhất).</p>
        <div class="ky-nang">
            @foreach (['L' => 'Đọc', 'S' => 'Ngữ pháp', 'H' => 'Nghe'] as $kn => $tenKn)
                <div class="kn-khoi">
                    <h3 class="kn-ten">{{ $tenKn }}</h3>
                    @foreach (T::PHAN as $pid => $ten)
                        @continue($pid[0] !== $kn || empty($nguonPhan[$pid]))
                        <div class="kn-hang">
                            <div class="kn-phan">{{ $ten }}</div>
                            <div style="display:grid;gap:8px">
                                @foreach (['de' => 'Từ đề thi thử', 'on' => 'Bài ôn'] as $loai => $nhan)
                                    @continue(empty($nguonPhan[$pid][$loai]))
                                    <div class="kn-nguon"><span class="kn-nhan">{{ $nhan }}</span><span class="cum" style="gap:6px">
                                    @foreach ($nguonPhan[$pid][$loai] as $e)
                                        @php $b = $tot["{$e['id']}/$pid"] ?? null; $ma = Kho::ma($e); @endphp
                                        <a class="btn sm {{ $b ? 'ghost' : 'soft' }}" href="{{ route('thi-thu-b1.luyen', [$e['id'], $pid]) }}" title="{{ $e['title'] }}" aria-label="{{ $ten }} – {{ $e['title'] }}{{ $b ? ', tốt nhất ' . $b->best . '/' . $b->total : '' }}">{{ $ma }}@if ($b)<span class="num kn-diem">{{ $b->best }}/{{ $b->total }}</span>@endif</a>
                                    @endforeach</span></div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div class="kn-khoi">
                <h3 class="kn-ten">Viết</h3>
                <div class="kn-hang">
                    <div class="kn-phan">Viết thư</div>
                    <div>
                        @if ($soViet)
                            <a class="btn sm soft" href="{{ route('thi-thu-b1.luyen-viet') }}">Luyện Viết · {{ $soViet }} đề {{ H::icon('arrow', 16) }}</a>
                        @else
                            <span class="muted s14">{{ Cap::b2() ? 'Phần Viết B2 luyện trong đề thi thử (chọn 1 trong 2 đề, giáo viên chấm).' : 'Chưa có đề Viết luyện riêng.' }}</span>
                        @endif
                    </div>
                </div>
                @if (!Cap::b2())
                    <div class="kn-hang">
                        <div class="kn-phan">Chưa biết bắt đầu từ đâu?</div>
                        <div><a class="btn sm ghost" href="{{ route('thi-thu-b1.chan-doan') }}">Bài chẩn đoán 30 câu {{ H::icon('arrow', 16) }}</a></div>
                    </div>
                @endif
            </div>
        </div>
        <p class="muted s13" style="margin-top:12px">Lưu ý: luyện trước một phần của đề thi thử thì lần thi thử đề đó sẽ không còn mới. Muốn giữ đề cho buổi thi thật, hãy luyện bằng <b>Bài ôn</b>.</p>
    </section>

    <section class="card hop" aria-labelledby="on-tap">
        @php $soSai = array_sum(array_map(fn ($g) => count($g['sai']), $on)); $soDung = array_sum(array_map(fn ($g) => count($g['dung']), $on)); @endphp
        <div class="hang" style="align-items:center">
            <h2 id="on-tap">Ôn câu đã làm</h2>
            @if ($on)
                <nav class="loc" aria-label="Chọn câu để ôn">
                    @foreach (['tat' => ['Tất cả', $soSai + $soDung], 'sai' => ['Câu sai', $soSai], 'dung' => ['Câu đúng', $soDung]] as $k => [$ten, $so])
                        <a href="{{ route('thi-thu-b1.phong', $k === 'tat' ? [] : ['on' => $k]) }}#on-tap" @if ($loaiOn === $k) aria-current="true" @endif>{{ $ten }} <span class="num">{{ $so }}</span></a>
                    @endforeach
                </nav>
            @endif
        </div>
        <p class="muted" style="margin-top:6px;max-width:76ch">{{ $on ? 'Mọi câu bạn đã làm đều ở đây, cả sai lẫn đúng, vì câu lần này đúng thì lần sau vẫn có thể sai. Phần nhiều câu sai đứng trước, rồi tới phần lâu chưa làm lại.' : 'Chưa có câu nào. Sau khi bạn thi thử hoặc luyện một phần, mọi câu đã làm, cả đúng lẫn sai, sẽ được gom về đây để ôn lại.' }}</p>
        @if ($on && !$onHien)<p style="margin-top:14px">{{ $loaiOn === 'sai' ? 'Không còn câu sai nào. Hãy ôn lại các câu đã đúng.' : 'Chưa có câu nào ở nhóm này.' }}</p>@endif
        @foreach (array_chunk($onHien, 9) as $i => $nhom)
            @if ($i === 1)<details style="margin-top:14px"><summary class="dam">Xem thêm {{ count($onHien) - 9 }} phần</summary>@endif
            <div class="ds-on">
                @foreach ($nhom as $g)
                    <a class="the-on" href="{{ route('thi-thu-b1.luyen', [$g['exam_id'], $g['part_id']]) }}">
                        <span class="hang" style="align-items:center;flex-wrap:nowrap"><b>{{ T::PHAN[$g['part_id']] ?? $g['part_id'] }}</b><span class="muted s13 kl">Đề {{ Kho::ma(Kho::de($g['exam_id'])) }}</span></span>
                        <span class="o-cau num">@foreach ($g['items'] as $n)<span class="{{ in_array($n, $g['sai'], true) ? 'sai' : '' }}" title="Câu {{ $n }}: {{ in_array($n, $g['sai'], true) ? 'đang sai' : 'đã đúng' }}">{{ $n }}</span>@endforeach</span>
                        <span class="hang s13" style="align-items:center"><span class="muted">Làm gần nhất {{ H::vn($g['luc']) }}</span><span style="color:var(--blue);font-weight:600">Ôn lại →</span></span>
                    </a>
                @endforeach
            </div>
            @if ($i >= 1 && $loop->last)</details>@endif
        @endforeach
    </section>

    @include('thi-thu-b1.phong.manh.tien-bo', ['ten' => 'Tiến bộ của bạn'])

    <section class="card hop">
        <h2 id="lich-su">Lịch sử làm bài</h2>
        @if (!count($xong))
            <p class="muted" style="margin-top:8px">Chưa có bài nào. Bắt đầu một đề ở trên.</p>
        @else
            <div class="scroll-x" style="margin-top:12px">
                <table class="tbl">
                    <thead><tr><th>Đề</th><th>Ngày nộp</th><th>Đọc</th><th>Ngữ pháp</th><th>Nghe</th><th>Viết</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($xong as $a)
                            <tr>
                                <td style="font-weight:600">{{ Kho::de($a->exam_id)['title'] ?? $a->exam_id }} @if ($a->retake)<span class="chip gray" title="{{ T::GHI_CHU_LAI[$a->retake] ?? '' }}">Thi lại</span>@endif</td>
                                <td class="num">{{ H::ngay($a->submitted_at) }}</td>
                                <td class="num">{{ Cham::so($a->s['lesen']) }}/75</td><td class="num">{{ Cham::so($a->s['sprach']) }}/30</td><td class="num">{{ Cham::so($a->s['hoeren']) }}/75</td>
                                <td>@if (isset($a->s['writing']))<span class="num">{{ Cham::so($a->s['writing']) }}/45</span>@else<span class="chip gray">Chờ chấm</span>@endif</td>
                                <td><a href="{{ route('thi-thu-b1.ket-qua', $a->id) }}">Xem phiếu</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</main>
@endsection
