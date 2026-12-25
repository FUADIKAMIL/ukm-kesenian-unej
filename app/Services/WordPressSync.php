<?php

namespace App\Services;

use App\Models\Content;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class WordPressSync
{
    public function run(): int
    {
        $baseUrl = rtrim((string) config('services.wordpress.url', ''), '/');
        if ($baseUrl === '' || !str_starts_with($baseUrl, 'http')) {
            throw new RuntimeException('WORDPRESS_URL belum diisi atau harus diawali https://.');
        }

        $endpoint = $this->resolveEndpoint($baseUrl);
        $perPage = max(1, min((int) config('services.wordpress.per_page', 20), 50));
        $username = config('services.wordpress.username');
        $password = config('services.wordpress.password');

        $client = Http::timeout(20)->acceptJson();
        if (filled($username) && filled($password)) {
            $client = $client->withBasicAuth((string) $username, (string) $password);
        }

        $response = $client->get($endpoint, [
            '_embed' => 1,
            'per_page' => $perPage,
            'page' => 1,
            'status' => 'publish',
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Gagal mengambil data dari WordPress (HTTP ' . $response->status() . ').');
        }

        $posts = $response->json();
        if (!is_array($posts)) {
            throw new RuntimeException('Format respons WordPress tidak valid.');
        }

        $count = 0;
        foreach ($posts as $post) {
            if (!is_array($post)) {
                continue;
            }

            $rawTitle = Str::squish($this->toPlainText($post['title']['rendered'] ?? ''));
            $wpSlug = Str::slug((string) ($post['slug'] ?? $rawTitle));
            if ($rawTitle === '' || $wpSlug === '') {
                continue;
            }

            $htmlContent = (string) ($post['content']['rendered'] ?? '');
            $htmlExcerpt = preg_replace('~<a[^>]*class=["\'][^"\']*more-link[^"\']*["\'][^>]*>.*?</a>~is', '', (string) ($post['excerpt']['rendered'] ?? '')) ?? '';

            $slug = mb_substr('wp-' . $wpSlug, 0, 160);
            $body = $this->toPlainText($htmlContent);
            $excerpt = $this->toPlainText($htmlExcerpt);
            $summary = Str::limit(Str::squish($excerpt !== '' ? $excerpt : $body), 220);
            $images = $this->extractImages($post, $htmlContent);
            $image = $images[0] ?? null;
            $extraPhotos = count($images) > 1 ? array_slice($images, 1) : [];
            $date = !empty($post['date']) ? substr((string) $post['date'], 0, 10) : null;
            $link = (string) ($post['link'] ?? '');

            $item = Content::firstOrNew(['section' => 'berita', 'slug' => $slug]);
            if (!$item->exists) {
                $item->status = 'published';
            }

            $item->title = mb_substr($rawTitle, 0, 200);
            $item->summary = $summary;
            $item->body = $body;
            if ($image) {
                $item->image = $image;
            }
            $item->date = $date;
            $item->metadata = array_filter([
                'url' => $link !== '' ? $link : null,
                'source' => 'wordpress',
                'wp_id' => isset($post['id']) ? (string) $post['id'] : null,
                'photos' => $extraPhotos !== [] ? $extraPhotos : null,
            ]);
            $item->save();
            $count++;
        }

        return $count;
    }

    private function resolveEndpoint(string $baseUrl): string
    {
        $host = parse_url($baseUrl, PHP_URL_HOST) ?: '';
        if (str_ends_with(strtolower($host), '.wordpress.com')) {
            return "https://public-api.wordpress.com/wp/v2/sites/{$host}/posts";
        }

        return "{$baseUrl}/wp-json/wp/v2/posts";
    }

    /** @return array<int, string> */
    private function extractImages(array $post, string $htmlContent): array
    {
        $images = [];

        $candidates = [
            $post['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null,
            $post['jetpack_featured_media_url'] ?? null,
        ];

        foreach ($candidates as $url) {
            if (is_string($url) && str_starts_with($url, 'https://')) {
                $images[] = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        if (preg_match_all('~<img[^>]+src=["\'](https://[^"\']+)["\']~i', $htmlContent, $matches)) {
            foreach ($matches[1] as $url) {
                $images[] = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return array_values(array_unique($images));
    }

    private function toPlainText(string $html): string
    {
        $text = preg_replace('~<(br|p|div|h[1-6]|li|tr|figcaption)[^>]*>~i', "\n", $html) ?? $html;
        $text = preg_replace('~</(p|div|h[1-6]|li|blockquote|figcaption)>~i', "\n\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = preg_replace("/\r\n|\r/", "\n", $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }
}