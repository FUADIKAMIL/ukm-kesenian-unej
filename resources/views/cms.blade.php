<!doctype html>
<html lang="id" style="--wine:#183b80;--gold:#f2d34f;--green:#16704a;--on-primary:white">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Pengurus · UKM Kesenian UNEJ</title>
<link rel="icon" href="/images/ukm-logo.png"><link rel="stylesheet" href="/fonts.css"><link rel="stylesheet" href="/site.css?v=7"><link rel="stylesheet" href="/admin.css?v=4"><link rel="stylesheet" href="/glass.css?v=1"></head>
<body class="admin-shell">
@if(!$section)
<form class="login-box form-grid" method="post" action="/masboy/login">
@csrf
<img src="/images/ukm-logo.png" class="login-logo" alt="UKM Kesenian UNEJ" width="64">
<h1>Masuk pengurus</h1>
@if($errors->any())<p class="error">{{$errors->first()}}</p>@endif
<label>Email<input type="email" name="email" autocomplete="username" required></label>
<label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
<button class="button primary">Masuk</button></form>
@else
<header class="admin-top">
@include('brand',['logo'=>'/images/ukm-logo.png','brand'=>'UKM Kesenian UNEJ'])
<form method="post" action="/masboy/logout">@csrf<button>Keluar</button></form></header>
<div class="admin-layout"><nav class="admin-nav">
@foreach($labels as $key=>$label)
<a class="{{$key===$section?'selected':''}}" href="/masboy/{{$key}}">{{$key==='pengaturan'?'Pengaturan':$label}}</a>
@endforeach
</nav>
<main class="admin-main">
<h1>{{$section==='pengaturan'?'Pengaturan':$labels[$section]}}</h1>
@if(session('notice'))<p class="notice">{{session('notice')}}</p>@endif
@foreach($errors->all() as $error)<p class="error">{{$error}}</p>@endforeach
<div class="admin-panel">
@if(!$edit)
<div class="admin-toolbar">
<div class="admin-toolbar-actions">
@if($section==='karya')
<form method="post" action="/masboy/youtube-sync">
@csrf
<button class="button primary">Sinkronkan YouTube</button>
</form>
@endif
@if($section==='berita')
<form method="post" action="/masboy/wordpress-sync">
@csrf
<button class="button primary">Sinkronkan WordPress</button>
</form>
@endif
@if(!in_array($section, ['pengaturan', 'pengguna', 'media'], true) || ($section==='pengaturan' && $items->isEmpty()))
<a href="/masboy/{{$section}}/baru" class="button primary">Tambah konten</a>
@endif
</div>
<form method="get" action="/masboy/{{$section}}" class="admin-search">
<input type="search" name="q" value="{{$q ?? ''}}" placeholder="Cari di {{$labels[$section]}}...">
<button class="button primary">Cari</button>
@if(!empty($q))<a class="text-link" href="/masboy/{{$section}}">Reset</a>@endif
</form>
</div>
@endif
@if($section==='pengguna')
@foreach($users as $u)<p>{{$u->email}} · {{$u->role}}</p>@endforeach
<form class="form-grid" method="post" action="/masboy/pengguna">
@csrf
<label>Email akun baru atau yang ingin diubah<input name="email" type="email" required></label>
<label>Kata sandi baru (minimal 12 karakter, kosongkan jika tetap)<input name="password" type="password" autocomplete="new-password" minlength="12"></label>
<label>Akses<select name="role"><option value="editor">Editor</option><option value="remove">Hapus akses</option></select></label>
<button class="button primary" onclick="return confirm('Perbarui akses akun ini?')">Perbarui akses</button></form>
@elseif($section==='media')
@forelse($media as $file)
<form method="post" action="/masboy/media" class="admin-row">@csrf
<img width="96" src="{{$file['url']}}" alt=""><input readonly value="{{$file['url']}}">
<input type="hidden" name="file" value="{{$file['name']}}"><button onclick="return confirm('Hapus gambar ini?')">Hapus</button></form>
@empty<p>Belum ada gambar yang diunggah.</p>@endforelse
@elseif($edit)
<form class="form-grid" action="/masboy/{{$section}}/simpan{{$edit->exists?'/'.$edit->id:''}}" method="post" enctype="multipart/form-data">
@csrf
<label>{{$section==='pengaturan'?'Nama organisasi':($section==='pengurus'?'Nama pengurus':'Judul')}}<input required name="title" value="{{old('title',$edit->title)}}"></label>
<label>Slug (otomatis jika kosong)<input name="slug" value="{{old('slug',$edit->slug)}}"></label>

@if($section==='pengurus')
<label>Jabatan<select name="metadata[posisi]" required>
<option value="">Pilih jabatan</option>
@foreach(config('ukm.board') as $key=>$label)
<option value="{{$key}}" @selected(old('metadata.posisi',$edit->metadata['posisi'] ?? request('posisi'))===$key)>{{$label}}</option>
@endforeach
</select></label>

