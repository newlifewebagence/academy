<?php

namespace Tests\Unit;

use App\Support\VideoEmbed;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoEmbedTest extends TestCase
{
    public static function validUrls(): array
    {
        return [
            'youtube watch' => ['https://www.youtube.com/watch?v=abcDEF12345&t=10s', 'youtube', 'abcDEF12345', null],
            'youtube court' => ['https://youtu.be/abcDEF12345', 'youtube', 'abcDEF12345', null],
            'youtube embed' => ['https://www.youtube.com/embed/abcDEF12345', 'youtube', 'abcDEF12345', null],
            'youtube shorts' => ['https://youtube.com/shorts/abc-EF_2345', 'youtube', 'abc-EF_2345', null],
            'youtube sans https' => ['youtube.com/watch?v=abcDEF12345', 'youtube', 'abcDEF12345', null],
            'vimeo public' => ['https://vimeo.com/76979871', 'vimeo', '76979871', null],
            'vimeo privé' => ['https://vimeo.com/76979871/a1b2c3d4e5', 'vimeo', '76979871', 'a1b2c3d4e5'],
            'vimeo player' => ['https://player.vimeo.com/video/76979871?h=a1b2c3d4e5', 'vimeo', '76979871', 'a1b2c3d4e5'],
        ];
    }

    #[DataProvider('validUrls')]
    public function test_it_parses_supported_urls(string $url, string $provider, string $id, ?string $hash): void
    {
        $this->assertSame(['provider' => $provider, 'id' => $id, 'hash' => $hash], VideoEmbed::parse($url));
    }

    public static function invalidUrls(): array
    {
        return [
            ['https://example.com/video.mp4'],
            ['https://www.youtube.com/watch?v=court'],
            ['https://vimeo.com/channels/staffpicks'],
            ['javascript:alert(1)'],
            [''],
        ];
    }

    #[DataProvider('invalidUrls')]
    public function test_it_rejects_other_urls(string $url): void
    {
        $this->expectException(InvalidArgumentException::class);
        VideoEmbed::parse($url);
    }

    public function test_embed_urls_are_rebuilt_from_ids(): void
    {
        $this->assertSame(
            'https://www.youtube-nocookie.com/embed/abcDEF12345?rel=0&modestbranding=1',
            VideoEmbed::embedUrl('youtube', 'abcDEF12345'),
        );
        $this->assertSame(
            'https://player.vimeo.com/video/76979871?h=a1b2c3d4e5&dnt=1',
            VideoEmbed::embedUrl('vimeo', '76979871', 'a1b2c3d4e5'),
        );
    }
}
