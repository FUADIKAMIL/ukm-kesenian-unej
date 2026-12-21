<div class="card-grid">
@foreach($items as $e)
<a class="content-card" href="{{$e->link}}">
@if($e->image)
<div class="card-image">
<img src="{{$e->image}}" loading="lazy" alt="" @if($e->video()) data-video-thumbnail @endif>
@if($e->video())<span class="thumbnail-fallback" aria-hidden="true">Video YouTube</span>@endif
</div>
@endif
@if($e->date)<time>{{$e->date->translatedFormat('j F Y')}}</time>@endif
<h3>{{$e->title}}</h3>
@php($excerpt=$e->video() ? \App\Support\EditorialText::videoExcerpt($e->body ?: $e->summary) : $e->summary)
@if($excerpt)<p>{{$excerpt}}</p>@endif
</a>
@endforeach
</div>
