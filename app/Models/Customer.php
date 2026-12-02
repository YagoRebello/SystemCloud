<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use App\Enums\VisitStatus;
use App\Support\CustomerCode;
use App\Support\NavigationLinks;
use App\Support\SaoPauloZone;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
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
    'notes',
    'status',
    'visit_status',
    'latitude',
    'longitude',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => CustomerStatus::class,
            'visit_status' => VisitStatus::class,
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            foreach (['code', 'cnpj', 'legal_name', 'trade_name', 'email'] as $field) {
                if ($customer->{$field} === '') {
                    $customer->{$field} = null;
                }
            }

            if (is_string($customer->code)) {
                $customer->code = trim($customer->code);
                if (preg_match('/^\d+$/', $customer->code)) {
                    $customer->code = CustomerCode::normalize($customer->code);
                }
            }

            if (is_string($customer->state)) {
                $customer->state = $customer->state !== '' ? strtoupper($customer->state) : null;
            }
        });
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->latest('visited_at');
    }

    public function mapPoints(): HasMany
    {
        return $this->hasMany(MapPoint::class);
    }

    public function latestMapPoint(): HasOne
    {
        return $this->hasOne(MapPoint::class)->latestOfMany();
    }

    public function displayName(): string
    {
        if ($this->looksLikeBadTradeName($this->trade_name) && filled($this->legal_name)) {
            return (string) $this->legal_name;
        }

        return $this->trade_name
            ?: $this->legal_name
            ?: ($this->code ? 'Cliente '.$this->code : 'Cliente #'.$this->id);
    }

  /**
     * @return array{city?: ?string, state?: ?string, neighborhood?: ?string}
     */
    public function geocodeContext(): array
    {
        return [
            'neighborhood' => $this->neighborhood,
            'city' => $this->city,
            'state' => $this->state,
        ];
    }

    public function geocodeQuery(): ?string
    {
        $line = trim(preg_replace('/\s+/', ' ', implode(', ', array_filter([$this->address, $this->number]))) ?? '');

        $parts = array_filter([
            $line !== '' ? $line : null,
            $this->neighborhood,
            $this->city,
            $this->state,
            $this->zip_code,
        ]);

        if ($parts === []) {
            $full = $this->fullAddress();

            return $full !== '' ? $full : null;
        }

        return implode(', ', $parts).', Brasil';
    }

    /**
     * @return list<string>
     */
    public function geocodeQueryCandidates(): array
    {
        $candidates = [];
        $primary = $this->geocodeQuery();
        if ($primary) {
            $candidates[] = $primary;
        }

        $cepLine = implode(', ', array_filter([$this->zip_code, $this->neighborhood, $this->city, $this->state, 'Brasil']));
        if ($cepLine !== '' && ! in_array($cepLine, $candidates, true)) {
            $candidates[] = $cepLine;
        }

        return $candidates;
    }

    private function looksLikeBadTradeName(mixed $name): bool
    {
        if (! is_string($name) || $name === '') {
            return false;
        }

        $trimmed = trim($name);

        return (bool) preg_match('/^\d+(\.\d+)?$/', $trimmed);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Coordenadas do cadastro ou do último ponto KML vinculado.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function effectiveCoordinates(): ?array
    {
        if ($this->hasCoordinates()) {
            return [
                'latitude' => (float) $this->latitude,
                'longitude' => (float) $this->longitude,
            ];
        }

        $point = $this->relationLoaded('latestMapPoint')
            ? $this->latestMapPoint
            : $this->mapPoints()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->latest()
                ->first();

        if ($point?->hasCoordinates()) {
            return [
                'latitude' => (float) $point->latitude,
                'longitude' => (float) $point->longitude,
            ];
        }

        return null;
    }

    public function hasRouteLocation(): bool
    {
        return $this->effectiveCoordinates() !== null;
    }

    public function applyEffectiveCoordinates(): void
    {
        $coords = $this->effectiveCoordinates();
        if ($coords === null) {
            return;
        }

        $this->latitude = $coords['latitude'];
        $this->longitude = $coords['longitude'];
    }

    public function inferredZone(): ?string
    {
        return SaoPauloZone::zoneForCustomer($this);
    }

    public function scopeWithRouteLocation(Builder $query): Builder
    {
        return $query->where(function (Builder $inner) {
            $inner->where(function (Builder $located) {
                $located->whereNotNull('latitude')->whereNotNull('longitude');
            })->orWhereHas('mapPoints', function (Builder $points) {
                $points->whereNotNull('latitude')->whereNotNull('longitude');
            });
        });
    }

    public function scopeZipMatches(Builder $query, string $zipFragment): Builder
    {
        $digits = preg_replace('/\D+/', '', $zipFragment);
        if ($digits === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($digits) {
            $inner->where('zip_code', 'like', '%'.$digits.'%');
        });
    }

    public function fullAddress(): string
    {
        $parts = array_filter([
            trim(implode(', ', array_filter([$this->address, $this->number]))),
            $this->complement,
            $this->neighborhood,
            $this->city,
            $this->state,
            $this->zip_code,
        ]);

        return implode(' - ', $parts);
    }

    public function wazeUrl(): ?string
    {
        return NavigationLinks::waze($this->latitude, $this->longitude, $this->fullAddress());
    }

    public function googleMapsUrl(): ?string
    {
        return NavigationLinks::google($this->latitude, $this->longitude, $this->fullAddress());
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term) {
            $inner->where('code', 'like', '%'.$term.'%')
                ->orWhere('legal_name', 'like', '%'.$term.'%')
                ->orWhere('trade_name', 'like', '%'.$term.'%')
                ->orWhere('cnpj', 'like', '%'.$term.'%')
                ->orWhere('address', 'like', '%'.$term.'%')
                ->orWhere('neighborhood', 'like', '%'.$term.'%')
                ->orWhere('city', 'like', '%'.$term.'%')
                ->orWhere('zip_code', 'like', '%'.$term.'%');
        });
    }

    public function scopeLocated(Builder $query): Builder
    {
        return $query->whereNotNull('latitude')->whereNotNull('longitude');
    }
}
