<?php

declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function base_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    return $dir === '' ? '' : $dir;
}

function asset(string $path): string
{
    return base_url() . '/assets/' . ltrim($path, '/');
}

function url(string $route, array $params = []): string
{
    $base = base_url();

    if ($route === 'anime' && isset($params['id'])) {
        return $base . '/anime/' . (int) $params['id'];
    }
    if ($route === 'watch' && isset($params['anime'], $params['ep'])) {
        return $base . '/watch/' . (int) $params['anime'] . '/' . (int) $params['ep'];
    }

    $path = match ($route) {
        'home' => $base . '/',
        'browse' => $base . '/browse',
        'search' => $base . '/search',
        default => $base . '/',
    };

    $query = $params;
    if ($route === 'home' && (empty($params['page']) || (int) $params['page'] <= 1)) {
        unset($query['page']);
    }

    if ($query !== []) {
        $path .= '?' . http_build_query($query);
    }
    return $path;
}

function stream_proxy_url(string $streamUrl, ?string $referer = null): string
{
    $u = rtrim(strtr(base64_encode($streamUrl), '+/', '-_'), '=');
    $path = base_url() . '/stream.php?u=' . rawurlencode($u);
    if ($referer !== null && $referer !== '') {
        $r = rtrim(strtr(base64_encode($referer), '+/', '-_'), '=');
        $path .= '&ref=' . rawurlencode($r);
    }
    return $path;
}

function type_label(int|string $code): string
{
    return match ((int) $code) {
        1 => 'ซับไทย',
        2 => 'พากย์ไทย',
        3 => 'Movie',
        default => 'อนิเมะ',
    };
}

function type_slug(int|string $code): string
{
    return match ((int) $code) {
        1 => 'sub',
        2 => 'dub',
        3 => 'movie',
        default => 'all',
    };
}

function title_short(?string $title, int $max = 56): string
{
    $title = trim((string) $title);
    if ($title === '') {
        return '';
    }
    return mb_strlen($title) > $max ? mb_substr($title, 0, $max) . '…' : $title;
}

function item_href(array $item): string
{
    $id = (int) ($item['id'] ?? 0);
    if (!empty($item['_watch'])) {
        return url('watch', ['anime' => $id, 'ep' => (int) $item['_watch']]);
    }
    return url('anime', ['id' => $id]);
}

function render_card(array $item): string
{
    $title = e($item['title'] ?? '');
    $img = e($item['image'] ?? '');
    $href = e(item_href($item));
    $itemClass = e(waku_item_class($item['type_code'] ?? 0));
    $typeBadge = e(waku_type_badge_class($item['type_code'] ?? 0));
    $typeLabel = e(type_label($item['type_code'] ?? 0));
    $status = waku_episode_badge($item);
    $statusHtml = $status !== '' ? '<span class="features-status">' . e($status) . '</span>' : '';

    return <<<HTML
<article class="item {$itemClass}">
  <div class="poster">
    <img width="185" height="278" class="img-thumbnail" src="{$img}" alt="{$title}" loading="lazy" decoding="async" onerror="this.dataset.error='1'">
    <span class="{$typeBadge}">{$typeLabel}</span>
    {$statusHtml}
    <a href="{$href}">
      <div class="see"></div>
      <h3><div class="movie-title">{$title}</div></h3>
    </a>
  </div>
</article>
HTML;
}

function render_grid(array $items): string
{
    if ($items === []) {
        return '<p class="app-empty">ไม่พบรายการ</p>';
    }
    $html = '';
    foreach ($items as $item) {
        $html .= render_card($item);
    }
    return $html;
}

function render_section(string $title, array $items, ?string $moreLink = null, bool $liveGrid = false): string
{
    if ($items === []) {
        return '';
    }
    $cards = render_grid($items);
    $more = $moreLink
        ? '<span><a class="see-all" href="' . e($moreLink) . '">ดูทั้งหมด</a></span>'
        : '';
    $gridAttr = $liveGrid ? ' data-live-grid' : '';
    $heading = e($title);

    return <<<HTML
<div class="module">
  <header><h2>{$heading}</h2>{$more}</header>
  <div class="content full_width_layout">
    <div class="items"{$gridAttr}>{$cards}</div>
  </div>
</div>
HTML;
}

