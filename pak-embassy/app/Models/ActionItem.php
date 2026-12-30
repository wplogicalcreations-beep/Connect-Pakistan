<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActionItem extends Model
{
    use SoftDeletes;

    /** Columns of an action items export, in the order of the action-item-cells view. */
    public const EXPORT_COLUMNS = [
        'Event Name',
        'Action Item',
        'Description',
        'Assigned To',
        'Due Date',
        'Status',
        'Comment',
        'Lead Identification Status',
        'Lead Description',
    ];

    protected $fillable = [
        'event_id',
        'action',
        'description',
        'assigned_to',
        'due_date',
        'status',
        'comment',
        'is_lead',
        'lead_description',
    ];

    protected $casts = [
        'due_date' => 'date',
        'is_lead' => 'boolean',
    ];

    /**
     * Get the event that owns the action item.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the user assigned to the action item.
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get status badge class
     */
    public function getStatusBadgeClass(): string
    {
        return match($this->status) {
            'completed' => 'bg-success',
            'in_progress' => 'bg-warning',
            'cancelled' => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabel(): string
    {
        return match($this->status) {
            'completed' => 'Completed',
            'in_progress' => 'In Progress',
            'cancelled' => 'Cancelled',
            default => 'Pending',
        };
    }

    public function scopeApplyFilter($query, $request)
    {
        // Filter by created_at range
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('created_at', [$request->from_date, $request->to_date]);
        }

        return $query;
    }
}
