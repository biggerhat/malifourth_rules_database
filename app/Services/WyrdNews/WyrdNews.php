<?php

namespace App\Services\WyrdNews;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WyrdNews
{
    /**
     * @return array<int, array<string, string>>
     */
    public static function fetchLatest(): array
    {
        // A third-party scrape must never sit on the request path: cache it,
        // and cache failures briefly so an outage doesn't re-hit the remote on every visit.
        return Cache::remember('wyrd-news', now()->addMinutes(30), function () {
            try {
                return self::scrape();
            } catch (\Throwable $e) {
                report($e);

                return [];
            }
        });
    }

    /**
     * @return array<int, array<string, string>>
     */
    private static function scrape(): array
    {
        $baseUrl = 'https://www.wyrd-games.net';
        $response = Http::timeout(3)->connectTimeout(2)->get($baseUrl.'/news');
        if (! $response->successful()) {
            return [];
        }
        $code = $response->body();
        preg_match_all('(<a href=(.*?) class="u-url" rel="bookmark">(.*?)</a>)', $code, $matches);
        $endpoints = $matches[1];
        $titles = $matches[2];

        $latestNews = [];
        foreach ($endpoints as $key => $endpoint) {
            $latestNews[] = [
                'title' => htmlspecialchars_decode($titles[$key]),
                'url' => $baseUrl.trim($endpoint, '"'),
            ];
        }

        return array_slice($latestNews, 0, 8);
    }
}
