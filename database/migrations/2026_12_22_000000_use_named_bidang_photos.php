<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private array $photos = [
        'fotografi-videografi' => ['/images/tari.jpg', '/images/bidang-fotografi.jpg'],
        'karawitan' => ['/images/musik.jpg', '/images/bidang-karawitan.jpg'],
        'musik' => ['/images/musik.jpg', '/images/bidang-musik.jpg'],
        'seni-rupa' => ['/images/seni-rupa.jpg', '/images/bidang-seni-rupa.jpg'],
        'tari' => ['/images/tari.jpg', '/images/bidang-tari.jpg'],
        'teater' => ['/images/teater.jpg', '/images/bidang-teater.jpg'],
        'penulisan-kreatif' => ['/images/teater.jpg', '/images/bidang-penulisan-kreatif.jpg'],
    ];

    public function up(): void
    {
        foreach ($this->photos as $slug => [$old, $new]) {
            DB::table('contents')->where('section', 'bidang')->where('slug', $slug)
                ->where('image', $old)->update(['image' => $new]);
        }
    }

    public function down(): void
    {
        foreach ($this->photos as $slug => [$old, $new]) {
            DB::table('contents')->where('section', 'bidang')->where('slug', $slug)
                ->where('image', $new)->update(['image' => $old]);
        }
    }
};
