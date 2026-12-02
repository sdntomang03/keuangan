<?php

namespace Tests\Unit;

use App\Services\BkuDescriptionService;
use PHPUnit\Framework\TestCase;

class BkuDescriptionServiceTest extends TestCase
{
    public function test_it_formats_bku_description_types_consistently(): void
    {
        $descriptions = new BkuDescriptionService;

        $this->assertSame(
            'Dibayar Fotokopi TW 4 tahun 2026 dari SDN Uji kepada Toko Uji',
            $descriptions->dibayar('Fotokopi', 4, '2026', 'SDN Uji', 'Toko Uji')
        );
        $this->assertSame(
            'Diterima PPh 22 Fotokopi TW 4 tahun 2026 dari SDN Uji kepada Toko Uji',
            $descriptions->diterima('PPh 22', 'Fotokopi', 4, '2026', 'SDN Uji', 'Toko Uji')
        );
        $this->assertSame(
            'Disetor PPh 22 atas SPJ Belanja Fotokopi TW 4 tahun 2026',
            $descriptions->disetor('PPh 22', 'Fotokopi', 4, '2026')
        );
    }

    public function test_it_uses_a_consistent_fallback_for_missing_rekanan(): void
    {
        $description = (new BkuDescriptionService)->dibayar('Fotokopi', 4, 2026, 'SDN Uji', null);

        $this->assertSame(
            'Dibayar Fotokopi TW 4 tahun 2026 dari SDN Uji kepada Pihak Ketiga',
            $description
        );
    }
}
