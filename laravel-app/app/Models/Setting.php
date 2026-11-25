<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    use Auditable;

    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    public const KEYS = [
        'school_name', 'school_name_kh', 'school_phone', 'school_email', 'school_address', 'school_logo',
        'exchange_rate', 'invoice_note', 'invoice_note_en',
    ];

    /**
     * @return array<string, string|null>
     */
    public static function allValues(): array
    {
        $values = static::query()->pluck('value', 'key')->all();
        return array_merge(array_fill_keys(self::KEYS, null), array_intersect_key($values, array_flip(self::KEYS)));
    }

    public static function value(string $key, ?string $default = null): ?string
    {
        return static::query()->whereKey($key)->value('value') ?? $default;
    }
}
