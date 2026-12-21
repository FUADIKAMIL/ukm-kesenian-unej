<footer class="site-footer" id="kontak">
<div class="container footer-grid">
<div class="footer-identity">
@include('brand')
@php
$socials = [
 'instagram'=>!empty($meta['instagram']) ? 'https://instagram.com/'.rawurlencode(ltrim($meta['instagram'],'@')) : 'https://instagram.com',
 'youtube'=>'https://www.youtube.com/@ukmkesenianunej',
 'email'=>!empty($meta['email']) ? 'mailto:'.$meta['email'] : null,
 'discord'=>($meta['discord'] ?? null) ?: 'https://discord.com',
 'facebook'=>($meta['facebook'] ?? null) ?: 'https://www.facebook.com',
];
@endphp
<div class="footer-socials">
@foreach($socials as $icon=>$url)
@if($url)
<a href="{{$url}}" aria-label="{{ucfirst($icon)}}" title="{{ucfirst($icon)}}" @if($icon!=='email') target="_blank" rel="noopener noreferrer" @endif>@include('social-icon')</a>
@endif
@endforeach
</div>
</div>
<nav class="footer-column" aria-label="Jelajahi">
<h2>Jelajahi</h2>
<a href="/">Beranda</a><a href="/profil">Tentang</a><a href="/bidang">Bidang Seni</a>
</nav>
<nav class="footer-column" aria-label="Dokumentasi">
<h2>Dokumentasi</h2>
<a href="/kegiatan">Kegiatan</a><a href="/galeri-karya">Galeri Karya</a>
<a href="/agenda">Agenda</a><a href="/berita">Berita</a>
</nav>
<nav class="footer-column" aria-label="Bergabung">
<h2>Bergabung</h2><a href="/rekrutmen">Penerimaan anggota</a>
</nav>
<section class="footer-column">
<h2>Kontak</h2>
@foreach(['Humas'=>'humas','Perkap'=>'perkap'] as $label=>$key)
<div class="footer-person">
<p>{{$label}}@if(!empty($meta[$key.'Name'])) · {{$meta[$key.'Name']}}@endif</p>
@if(!empty($meta[$key.'Phone']))
<a href="tel:{{preg_replace('/[^+0-9]/','',$meta[$key.'Phone'])}}">{{$meta[$key.'Phone']}}</a>
@else
<p>Nomor belum diisi</p>
@endif
</div>
@endforeach
</section>
</div>
<div class="container footer-bottom">© {{date('Y')}} {{$brand}}</div>
</footer>
