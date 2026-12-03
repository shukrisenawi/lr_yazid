<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $reservation_until
 */
class CommerceSetting extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['shipping_fee_sen' => 'integer', 'shipping_enabled' => 'boolean', 'reservation_minutes' => 'integer',
            'reservation_days' => 'integer', 'reservation_until' => 'date'];
    }

    public function reservationExpiresAt(): CarbonInterface
    {
        return match ($this->reservation_mode) {
            'days' => now()->addDays($this->reservation_days),
            'date' => $this->reservation_until->copy()->endOfDay()->startOfSecond(),
            default => now()->addMinutes($this->reservation_minutes),
        };
    }

    public static function current(): self
    {
        return self::find(1) ?? new self([
            'id' => 1, 'shipping_fee_sen' => 1000, 'shipping_enabled' => true, 'reservation_minutes' => 30,
            'reservation_mode' => 'minutes', 'reservation_days' => null, 'reservation_until' => null,
        ]);
    }
}
