<?php
namespace App\Services;
use App\Models\Content;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class YouTubeSync
{
    public function run(): int
    {
        $channel = config('services.youtube.channel');
        $key = config('services.youtube.key');
        $videos = [];
        if ($key) {
            $token = null;
            do {
                $page = Http::timeout(20)->get('https://www.googleapis.com/youtube/v3/playlistItems', array_filter([
                    'part'=>'snippet,contentDetails','playlistId'=>'UU'.substr($channel,2),
                    'maxResults'=>50,'pageToken'=>$token,'key'=>$key,
                ]))->throw()->json();
                foreach ($page['items'] ?? [] as $item) {
                    $s = $item['snippet'] ?? [];
                    if (in_array($s['title'] ?? '', ['Private video','Deleted video'], true)) continue;
                    $videos[] = [$item['contentDetails']['videoId'] ?? '', $s['title'] ?? '', $s['description'] ?? '', $item['contentDetails']['videoPublishedAt'] ?? $s['publishedAt'] ?? null];
                }
                $token = $page['nextPageToken'] ?? null;
            } while ($token);
        } else {
            $xml = Http::timeout(20)->get('https://www.youtube.com/feeds/videos.xml', ['channel_id'=>$channel])->throw()->body();
            $feed = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
            if (!$feed) throw new RuntimeException('Feed YouTube tidak valid.');
            foreach ($feed->entry as $entry) {
                $yt = $entry->children('http://www.youtube.com/xml/schemas/2015');
                $media = $entry->children('http://search.yahoo.com/mrss/');
                $videos[] = [(string)$yt->videoId,(string)$entry->title,(string)($media->group->description ?? ''),(string)$entry->published];
            }
        }
        $existing = [];
        foreach (Content::where('section','karya')->get() as $content) {
            if ($id = $content->video()) $existing[$id] = $content;
        }
        $count = 0;
        foreach ($videos as [$id, $title, $description, $date]) {
            if (!preg_match('/^[\w-]{11}$/D', $id) || !$title) {
                continue;
            }

            if (
                isset($existing[$id])
                || Content::where('section', 'karya')->where('slug', 'youtube-' . $id)->exists()
            ) {
                continue;
            }

            $item = new Content();
            $item->section = 'karya';
            $item->slug = 'youtube-' . $id;
            $item->status = 'published';
            $item->title = mb_substr($title, 0, 200);
            $item->summary = mb_substr($description, 0, 220);
            $item->body = $description;
            $item->image = 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
            $item->date = $date ? substr($date, 0, 10) : null;
            $item->metadata = [
                'url' => 'https://www.youtube.com/watch?v=' . $id,
                'source' => $key ? 'youtube_api' : 'youtube_feed',
            ];
            $item->save();
            $existing[$id] = $item;
            $count++;
        }

        return $count;
    }
}
