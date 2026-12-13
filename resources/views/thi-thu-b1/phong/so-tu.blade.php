@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Sổ từ')
@section('noi-dung')
@php use App\ThiThuB1\{Hien as H, Kho, ThongKe as T}; @endphp
@include('thi-thu-b1.phong.dau', ['o' => 'so-tu'])
<main class="wrap trang">
    <div>
        <h1>Sổ từ · {{ count($tu) }} từ</h1>
        <p class="muted" style="margin-top:4px">Ở chế độ Luyện, bôi đen một từ trong đề rồi bấm "Dịch" để xem nghĩa, hoặc "Lưu Sổ từ". Ghi nghĩa tiếng Việt để ôn lại; câu gốc giúp nhớ cách dùng.</p>
        @if (count($tu))
            <button type="button" class="btn amber" data-the-lat style="margin-top:12px">{{ H::icon('book', 18) }} Ôn bằng thẻ lật · {{ count($tu) }} từ</button>
            <script type="application/json" id="b1-the">{{ H::json($tu->map(fn ($w) => ['w' => $w->word, 'm' => (string) $w->meaning, 'c' => preg_replace('/^[„“”"\'\s>]+|[„“”"\'\s]+$/u', '', (string) $w->context), 'luu' => route('thi-thu-b1.sua-tu', $w->id, false)])->values()) }}</script>
        @endif
    </div>
    @if (!count($tu))
        <div class="card hop"><p class="muted">Chưa có từ nào.</p></div>
    @else
        <section class="card" style="padding:8px">
            @foreach ($tu as $w)
                @php
                    $cau = preg_replace('/^[„“”"\'\s]+|[„“”"\'\s]+$/u', '', $w->context);
                    $tin = array_filter([Kho::ma(Kho::de($w->exam_id)), $w->part_id ? (T::PHAN[$w->part_id] ?? $w->part_id) : '', H::ngay($w->created_at, 10)]);
                @endphp
                <div class="qrow" id="t{{ $w->id }}" style="flex-wrap:wrap;align-items:center">
                    <div style="flex:1 1 260px;min-width:0">
                        <div class="serif" lang="de" style="font-size:18px;font-weight:600">{{ $w->word }}</div>
                        @if ($cau)<div class="serif muted" lang="de" style="font-size:14.5px;font-style:italic">„{{ $cau }}“</div>@endif
                        <div class="muted" style="font-size:12.5px">{{ implode(' · ', $tin) }}</div>
                    </div>
                    <form action="{{ route('thi-thu-b1.sua-tu', $w->id) }}" method="post" style="display:flex;gap:6px;flex:1 1 300px">
                        @csrf
                        <label for="m-{{ $w->id }}" class="sr-only">Nghĩa của {{ $w->word }}</label>
                        <input id="m-{{ $w->id }}" name="meaning" class="input" value="{{ $w->meaning }}" placeholder="Nghĩa tiếng Việt…" style="flex:1;min-width:0;min-height:40px">
                        <button class="btn sm ghost" type="submit">Lưu</button>
                    </form>
                    <div class="cum" style="gap:10px">
                        <a href="https://glosbe.com/de/vi/{{ rawurlencode($w->word) }}" target="_blank" rel="noopener noreferrer" style="font-size:13.5px">Tra từ ↗</a>
                        <form action="{{ route('thi-thu-b1.sua-tu', $w->id) }}" method="post">@csrf<button class="linkbtn" name="viec" value="xoa" type="submit" aria-label="Xoá {{ $w->word }}">Xoá</button></form>
                    </div>
                </div>
            @endforeach
        </section>
    @endif
</main>
@endsection
