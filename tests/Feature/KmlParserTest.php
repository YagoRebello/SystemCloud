<?php

namespace Tests\Feature;

use App\Services\KmlParser;
use Tests\TestCase;

class KmlParserTest extends TestCase
{
    public function test_parses_google_my_maps_address_only_placemark(): void
    {
        $path = storage_path('framework/testing/google-mymaps-sample.kml');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        file_put_contents($path, <<<'KML'
<?xml version="1.0" encoding="UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
  <Document>
    <Folder><name>Pasta teste</name>
      <Placemark>
        <name>000291</name>
        <address>RUA ANTONIO UTRILLA, 315 07230-650 GUARULHOS</address>
      </Placemark>
    </Folder>
  </Document>
</kml>
KML);

        $points = (new KmlParser)->parse($path);

        $this->assertCount(1, $points);
        $this->assertSame('000291', $points[0]['name']);
        $this->assertTrue($points[0]['needs_geocode']);
        $this->assertStringContainsString('GUARULHOS', (string) $points[0]['address']);

        @unlink($path);
    }
}