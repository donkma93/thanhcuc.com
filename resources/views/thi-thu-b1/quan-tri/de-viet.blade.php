<div class="paper" style="padding:16px;margin-top:8px;font-size:15.5px;display:grid;gap:10px" lang="de">
    @if (!empty($t['intro']))<p>{{ $t['intro'] }}</p>@endif
    <p class="dong">{{ $t['letter'] ?? '' }}</p>
    <ul style="margin:0;padding-left:20px">@foreach ($t['points'] ?? [] as $y)<li>{{ $y }}</li>@endforeach</ul>
</div>