function render_featured(?array $item): string
{
    return '';
}

function render_episode_list(array $episodes, int $animeId, ?int $currentListId = null): string
{
    if ($episodes === []) {
        return '<p class="app-empty">ยังไม่มีตอน</p>';
    }
    $html = '<ul class="episodios">';
    foreach ($episodes as $i => $ep) {
        $listId = (int) ($ep['list_id'] ?? 0);
        $active = $currentListId !== null && $listId === $currentListId ? ' current' : '';
        $href = e(url('watch', ['anime' => $animeId, 'ep' => $listId]));
        $num = $i + 1;
        $name = e($ep['title'] ?? ('ตอนที่ ' . $num));
        $html .= '<li class="mark-' . $num . $active . '"><div class="episodiotitle"><a href="' . $href . '">' . $name . '</a></div></li>';
    }
    return $html . '</ul>';
}

function render_anime_detail(array $anime): string
{
    $title = e($anime['title'] ?? '');
    $img = e($anime['image'] ?? '');
    $type = e(type_label($anime['type_code'] ?? 0));
    $epCount = count($anime['episode_list'] ?? []);
    $genres = !empty($anime['genres']) ? e(implode(', ', $anime['genres'])) : '';
    $desc = ($d = strip_desc($anime['description'] ?? '')) !== '' ? '<p class="wp-content">' . e($d) . '</p>' : '';
    $firstEp = $anime['episode_list'][0] ?? null;
    $playBtn = $firstEp
        ? '<a class="main" href="' . e(url('watch', ['anime' => (int) $anime['id'], 'ep' => (int) $firstEp['list_id']])) . '">เล่นตอนแรก</a>'
        : '';
    $meta = $type . ' · ' . $epCount . ' ตอน';
    $episodes = render_episode_list($anime['episode_list'] ?? [], (int) $anime['id']);
    $genresHtml = $genres !== '' ? '<p class="app-meta">' . $genres . '</p>' : '';

    return <<<HTML
<div id="single" class="dtsingle">
  <div class="content right full">
    <div class="sheader">
      <div class="poster"><img width="185" height="278" src="{$img}" alt="{$title}"></div>
      <div class="data">
        <h1>{$title}</h1>
        <div class="extra"><span class="tag">{$meta}</span></div>
        {$genresHtml}
        {$desc}
        <p>{$playBtn}</p>
      </div>
    </div>
    <div class="sbox">
      <div id="seasons">
        <div class="se-c">
          <div class="se-q"><span class="title">ตอนทั้งหมด</span></div>
          <div class="se-a" style="display:block">
            <div class="episodies">
              <div class="episodios">{$episodes}</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
HTML;
}

function render_episode_picker(array $episodes, int $animeId, int $currentListId): string
{
    if ($episodes === []) {
        return '';
    }
    $html = '<div class="pag_episodes">';
    foreach ($episodes as $i => $ep) {
        $listId = (int) ($ep['list_id'] ?? 0);
        $active = $listId === $currentListId ? ' current' : '';
        $href = e(url('watch', ['anime' => $animeId, 'ep' => $listId]));
        $label = $i + 1;
        $html .= '<div class="item' . $active . '"><a href="' . $href . '">' . $label . '</a></div>';
    }
    return $html . '</div>';
}

function render_watch_nav(array $episodes, int $animeId, int $currentListId): string
{
    $idx = -1;
    foreach ($episodes as $i => $ep) {
        if ((int) ($ep['list_id'] ?? 0) === $currentListId) {
            $idx = $i;
            break;
        }
    }
    if ($idx < 0) {
        return '';
    }

    $parts = [];
    if ($idx > 0) {
        $prev = $episodes[$idx - 1];
        $parts[] = '<a href="' . e(url('watch', ['anime' => $animeId, 'ep' => (int) $prev['list_id']])) . '">‹ ตอนก่อน</a>';
    }
    if ($idx < count($episodes) - 1) {
        $next = $episodes[$idx + 1];
        $parts[] = '<a href="' . e(url('watch', ['anime' => $animeId, 'ep' => (int) $next['list_id']])) . '">ตอนถัด ›</a>';
    }
    if ($parts === []) {
        return '';
    }

    return '<p class="app-watch-nav">' . implode(' · ', $parts) . '</p>';
}

