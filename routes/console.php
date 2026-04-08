<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use App\Models\SchoolMedia;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kiber:sync-photos', function () {
    $mdPath = base_path('C:\Users\maksm\.cursor\projects\c-Users-maksm-OneDrive-Desktop-prakt-kib-guz-narabotka\uploads\kiber-one.com-0.md');
    $urls = [];

    if (File::exists($mdPath)) {
        $raw = File::get($mdPath);
        preg_match_all('/(?:https?:)?\/\/kiber-one\.com\/uploadedFiles\/[^\s\)\"]+/i', $raw, $matches);
        $urls = array_merge($urls, $matches[0] ?? []);
    }

    $html = Http::timeout(30)->get('https://kiber-one.com/')->body();
    preg_match_all('/<img[^>]+src=[\"\']([^\"\']+)[\"\']/i', $html, $imgMatches);
    $urls = array_merge($urls, $imgMatches[1] ?? []);

    $urls = array_values(array_unique(array_map(function ($url) {
        if (Str::startsWith($url, '//')) {
            return 'https:'.$url;
        }
        if (Str::startsWith($url, '/')) {
            return 'https://kiber-one.com'.$url;
        }
        return $url;
    }, $urls)));

    $photoUrls = array_values(array_filter($urls, function ($url) {
        $clean = strtolower((string) preg_replace('/\?.*$/', '', $url));
        return Str::contains($clean, ['.jpg', '.jpeg', '.png', '.webp']);
    }));

    $targetDir = public_path('assets/kiberone');
    if (! File::isDirectory($targetDir)) {
        File::makeDirectory($targetDir, 0755, true);
    }

    $saved = 0;
    foreach ($photoUrls as $url) {
        $response = Http::timeout(30)->get($url);
        if (! $response->ok()) {
            continue;
        }
        $cleanUrl = preg_replace('/\?.*$/', '', $url);
        $ext = pathinfo(parse_url((string) $cleanUrl, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'jpg';
        $filename = sha1($url).'.'.$ext;
        $fullPath = $targetDir.DIRECTORY_SEPARATOR.$filename;
        File::put($fullPath, $response->body());

        SchoolMedia::query()->updateOrCreate(
            ['source_url' => $url],
            [
                'title' => basename((string) $cleanUrl),
                'provider' => 'kiber-one',
                'kind' => 'photo',
                'local_path' => 'assets/kiberone/'.$filename,
                'meta' => ['imported_via' => 'kiber:sync-photos'],
            ]
        );
        $saved++;
    }

    $this->info("Синхронизировано фото: {$saved}");
})->purpose('Скачать фотографии KIBERone и сохранить в БД');
