<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property-read Leg[] $legs
 */
class Flight extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [];

    public function legs(): HasMany
    {
        return $this->hasMany(Leg::class)->orderBy('order');
    }
}
