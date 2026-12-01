<?php

namespace App\Support;

use InvalidArgumentException;

class VideoEmbed
{
    /**
     * Analyse un lien YouTube ou Vimeo.
     *
     * @return array{provider: string, id: string, hash: ?string}
     */
    public static function parse(string $url): array
    {
        $url = trim($url);
        $parts = parse_url(preg_match('#^https?://#i', $url) ? $url : 'https://'.$url);
        $host = strtolower(preg_replace('/^(www\.|m\.)/', '', $parts['host'] ?? ''));
        $path = trim($parts['path'] ?? '', '/');
        parse_str($parts['query'] ?? '', $query);

        $yt = '[A-Za-z0-9_-]{11}';

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            if ($path === 'watch' && isset($query['v']) && preg_match("/^$yt$/", $query['v'])) {
                return ['provider' => 'youtube', 'id' => $query['v'], 'hash' => null];
            }
            if (preg_match("#^(embed|shorts|live)/($yt)$#", $path, $m)) {
                return ['provider' => 'youtube', 'id' => $m[2], 'hash' => null];
            }
        }

        if ($host === 'youtu.be' && preg_match("#^($yt)$#", $path, $m)) {
            return ['provider' => 'youtube', 'id' => $m[1], 'hash' => null];
        }

        if ($host === 'vimeo.com' && preg_match('#^(\d{5,12})(?:/([a-f0-9]{6,20}))?$#', $path, $m)) {
            return ['provider' => 'vimeo', 'id' => $m[1], 'hash' => $m[2] ?? null];
        }

        if ($host === 'player.vimeo.com' && preg_match('#^video/(\d{5,12})$#', $path, $m)) {
            $hash = isset($query['h']) && preg_match('/^[a-f0-9]{6,20}$/', $query['h']) ? $query['h'] : null;

            return ['provider' => 'vimeo', 'id' => $m[1], 'hash' => $hash];
        }

        throw new InvalidArgumentException('Lien YouTube ou Vimeo non reconnu.');
    }

    /** URL d'intégration reconstruite à partir de l'identifiant validé. */
    public static function embedUrl(string $provider, string $id, ?string $hash = null): string
    {
        if ($provider === 'vimeo') {
            return 'https://player.vimeo.com/video/'.rawurlencode($id).'?'
                .($hash ? 'h='.rawurlencode($hash).'&' : '').'dnt=1';
        }

        return 'https://www.youtube-nocookie.com/embed/'.rawurlencode($id).'?rel=0&modestbranding=1';
    }
}
