<?php

declare(strict_types=1);

final class DataMapper
{
    public static function card(array $row): array
    {
        return [
            'id' => (int) ($row['cat_id'] ?? 0),
            'title' => $row['cat_title'] ?? '',
            'image' => $row['cover_md'] ?? $row['cat_image'] ?? '',
            'banner' => $row['banner_md'] ?? $row['cat_banner'] ?? null,
            'type_code' => (int) ($row['cat_type'] ?? 0),
            'status' => $row['anime_status'] ?? null,
            'anime_type' => $row['anime_type'] ?? null,
            'episodes' => $row['episodes'] ?? null,
            'episode_count' => $row['episode_list_count'] ?? null,
            'updated_at' => $row['cat_update'] ?? $row['cat_update_iso'] ?? null,
        ];
    }

    public static function paginate(array $paginator, string $listKey = 'data'): array
    {
        $items = [];
        foreach ($paginator[$listKey] ?? [] as $row) {
            if (is_array($row)) {
                $items[] = self::card($row);
            }
        }

        return [
            'items' => $items,
            'pagination' => [
                'current_page' => (int) ($paginator['current_page'] ?? 1),
                'last_page' => (int) ($paginator['last_page'] ?? 1),
                'per_page' => (int) ($paginator['per_page'] ?? count($items)),
                'total' => (int) ($paginator['total'] ?? count($items)),
            ],
        ];
    }

    public static function animeDetail(array $anime): array
    {
        $episodes = [];
        foreach ($anime['episode_list'] ?? [] as $ep) {
            $episodes[] = [
                'list_id' => (int) ($ep['list_id'] ?? 0),
                'title' => $ep['list_title'] ?? '',
            ];
        }

        return [
            'id' => (int) ($anime['cat_id'] ?? 0),
            'title' => $anime['cat_title'] ?? '',
            'description' => $anime['cat_desc'] ?? '',
            'image' => $anime['cover_md'] ?? $anime['cat_image'] ?? '',
            'banner' => $anime['banner_md'] ?? $anime['cat_banner'] ?? null,
            'type_code' => (int) ($anime['cat_type'] ?? 0),
            'status' => $anime['anime_status'] ?? null,
            'anime_type' => $anime['anime_type'] ?? null,
            'episodes_total' => $anime['episodes'] ?? null,
            'genres' => array_column($anime['genres'] ?? [], 'genre_name'),
            'updated_at' => $anime['cat_update_iso'] ?? $anime['cat_update'] ?? null,
            'episode_list' => $episodes,
            'related' => array_map([self::class, 'card'], $anime['related_anime'] ?? []),
        ];
    }

    public static function episode(array $props): array
    {
        $current = $props['currentEpisode'] ?? [];
        $anime = $props['anime'] ?? [];

        return [
            'list_id' => (int) ($current['list_id'] ?? 0),
            'title' => $current['list_title'] ?? '',
            'player_url' => $current['player_url'] ?? null,
            'embed_url' => null,
            'stream_url' => null,
            'uploaded_at' => $current['upload_date_iso'] ?? null,
            'anime' => [
                'id' => (int) ($anime['cat_id'] ?? 0),
                'title' => $anime['cat_title'] ?? '',
                'image' => $anime['cover_md'] ?? $anime['cat_image'] ?? '',
            ],
            'siblings' => array_map(static function (array $ep): array {
                return [
                    'list_id' => (int) ($ep['list_id'] ?? 0),
                    'title' => $ep['list_title'] ?? '',
                ];
            }, $props['episodes'] ?? []),
        ];
    }
}
