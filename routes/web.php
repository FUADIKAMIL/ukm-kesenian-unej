<?php
use App\Http\Controllers\CmsController;
use App\Models\Content;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;

Route::prefix('masboy')->controller(CmsController::class)->group(function () {
    Route::get('/', 'login')->name('login');
    Route::post('login', 'authenticate')->middleware('throttle:5,1');
    Route::middleware('auth')->group(function () {
        Route::post('logout', 'logout');
        Route::post('youtube-sync', 'youtubeSync');
        Route::post('wordpress-sync', 'wordpressSync');
        Route::post('pengguna', 'users');
        Route::post('media', 'deleteMedia');
        Route::post('{section}/simpan/{id?}', 'save')->whereNumber('id');
        Route::post('{section}/hapus/{id}', 'delete')->whereNumber('id');
        Route::post('berita/pindah-galeri/{id}', 'moveToGaleri')->whereNumber('id');
        Route::get('{section}/{id?}', 'index');
    });
});

Route::get('/pengaturan', fn () => redirect('/#kontak', 301));

Route::get('/{section}/{slug?}', function (Request $request, string $section, ?string $slug = null) {
    return redirect('/' . Content::publicPath($section) . ($slug ? '/' . $slug : '') . ($request->getQueryString() ? '?' . $request->getQueryString() : ''), 301);
})->whereIn('section', ['karya', 'galeri']);

Route::get('/{section?}/{slug?}', function (Request $request, ?string $section = null, ?string $slug = null) {
    $section = ['kegiatan' => 'karya', 'galeri-karya' => 'galeri'][$section] ?? $section;
    $labels = Content::SECTIONS;
    abort_if($section && (!isset($labels[$section]) || $section === 'hero' || $section === 'pengurus'), 404);
    $all = Content::where('status', 'published')->whereNotIn('section', ['hero', 'profil', 'pengaturan'])->orderByDesc('id')->get()->toBase()->groupBy('section');
    $fixed = collect(config('konten-tetap', []))->filter(fn ($row) => ($row['status'] ?? '') === 'published')
        ->map(fn ($row) => array_replace($row, ['metadata' => json_encode($row['metadata'] ?? null, JSON_UNESCAPED_UNICODE)]));
    foreach (Content::hydrate($fixed->values()->all()) as $item) {
        $group = $all->get($item->section, collect());
        $group->push($item);
        $all->put($item->section, $group);
    }
    if ($all->has('karya')) {
        $all->put('karya', $all->get('karya')
            ->filter(fn ($i) => ($i->metadata['source'] ?? null) === 'youtube_api')
            ->sortByDesc(fn ($i) => [($i->date ?? $i->created_at)->format('Y-m-d'), $i->id])
            ->values());
    }
    $today = now('Asia/Jakarta')->toDateString();
    if ($all->has('agenda')) {
        [$upcoming, $past] = $all->get('agenda')->partition(fn ($i) => !$i->date || $i->date->format('Y-m-d') >= $today);
        $all->put('agenda', $upcoming->sortBy(fn ($i) => $i->date?->format('Y-m-d') ?? '9999')->concat($past->sortByDesc('date'))->values());
    }
    foreach (['berita', 'galeri'] as $sectionKey) {
        if ($all->has($sectionKey)) {
            $all->put($sectionKey, $all->get($sectionKey)->sortByDesc(fn ($i) => [($i->date ?? $i->created_at)->format('Y-m-d'), $i->id])->values());
        }
    }
    $settings = $all->get('pengaturan')?->first();
    $meta = $settings?->metadata ?? [];
    $items = $all->get($section, collect());
    $detail = $slug ? $items->firstWhere('slug', $slug) : null;
    abort_if($slug && !$detail, 404);
    $years = collect();
    if ($section === 'karya' && !$slug) {
        $years = $items->pluck('date')->filter()->map(fn ($d) => $d->format('Y'))->unique()->sortDesc()->values();
        $q = mb_substr((string) $request->query('q', ''), 0, 100);
        $year = (string) $request->query('tahun', '');
        $items = $items->filter(fn ($i) =>
            ($q === '' || mb_stripos($i->title . ' ' . $i->summary, $q) !== false)
            && ($year === '' || $i->date?->format('Y') === $year))->values();
        $page = max(1, min((int) $request->query('page', 1), max(1, (int) ceil($items->count() / 24))));
        $items = new LengthAwarePaginator($items->forPage($page, 24)->values(), $items->count(), 24, $page,
            ['path' => $request->url(), 'query' => $request->query()]);
    }

    $galeriBidang = config('ukm.galeri_bidang', []);
    $activeBidang = '';
    $bidangCounts = [];
    if ($section === 'galeri' && !$slug) {
        $bidangCounts['all'] = $items->count();
        foreach (array_keys($galeriBidang) as $bSlug) {
            $bidangCounts[$bSlug] = 0;
        }
        $items = $items->map(function ($i) use (&$bidangCounts, $galeriBidang) {
            $b = $i->metadata['bidang'] ?? null;
            if (!$b || !isset($galeriBidang[$b])) {
                $b = \App\Support\BidangClassifier::detect($i->title, $i->slug, $i->body ?? '');
            }
            if ($b && isset($bidangCounts[$b])) {
                $bidangCounts[$b]++;
            }
            $i->setAttribute('resolved_bidang', $b);
            return $i;
        });

        $requestedBidang = (string) $request->query('bidang', '');
        if ($requestedBidang !== '' && isset($galeriBidang[$requestedBidang])) {
            $activeBidang = $requestedBidang;
            $items = $items->filter(fn ($i) => $i->getAttribute('resolved_bidang') === $activeBidang)->values();
        }
    }
    return view('site', compact('section','labels','all','settings','meta','items','detail','years','galeriBidang','activeBidang','bidangCounts'));
});
