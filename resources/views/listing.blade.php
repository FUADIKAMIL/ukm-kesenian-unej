<h1 class="page-title">{{$section==='pengaturan'?'Kontak & informasi':$labels[$section]}}</h1>
@if($section==='pengaturan')
<div class="contact-list">
@if($email=$meta['email']??null)<p>Email · <a href="mailto:{{$email}}">{{$email}}</a></p>@endif
@if($ig=$meta['instagram']??null)<p>Instagram · <a href="https://instagram.com/{{rawurlencode(ltrim($ig,'@'))}}">{{'@'.ltrim($ig,'@')}}</a></p>@endif
<p>{{$meta['address']??''}}</p>
<p>YouTube · <a href="https://www.youtube.com/@ukmkesenianunej">UKM Kesenian UNEJ</a></p>
</div>
@elseif($section==='karya')
<form method="get" action="/kegiatan" class="catalog-filter">
<label>Cari kegiatan<input name="q" value="{{request('q')}}" placeholder="Judul atau deskripsi"></label>
<label>Tahun<select name="tahun"><option value="">Semua tahun</option>
@foreach($years as $year)<option value="{{$year}}" @selected(request('tahun')===$year)>{{$year}}</option>@endforeach
</select></label>
<button class="button dark">Cari</button><a class="text-link" href="/kegiatan">Reset</a>
</form>
@if($items->isEmpty())
<p class="empty">Tidak ada kegiatan yang sesuai.</p>
@else
@include('cards')
@if(method_exists($items, 'hasPages') && $items->hasPages())
<nav class="pagination" aria-label="Halaman kegiatan">
@if($items->previousPageUrl())<a href="{{$items->previousPageUrl()}}">← Sebelumnya</a>@endif
<span>Halaman {{$items->currentPage()}} dari {{$items->lastPage()}}</span>
@if($items->nextPageUrl())<a href="{{$items->nextPageUrl()}}">Berikutnya →</a>@endif
</nav>
@endif
@endif
@elseif($section==='galeri')
<div class="bidang-filter-grid" role="navigation" aria-label="Filter bidang galeri karya">
<a href="/galeri-karya" class="bidang-filter-card {{empty($activeBidang)?'is-active':''}}">
<strong>Semua Karya</strong>
<span>{{$bidangCounts['all'] ?? 0}} karya</span>
</a>
@foreach($galeriBidang as $bSlug => $bCfg)
<a href="/galeri-karya?bidang={{$bSlug}}" class="bidang-filter-card {{($activeBidang ?? '')===$bSlug?'is-active':''}}">
<strong>{{$bCfg['label']}}</strong>
<span>{{$bidangCounts[$bSlug] ?? 0}} karya</span>
</a>
@endforeach
</div>
@if($items->isEmpty())
<p class="empty">Belum ada karya untuk bidang ini.</p>
@else
@include('cards')
@endif
@elseif($section==='profil')
@php($profile=$items->first())
<div class="about-intro">
<img src="{{$logo}}" alt="Logo UKM Kesenian UNEJ" class="about-logo">
<div><h2>{{$profile->title ?? 'UKM Kesenian UNEJ'}}</h2>
<p class="lead">{{$profile->summary ?? 'Unit Kegiatan Mahasiswa Kesenian Universitas Jember.'}}</p></div>
</div>
<div class="about-cards">
@foreach(['visi'=>'Visi','misi'=>'Misi'] as $key=>$label)
<section class="about-card"><h2>{{$label}}</h2><p class="body-text">{{$profile->metadata[$key] ?? 'Belum ada informasi yang diterbitkan.'}}</p></section>
@endforeach
</div>
@foreach($items as $e)
@if($e->body || !empty($e->metadata['sejarah']) || !empty($e->metadata['struktur']))
<article class="feature-story">
@if($e->body)<p class="body-text">{{$e->body}}</p>@endif
@foreach(['sejarah'=>'Sejarah','struktur'=>'Struktur kepengurusan'] as $key=>$label)
@if(!empty($e->metadata[$key]))<section class="detail-block"><h2>{{$label}}</h2><p class="body-text">{{$e->metadata[$key]}}</p></section>@endif
@endforeach
</article>
@endif
@endforeach
@include('board')
@elseif($section==='rekrutmen')
@forelse($items as $e)
<article class="feature-story">
@if($e->image)<img class="detail-image" src="{{$e->image}}" alt="">@endif
<h2>{{$e->title}}</h2><p class="lead">{{$e->summary}}</p><p class="body-text">{{$e->body}}</p>
@foreach(['sejarah'=>'Sejarah','visi'=>'Visi','misi'=>'Misi','struktur'=>'Struktur kepengurusan','persyaratan'=>'Persyaratan','kontak'=>'Kontak'] as $key=>$label)
@if(!empty($e->metadata[$key]))<section class="detail-block"><h2>{{$label}}</h2><p class="body-text">{{$e->metadata[$key]}}</p></section>@endif
@endforeach
@if(!empty($e->metadata['url']))<a class="button dark" href="{{$e->metadata['url']}}" target="_blank" rel="noopener noreferrer">Buka tautan</a>@endif
</article>
@empty<p class="empty">Informasi belum diterbitkan.</p>@endforelse
@else
@if($items->isEmpty())
<p class="empty">{{$section==='agenda'?'Belum ada jadwal kegiatan yang diumumkan.':'Belum ada konten yang diterbitkan.'}}</p>
@elseif($section==='berita')
@php($featured=$items->first())
<a class="featured-story" href="{{$featured->link}}">
@if($featured->image)<img src="{{$featured->image}}" alt="">@endif
<div><span class="eyebrow">Berita utama</span><h2>{{$featured->title}}</h2><p>{{$featured->summary}}</p></div>
</a>
@include('cards',['items'=>$items->skip(1)])
@elseif($section==='agenda')
<div class="agenda-list">
@foreach($items as $e)
<a href="{{$e->link}}" class="agenda-item">
@if($e->image)<img src="{{$e->image}}" alt="" loading="lazy">@endif
<div><span class="eyebrow">{{$e->date?->translatedFormat('j F Y')??'Tanggal menyusul'}}</span>
<h2>{{$e->title}}</h2><p>{{$e->metadata['lokasi']??''}} {{$e->metadata['waktu']??''}}</p><p>{{$e->summary}}</p></div>
</a>
@endforeach
</div>
@else
@include('cards')
@endif
@endif