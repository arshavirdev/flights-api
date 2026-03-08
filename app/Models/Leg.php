<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property-read Segment[] $segments
 * @property-read Flight $flight
 * @property-read int $order
 * @property-read string $flight_id
 */
class Leg extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'flight_id',
        'order',
    ];

    public function flight(): BelongsTo
    {
        return $this->belongsTo(Flight::class);
    }

    public function segments(): HasMany
    {
        return $this->hasMany(Segment::class)->orderBy('order');
    }
}
