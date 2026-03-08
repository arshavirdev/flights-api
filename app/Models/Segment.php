<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property-read Leg $leg
 * @property-read string $origin
 * @property-read string $destination
 * @property-read string $cabin_class
 * @property-read string $airline
 * @property-read string $flight_number
 * @property-read int $order
 * @property-read Carbon $departure
 * @property-read Carbon $arrival
 * @property-read Carbon $created_at
 * @property-read Carbon $updated_at
 */
class Segment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'leg_id',
        'origin',
        'destination',
        'departure',
        'arrival',
        'cabin_class',
        'airline',
        'flight_number',
        'order',
    ];

    protected $casts = [
        'departure' => 'datetime',
        'arrival' => 'datetime',
    ];

    public function leg(): BelongsTo
    {
        return $this->belongsTo(Leg::class);
    }
}
