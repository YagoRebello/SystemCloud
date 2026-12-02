<?php

namespace Tests\Unit;

use App\Models\Customer;
use App\Support\SaoPauloZone;
use PHPUnit\Framework\TestCase;

class SaoPauloZoneTest extends TestCase
{
    public function test_cep_maps_to_standard_zones(): void
    {
        $this->assertSame('Zona Norte', SaoPauloZone::zoneForCep('02912-000'));
        $this->assertSame('Zona Sul', SaoPauloZone::zoneForCep('04567-890'));
        $this->assertSame('Zona Leste', SaoPauloZone::zoneForCep('03456-000'));
        $this->assertSame('Zona Oeste', SaoPauloZone::zoneForCep('05312-000'));
        $this->assertSame('Centro', SaoPauloZone::zoneForCep('01001-000'));
    }

    public function test_region_filter_matches_inferred_zone(): void
    {
        $customer = new Customer([
            'city' => 'São Paulo',
            'zip_code' => '02912-000',
            'neighborhood' => 'Pirituba',
        ]);

        $this->assertTrue(SaoPauloZone::customerMatchesZone($customer, 'Zona Norte'));
        $this->assertFalse(SaoPauloZone::customerMatchesZone($customer, 'Zona Sul'));
    }
}