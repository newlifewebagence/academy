<?php

namespace Tests\Unit;

use App\Support\Duration;
use PHPUnit\Framework\TestCase;

class DurationTest extends TestCase
{
    public function test_formats_minutes_and_hours(): void
    {
        $this->assertNull(Duration::format(null));
        $this->assertNull(Duration::format(0));
        $this->assertSame('1 min', Duration::format(20));
        $this->assertSame('59 min', Duration::format(59 * 60 + 59));
        $this->assertSame('1 h', Duration::format(3600));
        $this->assertSame('1 h 25 min', Duration::format(85 * 60));
        $this->assertSame('2 h 05 min', Duration::format(125 * 60));
    }
}
