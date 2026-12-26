<?php
namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\User;
use App\Services\MediaStorage;
use App\Services\WordPressSync;
use App\Http\Controllers\CmsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CmsController extends Controller
{
    private function check(): void
    {
        abort_unless(Auth::user()?->role === 'editor', 403);
    }

    public function login()
    {
        return Auth::check() ? redirect('/masboy/karya') : view('cms', ['section' => null]);
    }

    public function authenticate(Request $r)
    {
        $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::attempt($credentials + ['role' => 'editor'])) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $r->session()->regenerate();
        return redirect('/masboy/karya');
    }

    public function youtubeSync(\App\Services\YouTubeSync $sync)
    {
        $this->check();
        try {
            $count = $sync->run();
            return back()->with('notice', "Sinkronisasi selesai. $count video diproses.");
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['youtube' => 'Sinkronisasi gagal. Periksa koneksi dan konfigurasi YouTube API.']);
        }
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/masboy');
    }

    public function index(MediaStorage $storage, string $section, ?string $id = null)
    {
        $this->check();
        $labels = array_diff_key(Content::SECTIONS, array_flip(['hero', 'profil', 'pengaturan'])) + ['media' => 'Media', 'pengguna' => 'Pengguna'];
        abort_unless(isset($labels[$section]), 404);

        $q = trim((string) request('q', ''));
        $query = Content::where('section', $section);
        $edit = $id === 'baru' ? new Content : ($id ? (clone $query)->findOrFail($id) : null);

        $items = collect();
        if (!in_array($section, ['pengguna', 'media'], true)) {
            $items = $query->get()
                ->when($q !== '', fn ($col) => $col->filter(
                    fn ($i) => mb_stripos($i->title . ' ' . $i->summary . ' ' . $i->slug, $q) !== false
                ))
                ->sortByDesc(fn ($i) => [($i->date ?? $i->created_at)?->format('Y-m-d') ?? '0000-00-00', $i->id])
                ->values();
        }

        $users = $section === 'pengguna'
            ? User::all()->when($q !== '', fn ($col) => $col->filter(
                fn ($u) => mb_stripos($u->email . ' ' . $u->name, $q) !== false
            ))->values()
            : [];

        $media = $section === 'media'
            ? collect($storage->list())->when($q !== '', fn ($col) => $col->filter(
                fn ($f) => mb_stripos($f['name'] . ' ' . $f['url'], $q) !== false
            ))->values()->all()
            : [];

        return view('cms', compact('section', 'labels', 'items', 'edit', 'users', 'media', 'q'));
    }

    public function save(Request $r, MediaStorage $storage, string $section, ?int $id = null)
    {
        $this->check();
        abort_unless(isset(Content::SECTIONS[$section]) && !in_array($section, ['hero', 'profil', 'pengaturan'], true), 404);
        $item = $id ? Content::where('section', $section)->findOrFail($id) : new Content;
        if ($section === 'pengurus' && $r->filled('metadata.posisi')) {
            $position = $r->input('metadata.posisi');
            $label = is_string($position) ? (config('ukm.board')[$position] ?? null) : null;
            if (!$label) return back()->withErrors(['posisi' => 'Jabatan tidak valid.'])->withInput();
            $occupied = Content::where('section', 'pengurus')->where('metadata->posisi', $position)
                ->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
            if ($occupied) return back()->withErrors(['posisi' => 'Jabatan sudah terisi. Edit data yang ada.'])->withInput();
            $r->merge(['summary' => $label]);
        }
        $r->merge(['slug' => Str::slug($r->input('slug') ?: $r->input('title'))]);
        $data = $r->validate([
            'title' => 'required|string|max:200',
            'slug' => ['required', 'max:160', Rule::unique('contents')->where('section', $section)->ignore($item)],
            'summary' => 'nullable|string|max:1000',
            'body' => 'nullable|string|max:100000',
            'status' => 'required|in:draft,published',
            'date' => 'nullable|date',
            'image' => ['nullable', 'string', 'max:2000', 'regex:~^(https://|/images/|/storage/media/)~'],
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'photos' => 'nullable|array|max:12',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_photos' => 'nullable|array',
            'remove_photos.*' => 'integer|min:0',
            'metadata' => 'array:url,email,instagram,address,logo,heroTitle,heroDescription,primary,highlight,green,red,sejarah,visi,misi,struktur,lokasi,waktu,persyaratan,kontak,facebook,discord,humasName,humasPhone,perkapName,perkapPhone,urutan,posisi',
            'metadata.*' => 'nullable|string|max:2000',
            'metadata.url' => 'nullable|url:http,https',
            'metadata.email' => 'nullable|email',
            'metadata.facebook' => ['nullable', 'url:https', 'max:2000'],
            'metadata.discord' => ['nullable', 'url:https', 'max:2000'],
            'metadata.humasPhone' => ['nullable', 'regex:/^[+0-9 ()-]{6,30}$/'],
            'metadata.perkapPhone' => ['nullable', 'regex:/^[+0-9 ()-]{6,30}$/'],
            'metadata.logo' => ['nullable', 'regex:~^(https://|/images/|/storage/media/)~'],
            'metadata' => 'array:url,email,instagram,address,logo,heroTitle,heroDescription,primary,highlight,green,red,sejarah,visi,misi,struktur,lokasi,waktu,persyaratan,kontak,facebook,discord,humasName,humasPhone,perkapName,perkapPhone,urutan,posisi,bidang',
        ]);

        try {
            if ($r->hasFile('photo')) {
                $data['image'] = $storage->upload($r->file('photo'));
            }
            unset($data['photo']);

            if ($section === 'galeri') {
                $photos = $item->metadata['photos'] ?? [];
                foreach ($r->input('remove_photos', []) as $index) {
                    unset($photos[$index]);
                }
                foreach ($r->file('photos', []) as $photo) {
                    $photos[] = $storage->upload($photo);
                }
                $data['metadata']['photos'] = array_values($photos);
            }
            unset($data['photos'], $data['remove_photos']);
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['photo' => $e->getMessage()]);
        }

        if ($section === 'hero' && empty($data['image'])) {
            return back()->withInput()->withErrors(['image' => 'Pilih foto hero.']);
        }
        if ($section === 'karya' && $item->exists && isset($item->metadata['source'])
            && ($data['metadata']['url'] ?? null) === ($item->metadata['url'] ?? null)) {
            $data['metadata']['source'] = $item->metadata['source'];
        }

        if (in_array($section, ['berita', 'galeri'], true) && $item->exists) {
            foreach (['source', 'wp_site', 'wp_id', 'html', 'moved_from'] as $keepKey) {
                if (isset($item->metadata[$keepKey])) {
                    $data['metadata'][$keepKey] = $item->metadata[$keepKey];
                }
            }
        }

        if ($section === 'galeri') {
            $chosenBidang = $data['metadata']['bidang'] ?? '';
            $validBidang = array_keys(config('ukm.galeri_bidang', []));
            if ($chosenBidang === '' || !in_array($chosenBidang, $validBidang, true)) {
                $detected = BidangClassifier::detect($data['title'], $data['slug'], $data['body'] ?? '');
                $data['metadata']['bidang'] = $detected ?: null;
            }
        }

        $item->fill($data);
        $item->section = $section;
        $item->save();

        return redirect('/masboy/' . $section)->with('notice', 'Konten disimpan.');
    }

    public function delete(string $section, int $id)
    {
        $this->check();
        abort_if($user->id === Auth::id(), 403);
        Content::where('section', $section)->findOrFail($id)->delete();
        return back()->with('notice', 'Konten dihapus.');
    }

    public function users(Request $r)
    {
        $this->check();
        $data = $r->validate(['email' => 'required|email', 'role' => 'required|in:editor,remove', 'password' => 'nullable|string|min:12']);
        $user = User::firstOrNew(['email' => $data['email']]);
        abort_if($user->id === auth()->id(), 403);
        if ($data['role'] === 'remove') {
            if ($user->exists) $user->delete();
        } else {
            if (!$user->exists && empty($data['password'])) return back()->withErrors(['password' => 'Akun baru memerlukan kata sandi.']);
            if (!empty($data['password'])) $user->password = $data['password'];
            $user->name = $user->name ?: 'Pengurus';
            $user->role = $data['role'];
            $user->save();
        }
        return back()->with('notice', 'Akses diperbarui.');
    }

    public function moveToGaleri(int $id)
    {
        $this->check();
        $item = Content::where('section', 'berita')->findOrFail($id);

        $slug = $item->slug;
        $counter = 2;
        while (Content::where('section', 'galeri')->where('slug', $slug)->exists()) {
            $slug = mb_substr($item->slug, 0, 150) . '-' . $counter++;
        }

        $meta = $item->metadata ?? [];
        $meta['moved_from'] = 'berita';
        $meta = $item->metadata ?? [];
        $meta['moved_from'] = 'berita';
        $meta['bidang'] = BidangClassifier::detect($item->title, $slug, $item->body ?? '');

        $item->section = 'galeri';
        $item->slug = $slug;
        $item->metadata = $meta;
        $item->save();

        return redirect('/masboy/berita')->with('notice', 'Berita dipindahkan ke Galeri Karya.');
    }

    public function deleteMedia(Request $r, MediaStorage $storage)
    {
        $this->check();
        $file = $r->validate([
            'file' => ['required', 'regex:~^(media/)?[a-zA-Z0-9_-]+\.(jpg|jpeg|webp|png)$~'],
        ])['file'];
        $targetUrl = $storage->urlFor($file);

        if (Content::where('image', $targetUrl)->orWhere('metadata->logo', $targetUrl)->exists()) {
            return back()->withErrors(['file' => 'Gambar masih digunakan.']);
        }
        if (Content::where('section', 'galeri')->get()->contains(fn ($album) => in_array($targetUrl, $album->metadata['photos'] ?? [], true))) {
            return back()->withErrors(['file' => 'Gambar masih digunakan dalam album.']);
        }
        if (collect(config('konten-tetap', []))->contains(fn ($row) => ($row['image'] ?? null) === $targetUrl)) {
            return back()->withErrors(['file' => 'Gambar digunakan oleh konten tetap.']);
        }

        try {
            $storage->delete($file);
            return back()->with('notice', 'Gambar dihapus.');
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['file' => $e->getMessage()]);
        }
    }

    public function wordpressSync(WordPressSync $sync)
    {
        $this->check();
        try {
            $count = $sync->run();
            return back()->with('notice', "Sinkronisasi WordPress selesai. $count artikel diproses.");
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['wordpress' => $e->getMessage()]);
        }
    }
}