@php($wpHtml = (in_array($section, ['berita', 'galeri'], true) && !empty($detail->metadata['html'])) ? $detail->metadata['html'] : null)
<a class="text-link" href="/{{\App\Models\Content::publicPath($section)}}">← {{$labels[$section]}}</a>
<span class="eyebrow detail-kicker">{{$labels[$section]}}</span>
<h1>{{$detail->title}}</h1>
@if($detail->date)<time>{{$detail->date->translatedFormat('j F Y')}}</time>@endif
@if($detail->summary && !$detail->video() && !$wpHtml)<p class="lead">{{$detail->summary}}</p>@endif
@if($detail->video())
<iframe class="work-video" title="{{$detail->title}}" src="https://www.youtube-nocookie.com/embed/{{$detail->video()}}" loading="lazy" allowfullscreen></iframe>
@elseif($detail->image && !$wpHtml)
<img src="{{$detail->image}}" class="detail-image" alt="{{$detail->title}}">
@endif
@if($detail->video())
@php($description=\App\Support\EditorialText::videoDescription($detail->body ?: $detail->summary))
@if($description)<p class="body-text">{{$description}}</p>@endif
@elseif($wpHtml)
<div class="body-text wp-content">{!! $wpHtml !!}</div>
@elseif($detail->body && $detail->body!==$detail->summary)
<p class="body-text">{{$detail->body}}</p>
@endif
@foreach(['sejarah'=>'Sejarah','visi'=>'Visi','misi'=>'Misi','struktur'=>'Struktur kepengurusan','lokasi'=>'Lokasi','waktu'=>'Waktu','persyaratan'=>'Persyaratan','kontak'=>'Kontak'] as $key=>$label)
@if(!empty($detail->metadata[$key]))
<section class="detail-block"><h2>{{$label}}</h2><p class="body-text">{{$detail->metadata[$key]}}</p></section>
@endif
@endforeach
@if($section === 'galeri' && !empty($detail->metadata['photos']))
<div class="album-grid" data-album>
@foreach($detail->metadata['photos'] as $photo)
<a href="{{$photo}}" data-album-photo><img src="{{$photo}}" loading="lazy" alt="{{$detail->title}}"></a>
@endforeach
</div>
@endif
@if($url=$detail->metadata['url']??null)
<a class="button dark" href="{{$url}}" target="_blank" rel="noopener noreferrer">{{$detail->video()?'Tonton di YouTube':($section==='rekrutmen'?'Buka pendaftaran':'Buka tautan')}}</a>
@endif


@if($section === 'galeri' && !empty($detail->metadata['photos']))
<dialog class="album-viewer" aria-label="Foto album">
<button type="button" data-close aria-label="Tutup">Tutup ×</button>
<img alt="{{$detail->title}}">
<div><button type="button" data-prev>← Sebelumnya</button><span data-count></span><button type="button" data-next>Berikutnya →</button></div>
</dialog>
@endif