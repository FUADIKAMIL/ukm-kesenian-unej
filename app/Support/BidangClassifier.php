<?php

namespace App\Support;

class BidangClassifier
{
    public static function detect(string $title, string $slug = '', string $body = ''): ?string
    {
        $head = mb_strtolower($title . ' ' . str_replace('-', ' ', $slug));
        $content = mb_strtolower($body);

        $bestSlug = null;
        $bestScore = 0;

        foreach (config('ukm.galeri_bidang', []) as $bidangSlug => $cfg) {
            $score = 0;
            foreach ($cfg['keywords'] ?? [] as $keyword) {
                $pattern = '/\b' . preg_quote(mb_strtolower($keyword), '/') . '\b/u';
                if (preg_match_all($pattern, $head, $m)) {
                    $score += count($m[0]) * 3;
                }
                if ($content !== '' && preg_match_all($pattern, $content, $m)) {
                    $score += count($m[0]);
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestSlug = $bidangSlug;
            }
        }

        return $bestScore > 0 ? $bestSlug : null;
    }
}