<label>Profil singkat (opsional)<textarea name="body">{{old('body',$edit->body)}}</textarea></label>
@elseif($section!=='hero')
<label>Ringkasan<textarea name="summary">{{old('summary',$edit->summary)}}</textarea></label>
<label>Isi<textarea rows="8" name="body">{{old('body',$edit->body)}}</textarea></label>
<label>Tanggal<input type="date" name="date" value="{{old('date',$edit->date?->format('Y-m-d'))}}"></label>
<label>Tautan eksternal atau YouTube<input type="url" name="metadata[url]" value="{{old('metadata.url',$edit->metadata['url']??'')}}"></label>
@endif
@php
$fields = match($section) {
    'profil' => ['sejarah'=>'Sejarah','visi'=>'Visi','misi'=>'Misi','struktur'=>'Struktur kepengurusan'],
    'agenda' => ['lokasi'=>'Lokasi','waktu'=>'Waktu'],
    'rekrutmen' => ['persyaratan'=>'Persyaratan','kontak'=>'Kontak pengurus'],
    default => []
};
@endphp
@foreach($fields as $k=>$label)
<label>{{$label}}<textarea name="metadata[{{$k}}]">{{old('metadata.'.$k,$edit->metadata[$k]??'')}}</textarea></label>
@endforeach
@if($section==='galeri')
@foreach($edit->metadata['photos'] ?? [] as $index=>$photo)
<label><img width="120" src="{{$photo}}" alt=""><span><input type="checkbox" name="remove_photos[]" value="{{$index}}"> Keluarkan dari album</span></label>
@endforeach
<label>Bidang karya (kosongkan untuk deteksi otomatis)
<select name="metadata[bidang]">
<option value="">Otomatis (deteksi dari judul / slug / isi)</option>
@foreach(config('ukm.galeri_bidang', []) as $bSlug => $bCfg)
<option value="{{$bSlug}}" @selected(old('metadata.bidang', $edit->metadata['bidang'] ?? '') === $bSlug)>{{$bCfg['label']}}</option>
@endforeach
</select></label>
<label>Tambah foto album (maks. 12 per unggahan, 4 MB per foto)<input type="file" name="photos[]" multiple accept="image/png,image/jpeg,image/webp"></label>
@endif
@if($edit->image)<img width="180" src="{{$edit->image}}" alt="">@endif
<label>URL gambar<input name="image" value="{{old('image',$edit->image)}}"></label>
<label>Unggah gambar pengganti (maks. 4 MB)<input type="file" name="photo" accept="image/png,image/jpeg,image/webp"></label>
<label>Status<select name="status"><option value="draft">Draf</option><option value="published" @selected(old('status',$edit->status)==='published')>Terbit</option></select></label>
<div class="admin-actions"><button class="button primary">Simpan</button><a href="/masboy/{{$section}}">Batal</a></div>
</form>
@else
@if($section==='pengurus')
<div class="board-admin-slots">
@foreach(config('ukm.board') as $key=>$label)
@php($slot=$items->first(fn($i)=>($i->metadata['posisi'] ?? null)===$key))
<div class="admin-row"><span>{{$label}} · {{$slot?->title ?? 'Belum diisi'}}</span>
<a class="text-link" href="{{$slot ? '/masboy/pengurus/'.$slot->id : '/masboy/pengurus/baru?posisi='.$key}}">{{$slot ? 'Edit' : 'Isi'}}</a></div>
@endforeach
</div>
@endif
@if($section!=='pengaturan'||$items->isEmpty())@endif
@foreach($items as $item)
<div class="admin-row">
<div class="admin-item-info">
<strong>{{$item->title}}</strong>
<small>
{{$item->date?->translatedFormat('j M Y') ?? 'Tanpa tanggal'}}
@if($section==='galeri') · {{config('ukm.galeri_bidang.'.($item->metadata['bidang'] ?? '').'.label', 'Belum ada bidang')}}@endif
· {{$item->status==='published'?'Terbit':'Draf'}}
</small>
</div>
<div class="admin-actions"><a href="/masboy/{{$section}}/{{$item->id}}">Edit</a>
@if($section==='berita')
<form method="post" action="/masboy/berita/pindah-galeri/{{$item->id}}">@csrf<button onclick="return confirm('Pindahkan berita ini ke Galeri Karya?')">Pindah ke Karya</button></form>
@endif
<form method="post" action="/masboy/{{$section}}/hapus/{{$item->id}}">@csrf<button onclick="return confirm('Hapus konten ini?')">Hapus</button></form></div></div>
@endforeach
@endif
</div></main></div>
@endif
</body></html>