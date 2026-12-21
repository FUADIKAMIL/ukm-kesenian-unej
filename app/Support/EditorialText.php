<?php

namespace App\Support;

use Illuminate\Support\Str;

class EditorialText
{
    public static function videoDescription(?string $text): string
    {
        $lines = preg_split('/\R/u', $text ?? '') ?: [];
        $kept = [];
        $channelNote = false;
        foreach ($lines as $line) {
            $trimmed = trim($line);
            // Remove the channel's repeated support and social prompts.
            if (preg_match('/^(?:Mau mendukung karya kami lebih jauh lagi\?|Ikuti informasi terbaru dari UKM Kesenian Universitas Jember dengan)/iu', $trimmed)) {
                $channelNote = true;
                continue;
            }
            if ($channelNote && preg_match('/^(?:(?:Instagram, Facebook, Twitter|Lynk|Email)\s*:|(?:https?:\/\/)?lynk\.id\/ukmkesenianunej(?:\/\S*)?$)/iu', $trimmed)) {
                continue;
            }
            if ($trimmed !== '') $channelNote = false;
            if ($trimmed !== '' && preg_match('/^[\s\-_=*•]+$/u', $trimmed)) {
                continue;
            }
            $kept[] = rtrim($line);
        }
        return trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", $kept)) ?? '');
    }

    public static function videoExcerpt(?string $text): string
    {
        return Str::limit(Str::squish(self::videoDescription($text)), 160);
    }
}
