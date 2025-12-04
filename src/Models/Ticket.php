<?php

namespace RMS\Tickets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'title',
        'user_id',
        'admin_id',
        'status_id',
        'department_id',
        'open',
        'telegram_id',
    ];

    protected $casts = [
        'open' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the ticket
     */
    public function user(): BelongsTo
    {
        $userModel = config('tickets.models.user', \App\Models\User::class);
        return $this->belongsTo($userModel);
    }

    /**
     * Get the admin assigned to the ticket
     */
    public function admin(): BelongsTo
    {
        $adminModel = config('tickets.models.admin', \App\Models\Admin::class);
        return $this->belongsTo($adminModel);
    }

    /**
     * Get the status of the ticket
     */
    public function status(): BelongsTo
    {
        $statusModel = config('tickets.models.ticket_status', \RMS\Tickets\Models\TicketStatus::class);
        return $this->belongsTo($statusModel, 'status_id');
    }

    /**
     * Get the department of the ticket
     */
    public function department(): BelongsTo
    {
        $departmentModel = config('tickets.models.department', \App\Models\Department::class);
        return $this->belongsTo($departmentModel);
    }

    /**
     * Get all details/messages for the ticket
     */
    public function details(): HasMany
    {
        return $this->hasMany(TicketDetail::class)->orderBy('created_at');
    }

    /**
     * Alias for details (for backward compatibility)
     */
    public function messages(): HasMany
    {
        return $this->details();
    }

    /**
     * Get unread messages count for user (messages sent by admin)
     */
    public function unreadMessagesForUser(): int
    {
        return $this->details()
            ->whereNotNull('admin_id')
            ->whereNull('user_id')
            ->count();
    }

    /**
     * Get unread messages count for admin (messages sent by user)
     */
    public function unreadMessagesForAdmin(): int
    {
        return $this->details()
            ->whereNotNull('user_id')
            ->whereNull('admin_id')
            ->count();
    }

    /**
     * Check if ticket is closed
     */
    public function isClosed(): bool
    {
        return $this->open === false || ($this->status && $this->status->close);
    }

    /**
     * Get status badge class from related status
     */
    public function getStatusBadgeAttribute(): string
    {
        return $this->status ? $this->status->color : 'badge badge-secondary';
    }

    /**
     * Get status label from related status
     */
    public function getStatusLabelAttribute(): string
    {
        return $this->status ? $this->status->name : 'نامشخص';
    }

    /**
     * Scope for open tickets
     */
    public function scopeOpen($query)
    {
        return $query->where('open', true);
    }

    /**
     * Scope for closed tickets
     */
    public function scopeClosed($query)
    {
        return $query->where('open', false);
    }

    /**
     * Close the ticket
     */
    public function close(): void
    {
        $this->update(['open' => false]);
    }

    /**
     * Reopen the ticket
     */
    public function reopen(): void
    {
        $this->update(['open' => true]);
    }

    /**
     * Get last message
     */
    public function getLastMessageAttribute()
    {
        return $this->details()->latest()->first();
    }
}
