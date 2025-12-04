<?php

namespace RMS\Tickets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketStatus extends Model
{
    protected $table = 'ticket_status';

    protected $fillable = [
        'name',
        'color',
        'active',
        'close',
    ];

    protected $casts = [
        'active' => 'boolean',
        'close' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all tickets with this status
     */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'status_id');
    }

    /**
     * Get all ticket details with this status
     */
    public function ticketDetails(): HasMany
    {
        return $this->hasMany(TicketDetail::class, 'status_id');
    }

    /**
     * Scope for active statuses
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    /**
     * Scope for closing statuses
     */
    public function scopeClosing($query)
    {
        return $query->where('close', true);
    }

    /**
     * Check if this status closes the ticket
     */
    public function isClosing(): bool
    {
        return $this->close === true;
    }
}
