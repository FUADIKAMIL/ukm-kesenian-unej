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
        $urls = config('services.wordpress.urls', []);
        if (!is_array($urls) || $urls === []) {
            $single = rtrim((string) config('services.wordpress.url', ''), '/');
            $urls = $single !== '' ? [$single] : [];
        }

        if ($urls === []) {
            throw new RuntimeException('WORDPRESS_URL belum diisi.');
        }

        $total = 0;
        foreach (array_values($urls) as $index => $baseUrl) {
            if (!is_string($baseUrl) || !str_starts_with($baseUrl, 'http')) {
                throw new RuntimeException("URL WordPress tidak valid: {$baseUrl} (harus diawali https://).");
            }
            $total += $this->syncSite($baseUrl, $index === 0);
        }

        return $total;
    }

    private function syncSite(string $baseUrl, bool $isPrimary): int
    {
        $endpoint = $this->resolveEndpoint($baseUrl);
        $host = strtolower((string) (parse_url($baseUrl, PHP_URL_HOST) ?: 'site'));
        $hostPrefix = Str::slug(preg_replace('~\.wordpress\.com$~', '', $host) ?: $host);
        $hostPrefix = mb_substr($hostPrefix, 0, 24);

        $perPage = max(1, min((int) config('services.wordpress.per_page', 50), 50));
        $username = config('services.wordpress.username');
        $password = config('services.wordpress.password');

        $client = Http::timeout(20)->acceptJson();
        if (filled($username) && filled($password)) {
            $client = $client->withBasicAuth((string) $username, (string) $password);
        }

        $posts = [];
        $page = 1;
        $totalPages = 1;
        do {
            $response = $client->get($endpoint, [
                '_embed' => 1,
                'per_page' => $perPage,
                'page' => $page,
                'status' => 'publish',
            ]);

            if ($response->failed()) {
                throw new RuntimeException("Gagal mengambil data dari {$host} halaman {$page} (HTTP {$response->status()}).");
            }

            $chunk = $response->json();
            if (!is_array($chunk) || $chunk === []) {
                break;
            }

            $posts = array_merge($posts, $chunk);
            if ($page === 1) {
                $totalPages = max(1, (int) ($response->header('X-WP-TotalPages') ?: 1));
            }
            $page++;
        } while ($page <= $totalPages);

        $count = 0;

        $existingRows = Content::select(['slug', 'metadata'])
            ->whereIn('section', ['berita', 'galeri'])
            ->get();

        $existingSlugs = $existingRows->pluck('slug')->flip();
        $existingWpKeys = [];
        foreach ($existingRows as $row) {
            $meta = $row->metadata ?? [];
            if (!empty($meta['wp_site']) && !empty($meta['wp_id'])) {
                $existingWpKeys[$meta['wp_site'] . ':' . $meta['wp_id']] = true;
            }
            if (!empty($meta['url'])) {
                $existingWpKeys['url:' . $meta['url']] = true;
            }
        }

        foreach ($posts as $post) {
            if (!is_array($post)) {
                continue;
            }

            $rawTitle = Str::squish($this->toPlainText($post['title']['rendered'] ?? ''));
            $wpSlug = Str::slug((string) ($post['slug'] ?? $rawTitle));
            if ($rawTitle === '' || $wpSlug === '') {
                continue;
            }

            $slug = $isPrimary
                ? mb_substr('wp-' . $wpSlug, 0, 160)
                : mb_substr('wp-' . $hostPrefix . '-' . $wpSlug, 0, 160);
            $link = (string) ($post['link'] ?? '');
            $wpKey = isset($post['id']) ? $host . ':' . $post['id'] : null;

            if (
                $existingSlugs->has($slug)
                || ($wpKey && isset($existingWpKeys[$wpKey]))
                || ($link !== '' && isset($existingWpKeys['url:' . $link]))
            ) {
                continue;
            }

            $htmlContent = (string) ($post['content']['rendered'] ?? '');
            $htmlExcerpt = preg_replace('~<a[^>]*class=["\'][^"\']*more-link[^"\']*["\'][^>]*>.*?</a>~is', '', (string) ($post['excerpt']['rendered'] ?? '')) ?? '';

            $body = $this->toPlainText($htmlContent);
            $excerpt = $this->toPlainText($htmlExcerpt);
            $summary = Str::limit(Str::squish($excerpt !== '' ? $excerpt : $body), 220);
            $images = $this->extractImages($post, $htmlContent);
            $image = $images[0] ?? null;
            $safeHtml = $this->sanitizeHtml($htmlContent);
            $date = !empty($post['date']) ? substr((string) $post['date'], 0, 10) : null;

            $item = new Content();
            $item->section = 'berita';
            $item->slug = $slug;
            $item->status = 'published';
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
                'wp_site' => $host,
                'wp_id' => isset($post['id']) ? (string) $post['id'] : null,
                'html' => $safeHtml !== '' ? $safeHtml : null,
            ]);
            $item->save();

            $existingSlugs->put($slug, true);
            if ($wpKey) {
                $existingWpKeys[$wpKey] = true;
            }
            if ($link !== '') {
                $existingWpKeys['url:' . $link] = true;
            }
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

    private function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="wp-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'figure', 'figcaption', 'img', 'a'];
        $cleanNode = function (\DOMNode $node) use (&$cleanNode, $allowed): void {
            for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
                $child = $node->childNodes->item($i);
                if (!$child) {
                    continue;
                }
                if ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
                        $node->removeChild($child);
                        continue;
                    }
                    if (!in_array($tag, $allowed, true)) {
                        $cleanNode($child);
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                        continue;
                    }

                    $keepAttrs = [];
                    if ($tag === 'img') {
                        $src = html_entity_decode($child->getAttribute('src'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (!str_starts_with($src, 'https://')) {
                            $node->removeChild($child);
                            continue;
                        }
                        $keepAttrs = [
                            'src' => $src,
                            'alt' => $child->getAttribute('alt'),
                            'loading' => 'lazy',
                        ];
                    } elseif ($tag === 'a') {
                        $href = html_entity_decode($child->getAttribute('href'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        if (preg_match('~^https?://~i', $href)) {
                            $keepAttrs = [
                                'href' => $href,
                                'target' => '_blank',
                                'rel' => 'noopener noreferrer',
                            ];
                        }
                    }

                    while ($child->attributes->length > 0) {
                        $child->removeAttributeNode($child->attributes->item(0));
                    }
                    foreach ($keepAttrs as $name => $value) {
                        $child->setAttribute($name, $value);
                    }

                    $cleanNode($child);
                }
            }
        };

        $root = $dom->getElementById('wp-root');
        if (!$root) {
            return '';
        }

        $cleanNode($root);
        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }
}