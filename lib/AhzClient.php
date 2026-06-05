<?php

declare(strict_types=1);

final class AhzClient
{
    private string $base;
    private string $cacheDir;
    private array $ttl;
    private string $userAgent;
    private ?string $inertiaVersion = null;

    public function __construct(array $config)
    {
        $this->base = rtrim($config['source_base'], '/');
        $this->cacheDir = $config['cache_dir'];
        $this->ttl = $config['cache_ttl'];
        $this->userAgent = $config['user_agent'];

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    public function home(int $page = 1, bool $live = true): array
    {
        $raw = $this->fetch(
            '/',
            $page > 1 ? ['page' => $page] : [],
            'home_' . $page,
            $live ? 0 : (int) ($this->ttl['home'] ?? 0)
        );

        return [
            'latest' => DataMapper::paginate($raw['props']['anime'] ?? []),
            'recommended' => array_map([DataMapper::class, 'card'], $raw['props']['recommended'] ?? []),
            'synced_at' => gmdate('c'),
        ];
    }

    public function anime(int $id, bool $live = true): array
    {
        $raw = $this->fetch(
            '/anime/' . $id,
            [],
            'anime_' . $id,
            $live ? 0 : (int) ($this->ttl['anime'] ?? 0)
        );
        $anime = $raw['props']['anime'] ?? null;
        if (!$anime || empty($anime['cat_id'])) {
            throw new RuntimeException('ไม่พบอนิเมะ', 404);
        }
        return DataMapper::animeDetail($anime);
    }

    public function episode(int $animeId, int $listId, bool $live = true): array
    {
        $raw = $this->fetch(
            '/anime/' . $animeId . '/episode/' . $listId,
            [],
            'ep_' . $animeId . '_' . $listId,
            $live ? 0 : (int) ($this->ttl['episode'] ?? 0)
        );
        $ep = DataMapper::episode($raw['props'] ?? []);
        if (!empty($ep['player_url'])) {
            $resolved = (new PlayerResolver($this->userAgent))->resolve($ep['player_url']);
            $ep['embed_url'] = $resolved['embed_url'];
            $ep['stream_url'] = $resolved['stream_url'];
        }
        return $ep;
    }

    public function search(string $q, int $page = 1, bool $live = true): array
    {
        $q = trim($q);
        if ($q === '') {
            throw new InvalidArgumentException('กรุณาใส่คำค้นหา');
        }
        $raw = $this->fetch(
            '/search/results',
            ['q' => $q, 'page' => $page],
            'search_' . md5($q . '_' . $page),
            $live ? 0 : (int) ($this->ttl['search'] ?? 0)
        );
        return DataMapper::paginate($raw['props']['animes'] ?? []);
    }

    public function category(int $type, int $page = 1, bool $live = true): array
    {
        $raw = $this->fetch(
            '/category/' . $type,
            $page > 1 ? ['page' => $page] : [],
            'cat_' . $type . '_' . $page,
            $live ? 0 : (int) ($this->ttl['category'] ?? 0)
        );
        $key = $raw['props']['anime'] ?? $raw['props']['animes'] ?? [];
        return DataMapper::paginate(is_array($key) ? $key : []);
    }

    public function fetch(string $path, array $query = [], ?string $cacheKey = null, int $ttl = 0): array
    {
        $url = $this->buildUrl($path, $query);
        $cacheKey ??= md5($url);

        if ($ttl > 0) {
            $cached = $this->readCache($cacheKey, $ttl);
            if ($cached !== null) {
                return $cached;
            }
        }

        $body = $this->httpGet($url, true);
        $decoded = json_decode($body, true);
        if (!is_array($decoded) || empty($decoded['component'])) {
            $body = $this->httpGet($url, false);
            $decoded = $this->parseInertiaFromHtml($body);
        }
        if (!is_array($decoded) || empty($decoded['component'])) {
            throw new RuntimeException('ดึงข้อมูลจากแหล่งต้นทางไม่สำเร็จ', 502);
        }

        if ($ttl > 0) {
            $this->writeCache($cacheKey, $decoded);
        }

        return $decoded;
    }

    private function buildUrl(string $path, array $query): string
    {
        $path = '/' . ltrim($path, '/');
        $url = $this->base . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }
        return $url;
    }

    private function httpGet(string $url, bool $asInertia): string
    {
        $headers = [
            'Accept: text/html,application/xhtml+xml,application/json',
            'Accept-Language: th,en;q=0.9',
        ];

        if ($asInertia) {
            $this->ensureVersion();
            $headers[] = 'X-Inertia: true';
            $headers[] = 'X-Inertia-Version: ' . $this->inertiaVersion;
            $headers[] = 'X-Requested-With: XMLHttpRequest';
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_ENCODING => '',
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $code >= 400) {
            throw new RuntimeException('แหล่งข้อมูลตอบกลับผิดพลาด: ' . ($err ?: "HTTP $code"), 502);
        }

        return (string) $body;
    }

    private function ensureVersion(): void
    {
        if ($this->inertiaVersion !== null) {
            return;
        }

        $cacheFile = $this->cacheDir . '/inertia_version.txt';
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 1800) {
            $v = trim((string) file_get_contents($cacheFile));
            if ($v !== '') {
                $this->inertiaVersion = $v;
                return;
            }
        }

        $html = $this->httpGet($this->base . '/', false);
        if (!preg_match('/&quot;version&quot;:&quot;([a-f0-9]+)&quot;/', $html, $m)) {
            throw new RuntimeException('ไม่พบ Inertia version', 502);
        }

        $this->inertiaVersion = $m[1];
        file_put_contents($cacheFile, $this->inertiaVersion);
    }

    private function parseInertiaFromHtml(string $html): ?array
    {
        if (!preg_match('/id="app"[^>]*data-page="([^"]+)"/', $html, $m)) {
            return null;
        }
        $json = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function readCache(string $key, int $ttl): ?array
    {
        $file = $this->cacheDir . '/' . $key . '.json';
        if (!is_file($file) || (time() - filemtime($file)) > $ttl) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }

    private function writeCache(string $key, array $data): void
    {
        file_put_contents(
            $this->cacheDir . '/' . $key . '.json',
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }
}
