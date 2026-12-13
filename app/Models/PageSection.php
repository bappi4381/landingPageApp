<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageSection extends Model
{
    protected $guarded = [];

    protected $casts = ['content' => 'array', 'is_active' => 'boolean'];

    /** Uploaded images are stored as "uploads/..."; pasted links are used as they are. */
    public static function imageUrl(?string $path): string
    {
        $path = (string) $path;

        return $path === '' || preg_match('~^(https?:)?//|^/~i', $path) ? $path : asset($path);
    }

    /**
     * Turn a normal video link into something the page can play.
     * Returns ['type' => 'iframe'|'file', 'src' => ..., 'tall' => bool] or null when the link is not supported.
     */
    public static function video(?string $url): ?array
    {
        $url = trim((string) $url);
        if (! preg_match('~^https?://~i', $url)) {
            return null;
        }
        $host = preg_replace('~^(www\.|m\.)~', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $frame = fn (string $src, bool $tall = false) => ['type' => 'iframe', 'src' => $src, 'tall' => $tall];

        if (in_array($host, ['youtube.com', 'youtu.be', 'youtube-nocookie.com'], true)) {
            $short = str_starts_with($path, '/shorts/');
            if ($host === 'youtu.be') {
                $id = trim($path, '/');
            } elseif (preg_match('~^/(?:embed|shorts|live)/([\w-]{11})~', $path, $m)) {
                $id = $m[1];
            } else {
                $id = is_string($query['v'] ?? null) ? $query['v'] : '';
            }

            return preg_match('~^[\w-]{11}$~', $id) ? $frame("https://www.youtube.com/embed/{$id}?rel=0", $short) : null;
        }
        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('~/(\d+)(?:/(\w+))?~', $path, $m)) {
            $hash = $m[2] ?? (is_string($query['h'] ?? null) ? $query['h'] : '');

            return $frame("https://player.vimeo.com/video/{$m[1]}".($hash !== '' ? '?h='.rawurlencode($hash) : ''));
        }
        if (in_array($host, ['facebook.com', 'fb.watch'], true)) {
            if ($path === '/plugins/video.php') {
                return $frame($url);
            }

            return $frame('https://www.facebook.com/plugins/video.php?show_text=false&href='.rawurlencode($url), str_contains($path, '/reel'));
        }
        if (preg_match('~\.(mp4|webm)$~i', $path)) {
            return ['type' => 'file', 'src' => $url, 'tall' => false];
        }

        return null;
    }
}
