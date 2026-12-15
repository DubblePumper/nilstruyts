<?php

namespace Tests\Unit;

use App\Support\Video;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoTest extends TestCase
{
    /** @return array<string,array{string,string}> */
    public static function players(): array
    {
        return [
            'YouTube' => ['https://www.youtube.com/watch?v=Ab1_qT-VR99&list=ignore', 'https://www.youtube-nocookie.com/embed/Ab1_qT-VR99?autoplay=1'],
            'short' => ['https://youtu.be/Ab1_qT-VR99?t=90', 'https://www.youtube-nocookie.com/embed/Ab1_qT-VR99?autoplay=1'],
            'live' => ['https://youtube.com/live/Ab1_qT-VR99', 'https://www.youtube-nocookie.com/embed/Ab1_qT-VR99?autoplay=1'],
            'Vimeo' => ['https://vimeo.com/2026140/', 'https://player.vimeo.com/video/2026140?dnt=1&autoplay=1'],
            'Vimeo player' => ['https://player.vimeo.com/video/102', 'https://player.vimeo.com/video/102?dnt=1&autoplay=1'],
        ];
    }

    #[DataProvider('players')]
    public function test_embeds_are_rebuilt_from_known_hosts_and_video_ids(string $url, string $embed): void
    {
        $this->assertSame($embed, Video::from($url)?->embed);
    }

    public function test_direct_file_and_invalid_inputs(): void
    {
        $file = 'https://media.example.test/show.MP4?v=3';
        $video = Video::from($file);
        $this->assertSame('MP4', $video->provider);
        $this->assertSame($file, $video->url);
        $this->assertNull($video->embed);

        foreach ([null, 'javascript:sample', 'http://example.test/film.mp4', 'https://youtube.com/watch?v[]=123',
            'https://user@vimeo.com/123', 'https://vimeo.com/abc123', 'https://vimeo.com.example.test/123',
            'https://youtube.com/watch?v=short', 'https://example.test/clip.mp4/other', 'https://127.0.0.1/film.mp4'] as $url) {
            $this->assertNull(Video::from($url));
        }
    }
}
