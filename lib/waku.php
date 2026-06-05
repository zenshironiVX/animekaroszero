<?php

declare(strict_types=1);

function waku_css(string $file): string
{
    return asset('css/waku/' . ltrim($file, '/'));
}

function waku_item_class(int|string $typeCode): string
{
    return (int) $typeCode === 3 ? 'movies' : 'tvshows';
}

function waku_type_badge_class(int|string $typeCode): string
{
    return match ((int) $typeCode) {
        1 => 'features-typeSub',
        2 => 'features-typeTH',
        3 => 'features-type',
        default => 'features-type',
    };
}

function waku_episode_badge(array $item): string
{
    $n = (int) ($item['episode_count'] ?? 0);
    if ($n > 0) {
        return 'ตอนที่ ' . $n;
    }
    $eps = $item['episodes'] ?? null;
    if ($eps !== null && $eps !== '') {
        return 'ตอนที่ ' . (string) $eps;
    }
    return '';
}

/** @param list<array{href: string, label: string, active: bool}> $links */
function render_waku_nav(array $links, string $ulClass = 'main-header'): string
{
    $html = '';
    foreach ($links as $link) {
        $cls = 'menu-item' . ($link['active'] ? ' current-menu-item' : '');
        $html .= '<li class="' . $cls . '"><a href="' . e($link['href']) . '">' . e($link['label']) . '</a></li>';
    }
    return '<ul id="main_header" class="' . e($ulClass) . '">' . $html . '</ul>';
}

function render_waku_header(array $navLinks, string $site, ?string $searchQ = null): string
{
    $nav = render_waku_nav($navLinks);
    $navResp = render_waku_nav($navLinks, 'resp');
    $home = e(url('home'));
    $siteE = e($site);
    $searchAction = e(url('search'));
    $q = e($searchQ ?? '');

    return <<<HTML
<header id="header" class="main">
  <div class="hbox">
    <div class="logo"><a class="text" href="{$home}">{$siteE}</a></div>
    <div class="head-main-nav"><div class="menu-header-container">{$nav}</div></div>
    <div class="headitems">
      <div id="advc-menu" class="search">
        <form method="get" id="searchform" action="{$searchAction}" role="search">
          <input type="text" placeholder="ค้นหาอนิเมะ..." name="q" id="s" value="{$q}" autocomplete="off">
          <button class="search-button" type="submit" aria-label="ค้นหา"><span class="icon-search2"></span></button>
        </form>
      </div>
    </div>
    <div class="live-search ltr"></div>
  </div>
</header>
<div class="fixheadresp">
  <header class="responsive">
    <div class="nav"><a class="aresp nav-resp" href="#" id="appMenuBtn" aria-label="เมนู"></a></div>
    <div class="search"><a class="aresp search-resp" href="#" id="appSearchBtn" aria-label="ค้นหา"></a></div>
    <div class="logo"><a class="text" href="{$home}">{$siteE}</a></div>
  </header>
  <div class="search_responsive" id="appSearchPanel" hidden>
    <form method="get" id="form-search-resp" class="form-resp-ab" action="{$searchAction}" role="search">
      <input type="text" placeholder="ค้นหาอนิเมะ..." name="q" id="ms" value="{$q}" autocomplete="off">
      <button type="submit" class="search-button" aria-label="ค้นหา"><span class="icon-search3"></span></button>
    </form>
    <div class="live-search"></div>
  </div>
  <div id="arch-menu" class="menuresp" hidden>
    <div class="menu"><div class="menu-header-container">{$navResp}</div></div>
  </div>
</div>
HTML;
}

function render_waku_footer(string $tagline): string
{
    return <<<HTML
<footer class="main">
  <div class="fbox">
    <div class="fcmpbox">
      <div class="copy">{$tagline}</div>
      <span class="top-page"><a id="top-page" href="#"><i class="icon-angle-up"></i></a></span>
    </div>
  </div>
</footer>
HTML;
}

function render_waku_alert(string $message): string
{
    return '<div class="module"><div class="content"><p class="app-alert">' . e($message) . '</p></div></div>';
}
