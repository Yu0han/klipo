<?php

namespace Tests\Unit;

use App\Services\Platform;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    public static function links(): array
    {
        return [
            ['https://www.tiktok.com/@user/video/1', 'tiktok'],
            ['https://vt.tiktok.com/ZS123/', 'tiktok'],
            ['https://www.instagram.com/reel/abc/', 'instagram'],
            ['https://youtube.com/shorts/abc', 'youtube'],
            ['https://m.youtube.com/watch?v=abc', 'youtube'],
            ['https://youtu.be/abc', 'youtube'],
            ['https://notyoutube.com/watch', null],
            ['https://example.com', null],
        ];
    }

    #[DataProvider('links')]
    public function test_it_detects_the_platform(string $url, ?string $expected): void
    {
        $this->assertSame($expected, Platform::detect($url));
    }
}
