<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'setting_key';
    public $incrementing = false;
    public $timestamps = false;
    protected $keyType = 'string';

    protected $fillable = ['setting_key', 'setting_value'];

    // Used if a setting is missing from the table
    public const DEFAULTS = [
        'due_day'      => '0',   // 0 = last day of the month, otherwise 1–28
        'penalty_rate' => '25',  // percent
        'gcash_number' => '',
        'gcash_name'   => '',
        'maya_number'  => '',
        'maya_name'    => '',
        'last_generated_period' => '', // e.g. "October 2026": the last month bills were generated
    ];

    // All settings as key => value, with defaults filled in
    public static function allValues(): array
    {
        return array_merge(
            static::DEFAULTS,
            static::query()->pluck('setting_value', 'setting_key')->toArray()
        );
    }

    public static function read(string $key): string
    {
        return (string) (static::allValues()[$key] ?? '');
    }

    // Saves only known setting keys
    public static function write(array $values): void
    {
        foreach ($values as $key => $value) {
            if (!array_key_exists($key, static::DEFAULTS)) {
                continue;
            }

            static::updateOrCreate(
                ['setting_key' => $key],
                ['setting_value' => $value ?? '']
            );
        }
    }
}