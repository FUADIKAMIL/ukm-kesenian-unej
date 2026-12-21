@php
$photos=$all->get('hero',collect())->pluck('image')->filter()->unique()->values();
if($photos->isEmpty()) $photos->push($settings?->image ?: '/images/hero-1.jpg');
$title=$meta['heroTitle']??'Salam Budaya!';
$works=$all->get('karya',collect())->take(3);
$profile=$all->get('profil')?->first();
$news=$all->only(['agenda','berita'])->flatten(1)->sortByDesc('id')->take(4);
@endphp
<main class="home" id="main-content" tabindex="-1">
<section class="hero">
<div class="hero-art hero-fade-stage" aria-hidden="true"><img class="hero-fade-image is-visible" src="{{$photos->first()}}" data-photos="{{json_encode($photos)}}" alt=""></div>
<div class="container hero-copy">
<h1>@if($title==='Salam Budaya!')Salam <em>Budaya!</em>@else{{$title}}@endif</h1>
<p>{{$meta['heroDescription']??$settings?->summary??'Di sini kita bermain, tapi tidak main-main.'}}</p>
<div class="discover"><div class="discover-options" role="group" aria-label="Jelajahi UKM">
@foreach(['karya','galeri','agenda'] as $key)
<button aria-pressed="{{$loop->first?'true':'false'}}" data-preview="{{$key}}">{{$labels[$key]}}</button>
@endforeach
</div>
@foreach(['karya','galeri','agenda'] as $key)
@php($item=$all->get($key)?->first())
<a class="discover-preview" id="preview-{{$key}}" href="{{$item?->link??'/' . \App\Models\Content::publicPath($key)}}" @if(!$loop->first) hidden @endif>
@if($item?->image)<img src="{{$item->image}}" alt="">@endif
<span>{{$item?->title??'Lihat '.$labels[$key]}}</span></a>
@endforeach
</div></div></section>
@if($works->isNotEmpty())
<section class="container section works"><div class="section-head"><h2>Kegiatan terbaru</h2><a class="text-link" href="/kegiatan">Semua kegiatan</a></div>
@include('cards',['items'=>$works])
</section>
@endif
<section class="container section studio"><div><h2>Bidang seni</h2><a class="text-link" href="/bidang">Semua bidang</a></div>
<div class="field-list">@foreach($all->get('bidang',[]) as $e)<a href="{{$e->link}}">{{$e->title}}</a>@endforeach</div></section>
@if($news->isNotEmpty())
<section class="container section journal"><div class="section-head"><h2>Agenda &amp; berita</h2><a class="text-link" href="/agenda">Lihat agenda</a></div>
@foreach($news as $e)<a class="story" href="{{$e->link}}"><span>{{$e->date?->translatedFormat('j F Y')??$e->section}}</span><h3>{{$e->title}}</h3></a>@endforeach
</section>
@endif
</main>


