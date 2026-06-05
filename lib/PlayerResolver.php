<?php

declare(strict_types=1);

final class PlayerResolver
{
    private string $userAgent;

    public function __construct(string $userAgent)
    {
        $this->userAgent = $userAgent;
    }

    /**
     * @return array{player_url: ?string, embed_url: ?string, stream_url: ?string}
     */
    public function resolve(?string $playerUrl): array
    {
        $empty = ['player_url' => $playerUrl, 'embed_url' => null, 'stream_url' => null];
        if ($playerUrl === null || $playerUrl === '') {
            return $empty;
        }

        $embed = $this->findInnerSrc($playerUrl);
        if ($embed === null) {
            return $empty;
        }

        $stream = $this->resolveStreamUrl($embed, $playerUrl);

        return [
            'player_url' => $playerUrl,
            'embed_url' => $embed,
            'stream_url' => $stream,
        ];
    }

    private function findInnerSrc(string $playerUrl): ?string
    {
        if ($this->looksLikeStream($playerUrl)) {
            return $playerUrl;
        }

        $html = $this->httpGet($playerUrl);
        if ($html === null) {
            return null;
        }

        $patterns = [
            '/<media-player[^>]+src=["\']([^"\']+)["\']/i',
            '/<iframe[^>]+src=["\']([^"\']+)["\']/i',
            '/<video[^>]+src=["\']([^"\']+)["\']/i',
            '/<source[^>]+src=["\']([^"\']+)["\']/i',
            '/["\'](https?:\/\/files\.akuma-player\.xyz\/view\/[^"\']+)["\']/i',
            '/["\'](https?:\/\/[^"\']+\.m3u8[^"\']*)["\']/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                return $this->absolutize($m[1], $playerUrl);
            }
        }

        return null;
    }

    private function resolveStreamUrl(string $embedUrl, string $playerUrl): ?string
    {
        if ($this->looksLikeStream($embedUrl)) {
            return $embedUrl;
        }

        $host = parse_url($embedUrl, PHP_URL_HOST) ?: '';
        if (str_contains($host, 'akuma-player')) {
            $referer = $this->refererFor($playerUrl, $embedUrl);
            $body = $this->httpGet($embedUrl, $referer);
            if ($body !== null && str_contains($body, '#EXTM3U')) {
                return $embedUrl;
            }
        }

        return $this->looksLikeStream($embedUrl) ? $embedUrl : null;
    }

    private function looksLikeStream(string $url): bool
    {
        return (bool) preg_match('/\.m3u8(\?|$)|\/view\/[a-f0-9-]+/i', $url);
    }

    private function refererFor(string $playerUrl, string $embedUrl): string
    {
        if (str_contains($embedUrl, '/view/')) {
            return $embedUrl;
        }
        $host = parse_url($playerUrl, PHP_URL_HOST) ?: '';
        if (str_contains($host, 'akuma-player')) {
            $scheme = parse_url($playerUrl, PHP_URL_SCHEME) ?: 'https';
            return $scheme . '://' . $host . '/';
        }
        $host = parse_url($embedUrl, PHP_URL_HOST) ?: '';
        return 'https://' . $host . '/';
    }

    private function absolutize(string $src, string $base): string
    {
        if (preg_match('#^https?://#i', $src)) {
            return $src;
        }
        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        if (str_starts_with($src, '//')) {
            return $scheme . ':' . $src;
        }
        if (str_starts_with($src, '/')) {
            return $scheme . '://' . $host . $src;
        }
        $path = $parts['path'] ?? '/';
        $dir = rtrim(dirname($path), '/\\');

        return $scheme . '://' . $host . ($dir === '' || $dir === '.' ? '' : $dir) . '/' . $src;
    }

    private function httpGet(string $url, ?string $referer = null): ?string
    {
        $headers = ['Accept: text/html,application/vnd.apple.mpegurl,*/*'];
        if ($referer !== null) {
            $headers[] = 'Referer: ' . $referer;
            $origin = parse_url($referer, PHP_URL_SCHEME) . '://' . (parse_url($referer, PHP_URL_HOST) ?: '');
            $headers[] = 'Origin: ' . $origin;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_ENCODING => '',
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $code >= 400) {
            return null;
        }

        return (string) $body;
    }
}
