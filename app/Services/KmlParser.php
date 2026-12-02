<?php

namespace App\Services;

use SimpleXMLElement;
use RuntimeException;

class KmlParser
{
    /**
     * @return list<array<string, mixed>>
     */
    public function parse(string $path): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($extension === 'kmz') {
            throw new RuntimeException('Arquivos KMZ ainda não são suportados. Exporte o mapa em KML.');
        }

        $contents = file_get_contents($path);
        if ($contents === false || trim($contents) === '') {
            throw new RuntimeException('Não foi possível ler o arquivo KML.');
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($contents);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $xml instanceof SimpleXMLElement) {
            throw new RuntimeException('O arquivo KML está inválido ou corrompido.');
        }

        $xml->registerXPathNamespace('kml', 'http://www.opengis.net/kml/2.2');

        $points = [];
        $this->walk($xml, [], $points);

        return $points;
    }

    /**
     * @param  list<string>  $folders
     * @param  list<array<string, mixed>>  $points
     */
    private function walk(SimpleXMLElement $node, array $folders, array &$points): void
    {
        foreach ($node->children() as $child) {
            $name = $child->getName();

            if ($name === 'Folder' || $name === 'Document') {
                $folderName = trim((string) ($child->name ?? ''));
                $next = $folders;
                if ($folderName !== '' && $name === 'Folder') {
                    $next[] = $folderName;
                }
                $this->walk($child, $next, $points);
                continue;
            }

            if ($name === 'Placemark') {
                $point = $this->placemark($child, $folders);
                if ($point !== null) {
                    $points[] = $point;
                }
                continue;
            }

            $this->walk($child, $folders, $points);
        }
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, mixed>|null
     */
    private function placemark(SimpleXMLElement $placemark, array $folders): ?array
    {
        $name = trim((string) ($placemark->name ?? '')) ?: 'Ponto sem nome';
        $description = trim(strip_tags(html_entity_decode((string) ($placemark->description ?? ''))));
        $folderPath = $folders === [] ? null : implode(' / ', $folders);
        $address = $this->extractAddress($placemark);
        $coordinates = $this->extractCoordinates($placemark);

        if ($coordinates === null && $address === null) {
            return null;
        }

        if ($coordinates !== null) {
            [$longitude, $latitude] = $coordinates;

            return [
                'name' => $name,
                'description' => $description !== '' ? $description : null,
                'folder_path' => $folderPath,
                'address' => $address,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'needs_geocode' => false,
                'fingerprint' => $this->fingerprint($name, $latitude, $longitude, $folderPath),
            ];
        }

        return [
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'folder_path' => $folderPath,
            'address' => $address,
            'latitude' => null,
            'longitude' => null,
            'needs_geocode' => true,
            'fingerprint' => $this->fingerprintFromAddress($name, (string) $address, $folderPath),
        ];
    }

    /**
     * @return array{0: float, 1: float}|null
     */
    private function extractCoordinates(SimpleXMLElement $placemark): ?array
    {
        $text = null;

        if (isset($placemark->Point->coordinates)) {
            $text = (string) $placemark->Point->coordinates;
        } elseif (isset($placemark->MultiGeometry->Point->coordinates)) {
            $text = (string) $placemark->MultiGeometry->Point->coordinates;
        }

        if ($text === null || trim($text) === '') {
            return null;
        }

        $first = trim(explode(' ', trim(preg_replace('/\s+/', ' ', $text) ?? $text))[0]);
        $parts = explode(',', $first);

        if (count($parts) < 2) {
            return null;
        }

        $longitude = (float) $parts[0];
        $latitude = (float) $parts[1];

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return null;
        }

        if ($latitude == 0.0 && $longitude == 0.0) {
            return null;
        }

        return [$longitude, $latitude];
    }

    private function extractAddress(SimpleXMLElement $placemark): ?string
    {
        $address = trim((string) ($placemark->address ?? ''));
        if ($address !== '') {
            return $address;
        }

        $parts = [];
        foreach ($placemark->ExtendedData->Data ?? [] as $data) {
            $key = strtolower(trim((string) ($data['name'] ?? '')));
            $value = trim((string) ($data->value ?? ''));
            if ($value === '') {
                continue;
            }

            if (in_array($key, ['endereco', 'endereço', 'cep', 'municipio', 'município'], true)) {
                $parts[$key] = $value;
            }
        }

        if ($parts === []) {
            return null;
        }

        $line = $parts['endereco'] ?? $parts['endereço'] ?? '';
        $cep = $parts['cep'] ?? '';
        $city = $parts['municipio'] ?? $parts['município'] ?? '';
        $composed = trim(implode(' ', array_filter([$line, $cep, $city])));

        return $composed !== '' ? $composed : null;
    }

    public function fingerprint(string $name, float $latitude, float $longitude, ?string $folderPath): string
    {
        $payload = mb_strtolower(trim($name)).'|'.
            number_format($latitude, 6, '.', '').'|'.
            number_format($longitude, 6, '.', '').'|'.
            mb_strtolower((string) $folderPath);

        return hash('sha256', $payload);
    }

    public function fingerprintFromAddress(string $name, string $address, ?string $folderPath): string
    {
        $payload = mb_strtolower(trim($name)).'|'.
            mb_strtolower(trim($address)).'|'.
            mb_strtolower((string) $folderPath);

        return hash('sha256', $payload);
    }
}