function render_watch_page(array $ep, int $animeId): string
{
    $title = e($ep['title'] ?? '');
    $animeTitle = e($ep['anime']['title'] ?? '');
    $animeHref = e(url('anime', ['id' => $animeId]));
    $currentId = (int) ($ep['list_id'] ?? 0);
    $player = '';
    if (!empty($ep['stream_url'])) {
        $player = '<video id="appPlayer" controls playsinline preload="metadata"></video>';
    } elseif (!empty($ep['player_url'])) {
        $player = '<iframe src="' . e($ep['player_url']) . '" allowfullscreen allow="autoplay; encrypted-media"></iframe>';
    } else {
        $player = '<p class="app-empty">ไม่มีลิงก์</p>';
    }

    $nav = render_watch_nav($ep['siblings'] ?? [], $animeId, $currentId);
    $picker = render_episode_picker($ep['siblings'] ?? [], $animeId, $currentId);
    $epBlock = $picker !== ''
        ? '<div class="sbox"><h3>เลือกตอน</h3>' . $picker . '</div>'
        : '';

    return <<<HTML
<div id="single" class="dtsingle">
  <div class="content right full">
    <div class="sheader">
      <div class="data">
        <p class="app-meta"><a href="{$animeHref}">← {$animeTitle}</a></p>
        <h1>{$title}</h1>
      </div>
    </div>
    <div class="dooplay_player">
      <div class="play">
        <div class="pframe">{$player}</div>
      </div>
    </div>
    {$nav}
    {$epBlock}
  </div>
</div>
HTML;
}

function render_result_count(array $pg): string
{
    $total = (int) ($pg['total'] ?? 0);
    if ($total <= 0) {
        return '';
    }
    return '<p class="app-hint">ทั้งหมด ' . $total . ' เรื่อง</p>';
}

function render_pagination(array $pg, string $route, array $extra = []): string
{
    $cur = (int) ($pg['current_page'] ?? 1);
    $last = (int) ($pg['last_page'] ?? 1);
    if ($last <= 1) {
        return '';
    }
    $html = '<div class="pagination">';
    for ($p = 1; $p <= $last; $p++) {
        if ($p === $cur) {
            $html .= '<span class="current">' . $p . '</span>';
            continue;
        }
        if ($p <= 2 || $p > $last - 2 || abs($p - $cur) <= 1) {
            $html .= '<a href="' . e(url($route, array_merge($extra, ['page' => $p]))) . '">' . $p . '</a>';
        } elseif ($p === 3 && $cur > 4) {
            $html .= '<span class="extend">…</span>';
        }
    }
    if ($cur < $last) {
        $html .= '<a href="' . e(url($route, array_merge($extra, ['page' => $cur + 1]))) . '">›</a>';
    }
    return $html . '</div>';
}

function strip_desc(?string $html): string
{
    if (!$html) {
        return '';
    }
    $text = strip_tags($html);
    return mb_strlen($text) > 420 ? mb_substr($text, 0, 420) . '…' : $text;
}

/** @deprecated */
function render_tile(array $item): string
{
    return render_card($item);
}

/** @deprecated */
function render_row(string $title, array $items, ?string $moreLink = null): string
{
    return render_section($title, $items, $moreLink);
}

/** @deprecated */
function render_tile_grid(array $items): string
{
    return render_grid($items);
}

/** @deprecated */
function render_hero(?array $item): string
{
    return render_featured($item);
}

/** @deprecated */
function render_cards(array $items, string $gridClass = ''): string
{
    return render_grid($items);
}
