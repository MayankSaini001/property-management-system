<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RatePlanRestriction extends Model
{
    protected $fillable = [
        'company_id',
        'rate_plan_id',
        'name',
        'start_date',
        'end_date',
        'room_type_id',
        'unit_id',
        'min_stay',
        'max_stay',
        'closed_to_arrival',
        'closed_to_departure',
        'stop_sell',
    ];

    /**
     * The restriction covers every date from start_date to end_date (both dates included).
     * When room_type_id and unit_id are both empty it applies to the whole rate plan.
     */
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'closed_to_arrival' => 'boolean',
        'closed_to_departure' => 'boolean',
        'stop_sell' => 'boolean',
    ];

    /**
     * The rules of this restriction as short texts, for the lists.
     */
    public function ruleLabels(): array
    {
        $labels = [];

        if ($this->stop_sell) {
            $labels[] = 'Stop sell';
        }

        if ($this->closed_to_arrival) {
            $labels[] = 'Closed to arrival';
        }

        if ($this->closed_to_departure) {
            $labels[] = 'Closed to departure';
        }

        if ($this->min_stay) {
            $labels[] = 'Min stay ' . $this->min_stay;
        }

        if ($this->max_stay) {
            $labels[] = 'Max stay ' . $this->max_stay;
        }

        return $labels;
    }

    public function ratePlan(): BelongsTo
    {
        return $this->belongsTo(RatePlan::class);
    }
}
