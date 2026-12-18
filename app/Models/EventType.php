<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventType extends Model
{
    protected $fillable = ['name', 'slug'];

    /**
     * @return array<string, string> slug => nama
     */
    public static function options(): array
    {
        return static::query()->orderBy('name')->pluck('name', 'slug')->all();
    }

    public static function label(?string $slug): string
    {
        return static::query()->where('slug', $slug)->value('name') ?? (string) $slug;
    }
}
