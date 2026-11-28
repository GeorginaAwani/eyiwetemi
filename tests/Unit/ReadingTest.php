<?php

namespace Tests\Unit;

use App\Support\Reading;
use Tests\TestCase;

class ReadingTest extends TestCase
{
    public function test_the_site_keeps_its_days_in_the_configured_zone(): void
    {
        config(['eyiwetemi.timezone' => 'Europe/London']);

        $this->assertSame('Europe/London', Reading::timezone());
    }
}
