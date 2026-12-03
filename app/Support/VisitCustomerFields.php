<?php

namespace App\Support;

use App\Models\Customer;

class VisitCustomerFields
{
    /** @var list<string> */
    public const ATTRIBUTES = [
        'code',
        'legal_name',
        'trade_name',
        'cnpj',
        'contact_name',
        'phone',
        'whatsapp',
        'email',
        'zip_code',
        'state',
        'city',
        'neighborhood',
        'address',
        'number',
        'complement',
        'region',
        'seller_code',
        'seller_name',
        'latitude',
        'longitude',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function toFormArray(Customer $customer): array
    {
        $data = [];
        foreach (self::ATTRIBUTES as $attribute) {
            $data[$attribute] = $customer->{$attribute};
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public static function toJsonPayload(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'display_name' => $customer->displayName(),
            ...self::toFormArray($customer),
        ];
    }
}