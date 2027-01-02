<?php

namespace App\Services\Bunny;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class BunnyStreamClient
{
    public function isConfigured(): bool
    {
        return $this->libraryId() !== '' && $this->apiKey() !== '';
    }

    public function hasTokenKey(): bool
    {
        return $this->libraryId() !== '' && $this->tokenKey() !== '';
    }

    public function libraryId(): string
    {
        return trim((string) config('bunny.library_id', ''));
    }

    /**
     * Membuat objek video baru di Bunny Stream dan mengembalikan data respons (termasuk guid).
     *
     * @return array<string, mixed>
     */
    public function createVideo(string $title): array
    {
        $this->ensureConfigured();

        $url = sprintf('%s/library/%s/videos', $this->apiBaseUrl(), rawurlencode($this->libraryId()));

        try {
            $response = Http::timeout($this->timeout())
                ->acceptJson()
                ->withHeaders([
                    'AccessKey' => $this->apiKey(),
                ])
                ->post($url, [
                    'title' => $title,
                ]);
        } catch (ConnectionException) {
            throw new BunnyStreamException('Gagal terhubung ke layanan Bunny Stream.');
        }

        if (! $response->successful()) {
            throw new BunnyStreamException('Bunny Stream menolak pembuatan objek video (HTTP '.$response->status().').');
        }

        $data = $response->json();
        if (! is_array($data) || ! is_string($data['guid'] ?? null) || $data['guid'] === '') {
            throw new BunnyStreamException('Respons Bunny Stream tidak menyertakan GUID video.');
        }

        return $data;
    }

    /**
     * Mengambil metadata & status encoding terbaru langsung dari API Bunny Stream.
     *
     * @return array<string, mixed>
     */
    public function getVideo(string $videoId): array
    {
        $this->ensureConfigured();

        $url = sprintf(
            '%s/library/%s/videos/%s',
            $this->apiBaseUrl(),
            rawurlencode($this->libraryId()),
            rawurlencode($videoId),
        );

        try {
            $response = Http::timeout($this->timeout())
                ->acceptJson()
                ->withHeaders([
                    'AccessKey' => $this->apiKey(),
                ])
                ->get($url);
        } catch (ConnectionException) {
            throw new BunnyStreamException('Gagal terhubung ke layanan Bunny Stream saat memeriksa status video.');
        }

        if (! $response->successful()) {
            throw new BunnyStreamException('Gagal mengambil detail video dari Bunny Stream (HTTP '.$response->status().').');
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new BunnyStreamException('Respons detail video Bunny Stream tidak valid.');
        }

        return $data;
    }

    /**
     * Menghapus objek video dari Bunny Stream. Status 404 dianggap sudah terhapus.
     */
    public function deleteVideo(string $videoId): void
    {
        $this->ensureConfigured();

        $url = sprintf(
            '%s/library/%s/videos/%s',
            $this->apiBaseUrl(),
            rawurlencode($this->libraryId()),
            rawurlencode($videoId),
        );

        try {
            $response = Http::timeout($this->timeout())
                ->acceptJson()
                ->withHeaders([
                    'AccessKey' => $this->apiKey(),
                ])
                ->delete($url);
        } catch (ConnectionException) {
            throw new BunnyStreamException('Gagal terhubung ke layanan Bunny Stream saat menghapus video.');
        }

        if ($response->status() === 404) {
            return;
        }

        if (! $response->successful()) {
            throw new BunnyStreamException('Gagal menghapus video di Bunny Stream (HTTP '.$response->status().').');
        }
    }

    /**
     * Membuat tanda tangan upload TUS berbatas waktu:
     * SHA256(library_id + api_key + expiration_time + video_id)
     *
     * @return array{tus_endpoint: string, library_id: string, video_id: string, expiration_time: int, signature: string}
     */
    public function generateUploadSignature(string $videoId, ?int $expirationTime = null): array
    {
        $this->ensureConfigured();

        $ttl = max(60, (int) config('bunny.upload_signature_ttl', 3600));
        $expires = $expirationTime ?? now()->addSeconds($ttl)->timestamp;
        $libraryId = $this->libraryId();

        $signature = hash('sha256', $libraryId.$this->apiKey().$expires.$videoId);

        return [
            'tus_endpoint' => (string) config('bunny.tus_endpoint', 'https://video.bunnycdn.com/tusupload'),
            'library_id' => $libraryId,
            'video_id' => $videoId,
            'expiration_time' => $expires,
            'signature' => $signature,
        ];
    }

    /**
     * Membuat URL embed iframe bertanda tangan yang kedaluwarsa (default 3 jam):
     * SHA256(token_security_key + video_id + expires)
     *
     * @return array{url: string, expires: int}
     */
    public function generateEmbedUrl(string $videoId, ?int $ttlSeconds = null): array
    {
        $libraryId = $this->libraryId();
        $tokenKey = $this->tokenKey();

        if ($libraryId === '' || $tokenKey === '') {
            throw new BunnyStreamException('Konfigurasi Bunny Stream Embed Token belum lengkap.');
        }

        $ttl = max(60, $ttlSeconds ?? (int) config('bunny.embed_token_ttl', 10800));
        $expires = now()->addSeconds($ttl)->timestamp;
        $token = hash('sha256', $tokenKey.$videoId.$expires);

        $baseUrl = rtrim((string) config('bunny.embed_base_url', 'https://iframe.mediadelivery.net/embed'), '/');
        $url = sprintf(
            '%s/%s/%s?token=%s&expires=%d&responsive=true',
            $baseUrl,
            rawurlencode($libraryId),
            rawurlencode($videoId),
            $token,
            $expires,
        );

        return [
            'url' => $url,
            'expires' => $expires,
        ];
    }

    private function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new BunnyStreamException('Konfigurasi BUNNY_LIBRARY_ID atau BUNNY_API_KEY belum diisi.');
        }
    }

    private function apiBaseUrl(): string
    {
        return rtrim((string) config('bunny.api_base_url', 'https://video.bunnycdn.com'), '/');
    }

    private function apiKey(): string
    {
        return (string) config('bunny.api_key', '');
    }

    private function tokenKey(): string
    {
        return (string) config('bunny.token_key', '');
    }

    private function timeout(): int
    {
        return max(3, (int) config('bunny.timeout', 15));
    }
}
