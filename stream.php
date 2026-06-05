<?php

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';

$config = require __DIR__ . '/config.php';
$userAgent = $config['user_agent'];

$encoded = (string) ($_GET['u'] ?? '');
$refEncoded = (string) ($_GET['ref'] ?? '');
$url = stream_decode_url($encoded);
$referer = $refEncoded !== '' ? stream_decode_url($refEncoded) : null;

if ($url === null || !stream_allowed_url($url)) {
    http_response_code(400);
    exit('bad url');
}

$body = stream_fetch($url, $referer, $userAgent);
if ($body === null) {
    http_response_code(502);
    exit('upstream error');
}

$isPlaylist = str_contains($url, '.m3u8')
    || str_contains($url, '/view/')
    || str_starts_with(ltrim($body), '#EXTM3U');

if ($isPlaylist) {
    header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');
    header('Cache-Control: no-store');
    echo stream_rewrite_playlist($body, $url, $referer);
    exit;
}

$type = stream_guess_media_type($url);
header('Content-Type: ' . $type);
header('Cache-Control: public, max-age=300');
echo $body;

function stream_decode_url(string $encoded): ?string
{
    if ($encoded === '') {
        return null;
    }
    $pad = strlen($encoded) % 4;
    if ($pad > 0) {
        $encoded .= str_repeat('=', 4 - $pad);
    }
    $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
    if ($decoded === false || !filter_var($decoded, FILTER_VALIDATE_URL)) {
        return null;
    }
    return $decoded;
}

function stream_allowed_url(string $url): bool
{
    $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
    return $host !== '' && str_contains($host, 'akuma-player');
}

function stream_fetch(string $url, ?string $referer, string $userAgent): ?string
{
    $headers = ['Accept: */*'];
    if ($referer !== null && $referer !== '') {
        $headers[] = 'Referer: ' . $referer;
        $origin = (parse_url($referer, PHP_URL_SCHEME) ?: 'https') . '://'
            . (parse_url($referer, PHP_URL_HOST) ?: '');
        $headers[] = 'Origin: ' . $origin;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERAGENT => $userAgent,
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

function stream_rewrite_playlist(string $body, string $playlistUrl, ?string $referer): string
{
    $base = stream_playlist_base($playlistUrl);
    $out = [];
    foreach (preg_split('/\r\n|\n|\r/', $body) as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '#')) {
            $out[] = $line;
            continue;
        }
        $target = stream_absolutize_line($trim, $base);
        $out[] = stream_proxy_path($target, $referer);
    }
    return implode("\n", $out);
}

function stream_playlist_base(string $url): string
{
    $parts = parse_url($url);
    $scheme = $parts['scheme'] ?? 'https';
    $host = $parts['host'] ?? '';
    $path = $parts['path'] ?? '/';
    $dir = str_contains($path, '/') ? substr($path, 0, (int) strrpos($path, '/')) : '';

    return $scheme . '://' . $host . $dir . '/';
}

function stream_absolutize_line(string $line, string $base): string
{
    if (preg_match('#^https?://#i', $line)) {
        return $line;
    }
    if (str_starts_with($line, '//')) {
        $scheme = parse_url($base, PHP_URL_SCHEME) ?: 'https';
        return $scheme . ':' . $line;
    }
    if (str_starts_with($line, '/')) {
        $parts = parse_url($base);
        return ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '') . $line;
    }

    return $base . $line;
}

function stream_proxy_path(string $target, ?string $referer): string
{
    $base = base_url();
    $u = rtrim(strtr(base64_encode($target), '+/', '-_'), '=');
    $path = ($base !== '' ? $base : '') . '/stream.php?u=' . rawurlencode($u);
    if ($referer !== null && $referer !== '') {
        $r = rtrim(strtr(base64_encode($referer), '+/', '-_'), '=');
        $path .= '&ref=' . rawurlencode($r);
    }
    return $path;
}

function stream_guess_media_type(string $url): string
{
    if (str_contains($url, '.m3u8') || str_contains($url, '/view/')) {
        return 'application/vnd.apple.mpegurl';
    }
    if (preg_match('/\.(ts|txt|html)(\?|$)/i', $url)) {
        return 'video/mp2t';
    }
    return 'application/octet-stream';
}
