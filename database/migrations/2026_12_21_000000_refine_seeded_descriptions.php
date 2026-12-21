<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    private array $descriptions = [
        'fotografi-videografi' => ['Mengabadikan momen dan bercerita lewat gambar.', 'Fotografi dan videografi untuk mendokumentasikan peristiwa.'],
        'karawitan' => ['Mengenal dan mengolah bunyi gamelan bersama.', 'Mengenal gamelan dan mengolah bunyinya dalam karawitan.'],
        'musik' => ['Mengeksplorasi berbagai warna dan genre musik.', 'Mengeksplorasi berbagai genre musik.'],
        'seni-rupa' => ['Mengembangkan gagasan melalui karya visual.', 'Mengembangkan gagasan melalui karya seni rupa.'],
        'tari' => ['Berproses dalam ragam gerak dan koreografi.', 'Mempelajari ragam gerak dan koreografi.'],
        'teater' => ['Mengolah tubuh, suara, dan cerita di panggung.', 'Mengolah tubuh, suara, dan cerita di panggung.'],
        'penulisan-kreatif' => ['Menjelajahi cerita dan ekspresi melalui tulisan.', 'Mengembangkan cerita melalui penulisan kreatif.'],
    ];

    public function up(): void
    {
        foreach ($this->descriptions as $slug => [$old, $new]) {
            DB::table('contents')->where('section', 'bidang')->where('slug', $slug)
                ->where('summary', $old)->where('body', $old)
                ->update(['summary' => $new, 'body' => '']);
        }
    }

    public function down(): void
    {
        foreach ($this->descriptions as $slug => [$old, $new]) {
            DB::table('contents')->where('section', 'bidang')->where('slug', $slug)
                ->where('summary', $new)->where('body', '')
                ->update(['summary' => $old, 'body' => $old]);
        }
    }
};
