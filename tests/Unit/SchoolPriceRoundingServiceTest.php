<?php

namespace Tests\Unit;

use App\Services\SchoolPriceRoundingService;
use PHPUnit\Framework\TestCase;

class SchoolPriceRoundingServiceTest extends TestCase
{
    public function test_default_rounding_preserves_the_existing_price_thresholds(): void
    {
        $service = new SchoolPriceRoundingService;
        $configuration = $service->defaultConfiguration();

        $this->assertSame(900.0, $service->roundAmount(999, $configuration));
        $this->assertSame(1000.0, $service->roundAmount(1999, $configuration));
        $this->assertSame(99000.0, $service->roundAmount(99999, $configuration));
        $this->assertSame(100000.0, $service->roundAmount(109999, $configuration));
    }

    public function test_matching_ranges_and_fallback_use_their_own_rounding_methods(): void
    {
        $service = new SchoolPriceRoundingService;
        $configuration = [
            'rules' => [
                ['min_price' => 1000, 'max_price' => 1999, 'increment' => 500, 'method' => 'nearest'],
            ],
            'fallback' => ['increment' => 1000, 'method' => 'ceil'],
        ];

        $this->assertSame(1500.0, $service->roundAmount(1250, $configuration));
        $this->assertSame(3000.0, $service->roundAmount(2500, $configuration));
    }

    public function test_negative_values_are_not_modified(): void
    {
        $service = new SchoolPriceRoundingService;

        $this->assertSame(-100.0, $service->roundAmount(-100, $service->defaultConfiguration()));
    }
}
