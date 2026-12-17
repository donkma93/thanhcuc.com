@extends('thi-thu-b1.quan-tri.khung')
@section('tieu-de', $e['title'])
@section('trang')
@php
    use App\ThiThuB1\{Hien as H, Kho, To};
    $a = array_key_exists($e['id'], $an);
@endphp
<div class="wrap trang">
    <div>
        <a class="ve" href="{{ route('admin.thi-thu-b1.kho-de') }}">{{ H::icon('back', 16) }} Kho đề</a>
        <div class="hang" style="align-items:center;margin-top:6px"><h1>{{ $e['title'] }}</h1><div class="cum"><span class="chip {{ $a ? 'gray' : 'green' }}">{{ $a ? 'Đang ẩn' : 'Đang hiện' }}</span>@include('thi-thu-b1.quan-tri.an-hien', ['e' => $e, 'a' => $a])</div></div>
        <p class="muted" style="margin-top:4px">{{ $e['subtitle'] }} · Trang này có đáp án, chỉ quản trị xem được.</p>
        @if ($a)<p class="alert" style="background:var(--amber-soft);color:var(--amber-ink);margin-top:10px">{{ $an[$e['id']] }}</p>@endif
        @if (!empty($e['ghiChuDuyet']))<details class="card" style="padding:12px 16px;margin-top:10px"><summary class="dam">Ghi chú khi duyệt đề ({{ count((array) $e['ghiChuDuyet']) }})</summary><ul class="s14" style="margin:8px 0 0;padding-left:20px">@foreach ((array) $e['ghiChuDuyet'] as $x)<li>{{ is_string($x) ? $x : json_encode($x, JSON_UNESCAPED_UNICODE) }}</li>@endforeach</ul></details>@endif
    </div>
    @foreach ($e['parts'] as $pid => $p)
        <details class="card hop20" id="{{ $pid }}">
            <summary><b>{{ $p['title'] }}</b> <span class="muted s14">· {{ $p['name'] }}</span></summary>
            <div style="display:grid;gap:14px;margin-top:12px">
                <p class="muted s14" lang="de">{{ $p['instruction'] }}</p>
                @if ($p['kind'] === 'letter_b2')
                    @foreach ($p['tasks'] as $t)<b>Đề {{ $t['id'] }} · {{ $t['label'] ?? '' }}</b>@include('thi-thu-b1.quan-tri.de-viet', ['t' => $t])@endforeach
                @elseif ($p['kind'] === 'letter')
                    @include('thi-thu-b1.quan-tri.de-viet', ['t' => $p])
                    @if (!empty($p['sample']))<details><summary class="dam">Bài mẫu</summary><div class="paper dong" style="padding:16px;margin-top:8px" lang="de">{{ $p['sample'] }}</div></details>@endif
                @else
                    @php $cum = To::cum($p['explain'] ?? null); @endphp
                    @if (!empty($p['audio']))<audio controls preload="none" src="{{ Kho::urlNghe($p['audio']) }}" style="width:100%"></audio>@endif
                    @foreach ($p['passages'] ?? [] as $x)<div class="paper" style="padding:16px;font-size:15.5px" lang="de">@if (!empty($x['title']))<b>{{ $x['title'] }}</b>@endif{!! To::doan($x['text'], $cum) !!}</div>@endforeach
                    @if (!empty($p['text']))<div class="paper dong" style="padding:16px;font-size:15.5px" lang="de">{{ preg_replace('/\[\[(\d+)\]\]/', '__($1)__', $p['text']) }}</div>@endif
                    @if (!empty($p['options']))<div class="paper" style="padding:16px;font-size:15px;display:grid;gap:8px" lang="de">@foreach ($p['options'] as $o)<div class="dong"><b>{{ $o['key'] }})</b> {{ $o['text'] }}</div>@endforeach</div>@endif
                    <div>
                        @foreach ($p['items'] as $it)
                            @php $n = $it['n']; @endphp
                            <div class="qrow" style="padding:10px 0">
                                <span class="qn num">{{ $n }}</span>
                                <div style="flex:1;min-width:0">
                                    @if ($it['stem'] ?? $it['text'] ?? null)<p class="serif dong" lang="de">{{ $it['stem'] ?? $it['text'] }}</p>@endif
                                    @if (!empty($it['options']))<p class="s14" lang="de">@foreach ($it['options'] as $k => $o)<span style="margin-right:14px"><b>{{ $k }})</b> {{ $o }}</span>@endforeach</p>@endif
                                    <p class="s14" style="margin-top:4px"><span class="muted">Đáp án:</span> <b style="color:var(--green)">{{ H::dapAn($p, $it, $p['key'][$n] ?? null) }}</b></p>
                                    @if (!empty($p['explain'][$n]))<p class="s14 muted dong">{{ $p['explain'][$n] }}</p>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if (!empty($p['transcript']))<details><summary class="dam s14">Lời thoại bài nghe</summary><div class="paper" style="padding:16px;margin-top:8px;font-size:15px" lang="de">{!! To::doan($p['transcript'], $cum) !!}</div></details>@endif
                @endif
            </div>
        </details>
    @endforeach
</div>
@endsection
