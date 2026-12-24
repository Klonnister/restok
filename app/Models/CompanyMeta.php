<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyMeta extends Model
{
    protected $table = 'company_meta';

    protected $fillable = ['code', 'value'];

    public static function getValue(string $code, ?string $default = null): ?string
    {
        return static::where('code', $code)->value('value') ?? $default;
    }

    public static function getBoolean(string $code, bool $default = false): bool
    {
        $value = static::where('code', $code)->value('value');

        return $value !== null ? (bool) $value : $default;
    }

    public static function activeFulfillmentTypes(): array
    {
        $types = [];

        if (static::getBoolean('accepts_pickup', true)) {
            $types[] = ['value' => 'pickup', 'label' => 'Recoger en tienda'];
        }

        if (static::getBoolean('accepts_dine_in', true)) {
            $types[] = ['value' => 'dine_in', 'label' => 'Consumir en tienda'];
        }

        if (static::getBoolean('accepts_delivery', false)) {
            $types[] = ['value' => 'delivery', 'label' => 'A domicilio'];
        }

        return $types;
    }
}
