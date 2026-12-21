<article class="board-card">
<div class="board-photo">
@if($member?->image)<img src="{{$member->image}}" alt="Foto {{$member->title}}" loading="lazy">
@else<span aria-hidden="true">—</span>@endif
</div>
<div class="board-info"><p class="board-role">{{$role}}</p><h3>{{$member?->title ?? 'Belum diisi'}}</h3>
@if($member?->body)<p class="board-bio">{{$member->body}}</p>@endif
</div></article>
