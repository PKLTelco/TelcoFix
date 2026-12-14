<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketValue extends Model
{
    protected $fillable = ['ticket_id', 'form_field_id', 'label', 'value'];
}
