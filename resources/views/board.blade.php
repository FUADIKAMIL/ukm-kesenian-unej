@php
$members=$all->get('pengurus') ?? collect();
$positions=config('ukm.board');
$assigned=$members->filter(fn($m)=>!empty($m->metadata['posisi']))->keyBy(fn($m)=>$m->metadata['posisi']);
@endphp
<section class="board-section">
<div class="section-head"><h2>Struktur Pengurus</h2></div>
<div class="board-rows">
@foreach(config('ukm.board_rows') as $row)
<div class="board-row" style="--row-count:{{count($row)}}">
@foreach($row as $key)
@php($member=$assigned->get($key))
@include('board-card',['role'=>$positions[$key],'member'=>$member])
@endforeach
</div>
@endforeach
</div>
</section>


