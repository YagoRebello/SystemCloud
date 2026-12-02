<?php

namespace App\Services;

class ColumnMapper
{
    /**
     * Aliases genéricos (PT/EN). Não representam colunas de uma planilha específica.
     *
     * @return array<string, list<string>>
     */
    public static function aliases(): array
    {
        return [
            'code' => ['codigo', 'código', 'cod', 'code', 'cod cliente', 'codigo cliente', 'código cliente'],
            'legal_name' => ['razao social', 'razão social', 'razao', 'razão', 'legal name', 'nome', 'cliente', 'nome cliente'],
            'trade_name' => ['nome fantasia', 'fantasia', 'trade name', 'n fantasia', 'n. fantasia', 'nm fantasia', 'nfantasia'],
            'cnpj' => ['cnpj', 'cnpj/cpf', 'documento'],
            'contact_name' => ['contato', 'nome contato', 'responsavel', 'responsável', 'contact'],
            'phone' => ['telefone', 'fone', 'tel', 'phone'],
            'whatsapp' => ['whatsapp', 'whats', 'celular', 'mobile'],
            'email' => ['email', 'e-mail'],
            'zip_code' => ['cep', 'zip', 'zipcode'],
            'state' => ['uf', 'estado', 'state'],
            'city' => ['cidade', 'municipio', 'município', 'city'],
            'neighborhood' => ['bairro', 'neighborhood', 'district'],
            'address' => ['endereco', 'endereço', 'logradouro', 'rua', 'address'],
            'number' => ['numero', 'número', 'nro', 'num', 'number'],
            'complement' => ['complemento', 'compl', 'complement'],
            'region' => ['regiao', 'região', 'region', 'setor', 'territorio', 'território'],
            'seller_code' => ['cod vendedor', 'codigo vendedor', 'código vendedor', 'vendedor codigo'],
            'seller_name' => ['nome vendedor', 'vendedor nome'],
            'notes' => ['observacoes', 'observações', 'obs', 'notes'],
            'status' => ['status', 'situacao', 'situação'],
            'latitude' => ['latitude', 'lat'],
            'longitude' => ['longitude', 'lng', 'lon', 'long'],
        ];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int|null>
     */
    public static function guess(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $index => $header) {
            $normalized[$index] = self::normalize((string) $header);
        }

        $mapping = [];
        foreach (array_keys(self::aliases()) as $field) {
            $mapping[$field] = null;
        }

        foreach ($headers as $index => $header) {
            $trimmed = trim((string) $header);
            if (strcasecmp($trimmed, 'NOME') === 0) {
                $mapping['seller_code'] = $index;
            }
            if (strcasecmp($trimmed, 'STATUS') === 0) {
                $mapping['status'] = $index;
            }
        }

        foreach ($headers as $index => $header) {
            if (strcasecmp(trim((string) $header), 'Nome') === 0) {
                $mapping['legal_name'] = $index;
                break;
            }
        }

        foreach (self::aliases() as $field => $aliases) {
            if (in_array($field, ['legal_name', 'seller_code', 'status'], true)) {
                continue;
            }

            foreach ($normalized as $index => $header) {
                if ($header === '' || in_array($index, array_filter($mapping, fn ($v) => $v !== null), true)) {
                    continue;
                }

                foreach ($aliases as $alias) {
                    if ($header === $alias || str_contains($header, $alias)) {
                        $mapping[$field] = $index;
                        continue 3;
                    }
                }
            }
        }

        if ($mapping['legal_name'] === null) {
            foreach ($normalized as $index => $header) {
                if ($header === 'nome' && strcasecmp(trim((string) ($headers[$index] ?? '')), 'NOME') !== 0) {
                    $mapping['legal_name'] = $index;
                    break;
                }
            }
        }

        return $mapping;
    }

    public static function normalize(string $value): string
    {
        $value = trim(mb_strtolower($value));
        $value = strtr($value, [
            'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a',
            'é' => 'e', 'ê' => 'e',
            'í' => 'i',
            'ó' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u',
            'ç' => 'c',
        ]);

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }

    public static function fieldLabels(): array
    {
        return [
            'code' => 'Código do cliente',
            'legal_name' => 'Razão social',
            'trade_name' => 'Nome fantasia',
            'cnpj' => 'CNPJ',
            'contact_name' => 'Contato',
            'phone' => 'Telefone',
            'whatsapp' => 'WhatsApp',
            'email' => 'E-mail',
            'zip_code' => 'CEP',
            'state' => 'Estado',
            'city' => 'Cidade',
            'neighborhood' => 'Bairro',
            'address' => 'Endereço',
            'number' => 'Número',
            'complement' => 'Complemento',
            'region' => 'Região',
            'seller_code' => 'Código do vendedor (coluna NOME)',
            'seller_name' => 'Nome do vendedor',
            'notes' => 'Observações',
            'status' => 'Status',
            'latitude' => 'Latitude',
            'longitude' => 'Longitude',
        ];
    }
}
