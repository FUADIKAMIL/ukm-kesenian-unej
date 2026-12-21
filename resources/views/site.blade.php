@php
$logo=$meta['logo']??'/images/ukm-logo.png';
$brand=$settings?->title??'UKM Kesenian UNEJ';
$colors=array_replace(\App\Models\Content::COLORS,array_filter($meta,fn($v)=>is_string($v)&&preg_match('/^#[a-f0-9]{6}$/iD',$v)));
@endphp
<!doctype html>
<html lang="id" style="--wine:{{$colors['primary']}};--gold:{{$colors['highlight']}};--green:{{$colors['green']}};--red:{{$colors['red']}};--on-gold:#141414;--on-primary:white">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $detail->title ?? ($labels[$section] ?? 'Beranda') }} · {{$brand}}</title>
<link rel="icon" href="{{$logo}}"><link rel="stylesheet" href="/fonts.css"><link rel="stylesheet" href="/site.css?v=8"><link rel="stylesheet" href="/sections.css?v=11"><script defer src="/site.js?v=10"></script><link rel="stylesheet" href="/glass.css?v=1"></head>
<body>
<a class="skip-link" href="#main-content">Langsung ke isi</a>
<header class="site-header {{$section?'':'over-photo'}}"><div class="nav-wrap">
@include('brand')
<button id="menu" class="menu-toggle" aria-label="Menu" aria-controls="site-nav" aria-expanded="false">☰</button>
<nav class="nav-links" id="site-nav" aria-label="Navigasi utama">
@foreach([''=>'Beranda','profil'=>'Tentang','bidang'=>'Bidang','karya'=>'Kegiatan','galeri'=>'Galeri Karya','agenda'=>'Agenda','berita'=>'Berita','rekrutmen'=>'Gabung UKM'] as $key=>$name)
<a href="/{{$key ? \App\Models\Content::publicPath($key) : ''}}" class="{{($section??'')===$key?'current':''}} {{$key==='rekrutmen'?'nav-join':''}}">{{$name}}</a>
@endforeach
</nav></div></header>
@if(!$section)
@include('home')
@else
<main id="main-content" tabindex="-1" class="container section public-page page-{{$section}} {{($detail || $section==='profil')?'prose':''}}">
@if($detail)
@include('detail')
@else
@include('listing')
@endif
</main>
@endif
@include('footer')

</body></html>











