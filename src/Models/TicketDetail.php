<?php

namespace RMS\Tickets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketDetail extends Model
{
    protected $fillable = [
        'ticket_id',
        'admin_id',
        'user_id',
        'message',
        'attachment',
        'status_id',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the ticket that owns the detail
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Get the admin sender (if sent by admin)
     */
    public function admin(): BelongsTo
    {
        $adminModel = config('tickets.models.admin', \App\Models\Admin::class);
        return $this->belongsTo($adminModel);
    }

    /**
     * Get the user sender (if sent by user)
     */
    public function user(): BelongsTo
    {
        $userModel = config('tickets.models.user', \App\Models\User::class);
        return $this->belongsTo($userModel);
    }

    /**
     * Get the status of the message
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(TicketStatus::class, 'status_id');
    }

    /**
     * Check if message is sent by admin
     */
    public function isByAdmin(): bool
    {
        return !is_null($this->admin_id);
    }

    /**
     * Check if message is sent by user
     */
    public function isByUser(): bool
    {
        return !is_null($this->user_id);
    }

    /**
     * Check if message is system message
     */
    public function isSystem(): bool
    {
        return $this->is_system === true;
    }

    /**
     * Get sender name
     */
    public function getSenderNameAttribute(): string
    {
        if ($this->isSystem()) {
            return 'سیستم';
        }
        
        if ($this->isByAdmin()) {
            return 'پشتیبان';
        }
        
        return $this->user?->name ?? 'کاربر';
    }

    /**
     * Get sender avatar
     */
    public function getSenderAvatarAttribute(): ?string
    {
        if ($this->isByAdmin()) {
            return $this->admin?->avatar;
        }
        return $this->user?->avatar;
    }

    /**
     * Check if has attachment
     */
    public function hasAttachment(): bool
    {
        return !empty($this->attachment);
    }

    /**
     * Get attachment URL
     */
    public function getAttachmentUrlAttribute(): ?string
    {
        if (!$this->hasAttachment()) {
            return null;
        }
        
        $guard = auth('admin')->check() ? 'admin' : 'panel';
        
        return route($guard . '.tickets.attachment', $this->attachment);
    }

    /**
     * Get attachment type (image, pdf, etc)
     */
    public function getAttachmentTypeAttribute(): ?string
    {
        if (!$this->hasAttachment()) {
            return null;
        }
        
        $extension = strtolower(pathinfo($this->attachment, PATHINFO_EXTENSION));
        
        $imageTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        $videoTypes = ['mp4', 'mov', 'avi', 'wmv', 'flv'];
        $documentTypes = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        
        if (in_array($extension, $imageTypes)) return 'image';
        if (in_array($extension, $videoTypes)) return 'video';
        if (in_array($extension, $documentTypes)) return 'document';
        
        return 'file';
    }

    /**
     * Get attachment icon class
     */
    public function getAttachmentIconAttribute(): string
    {
        $type = $this->attachment_type;
        
        return match($type) {
            'image' => 'ph-file-image text-success',
            'video' => 'ph-file-video text-info',
            'pdf' => 'ph-file-pdf text-danger',
            'document' => 'ph-file-text text-primary',
            default => 'ph-file text-muted',
        };
    }
}
