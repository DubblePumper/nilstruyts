<?php

namespace App\Support;

final readonly class Video
{
    private function __construct(
        public string $url,
        public string $provider,
        public ?string $embed = null,
    ) {}

    public static function from(?string $url): ?self
    {
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL) || str_contains($url, '\\')) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port']) ||
            ! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) ||
            ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return null;
        }

        if (in_array($host, ['youtu.be', 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $id = match (true) {
                $host === 'youtu.be' => trim($path, '/'),
                $path === '/watch' => $query['v'] ?? '',
                preg_match('~^/(?:embed|shorts|live)/([^/]+)/?$~D', $path, $match) === 1 => $match[1],
                default => '',
            };
            if (is_string($id) && preg_match('/^[\w-]{11}$/D', $id)) {
                return new self($url, 'YouTube', 'https://www.youtube-nocookie.com/embed/'.$id.'?autoplay=1');
            }

            return null;
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('~^/(?:video/)?([0-9]{1,14})/?$~D', $path, $match)) {
                return new self($url, 'Vimeo', 'https://player.vimeo.com/video/'.$match[1].'?dnt=1&autoplay=1');
            }

            return null;
        }

        return str_ends_with(strtolower($path), '.mp4') ? new self($url, 'MP4') : null;
    }
}
