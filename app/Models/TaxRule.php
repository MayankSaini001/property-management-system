<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRule extends Model
{
    protected $fillable = [
        'company_id',
        'property_id',
        'name',
        'rate',
        'min_amount',
        'max_amount',
        'status',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
    ];

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Does this tax apply to a night that costs this much (in paise / cents)?
     * The tax is added on top of the price. Both limits are included. An empty limit means no limit.
     */
    public function appliesTo(int $amountCents): bool
    {
        if ($this->min_amount !== null && $amountCents < (int) round(((float) $this->min_amount) * 100)) {
            return false;
        }

        if ($this->max_amount !== null && $amountCents > (int) round(((float) $this->max_amount) * 100)) {
            return false;
        }

        return true;
    }

    /**
     * Short text such as "GST 12%".
     */
    public function label(): string
    {
        $rate = rtrim(rtrim(number_format((float) $this->rate, 2, '.', ''), '0'), '.');

        return $this->name . ' ' . $rate . '%';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class)->withTrashed();
    }
}
