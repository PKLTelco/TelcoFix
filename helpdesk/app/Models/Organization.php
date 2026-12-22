<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

// A company or an office. Clients and staff can belong to one.
class Organization extends Model
{
    protected $fillable = ['name', 'description'];

    public function clients(): HasMany
    {
        return $this->hasMany(User::class)->where('role', 'client');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(User::class)->whereIn('role', ['admin', 'agent']);
    }

    // Tickets opened by the organization's clients.
    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, User::class, 'organization_id', 'client_id');
    }
}
