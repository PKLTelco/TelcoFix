<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// The SLA plan that a list choice of a form sets on the ticket.
class FormOptionPlan extends Model
{
    protected $fillable = ['form_field_id', 'option', 'sla_plan_id'];

    public function slaPlan(): BelongsTo
    {
        return $this->belongsTo(SlaPlan::class);
    }
}
