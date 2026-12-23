<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MediaStorage
{
    public function usesSupabase(): bool
    {
        return filled(config('services.supabase.url'))
            && filled(config('services.supabase.key'));
    }

    public function upload(UploadedFile $file): string
    {
        if (!$this->usesSupabase()) {
            return '/storage/' . $file->store('media', 'public');
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $name = Str::random(32) . '.' . $ext;
        $url = config('services.supabase.url');
        $key = config('services.supabase.key');
        $bucket = config('services.supabase.bucket');

        $response = Http::timeout(20)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $key,
                'apikey' => $key,
                'x-upsert' => 'true',
            ])
            ->withBody(file_get_contents($file->getRealPath()), $file->getMimeType() ?: 'image/jpeg')
            ->post("{$url}/storage/v1/object/{$bucket}/{$name}");

        if ($response->failed()) {
            throw new RuntimeException('Gagal mengunggah gambar ke Supabase Storage.');
        }

        return "{$url}/storage/v1/object/public/{$bucket}/{$name}";
    }

    /** @return array<int, array{name: string, url: string}> */
    public function list(): array
    {
        if (!$this->usesSupabase()) {
            return collect(Storage::disk('public')->files('media'))
                ->map(fn (string $file) => ['name' => $file, 'url' => '/storage/' . $file])
                ->all();
        }

        $url = config('services.supabase.url');
        $key = config('services.supabase.key');
        $bucket = config('services.supabase.bucket');

        $response = Http::timeout(20)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $key,
                'apikey' => $key,
            ])
            ->post("{$url}/storage/v1/object/list/{$bucket}", [
                'prefix' => '',
                'limit' => 200,
                'offset' => 0,
                'sortBy' => ['column' => 'created_at', 'order' => 'desc'],
            ]);

        if ($response->failed()) {
            return [];
        }

        return collect($response->json() ?? [])
            ->filter(fn ($row) => is_array($row) && !empty($row['name']) && preg_match('/\.(jpg|jpeg|png|webp)$/i', $row['name']))
            ->map(fn ($row) => [
                'name' => $row['name'],
                'url' => "{$url}/storage/v1/object/public/{$bucket}/{$row['name']}",
            ])
            ->values()
            ->all();
    }

    public function urlFor(string $name): string
    {
        if (!$this->usesSupabase()) {
            return '/storage/' . ltrim($name, '/');
        }

        $url = config('services.supabase.url');
        $bucket = config('services.supabase.bucket');

        return "{$url}/storage/v1/object/public/{$bucket}/" . ltrim($name, '/');
    }

    public function delete(string $name): void
    {
        if (!$this->usesSupabase()) {
            Storage::disk('public')->delete($name);
            return;
        }

        $url = config('services.supabase.url');
        $key = config('services.supabase.key');
        $bucket = config('services.supabase.bucket');

        $response = Http::timeout(20)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $key,
                'apikey' => $key,
            ])
            ->delete("{$url}/storage/v1/object/{$bucket}", [
                'prefixes' => [ltrim($name, '/')],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gagal menghapus gambar dari Supabase Storage.');
        }
    }
}