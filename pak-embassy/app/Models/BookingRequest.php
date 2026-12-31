<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class BookingRequest extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'coworking_space_id',
        'user_id',
        'status_id',
        'people_count',
        'space_type',
        'duration', // Months, only in requests made before CR-017
        'starts_at',
        'ends_at',
        'duration_type',
        'duration_count',
        'total_price',
        'first_name',
        'last_name',
        'phone_number',
        'email',
        'company_name',
        'estimated_start_date',
        'additional_notes',
    ];

    protected $casts = [
        'estimated_start_date' => 'date',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public const DURATION_TYPES = ['hours' => 'hour', 'days' => 'day'];

    /** The time in Saudi Arabia, to compare with starts_at and ends_at, which are kept in local time. */
    public static function localNow(): Carbon
    {
        return Carbon::parse(now('Asia/Riyadh')->format('Y-m-d H:i:s'));
    }

    /** Hours between start and end, or calendar days including the first and the last one. */
    public static function countDuration(string $type, Carbon $start, Carbon $end): float
    {
        return $type === 'days'
            ? round($start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay())) + 1
            : round($start->diffInMinutes($end) / 60, 2);
    }

    /** A booking by days takes the whole of its days, whatever its start and end time. */
    private static function occupied(string $type, Carbon $start, Carbon $end): array
    {
        return $type === 'days' ? [$start->copy()->startOfDay(), $end->copy()->endOfDay()] : [$start, $end];
    }

    /** Requests of the space, in any status, for (part of) the same time. */
    public static function overlapping(int $spaceId, string $type, Carbon $start, Carbon $end)
    {
        [$from, $to] = self::occupied($type, $start, $end);

        return self::with('status')->where('coworking_space_id', $spaceId)
            ->where('starts_at', '<=', $to->copy()->endOfDay())->where('ends_at', '>=', $from->copy()->startOfDay())->get()
            ->filter(function ($booking) use ($from, $to) {
                [$start, $end] = self::occupied($booking->duration_type, $booking->starts_at, $booking->ends_at);

                return $start < $to && $end > $from;
            });
    }

    /** Other approved bookings of the same space for the same time. */
    public function approvedOverlaps()
    {
        return $this->starts_at
            ? self::overlapping($this->coworking_space_id, $this->duration_type, $this->starts_at, $this->ends_at)->filter(fn ($booking) => $booking->id !== $this->id && $booking->isApproved())
            : collect();
    }

    public function isApproved(): bool
    {
        return $this->status?->slug === Status::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status?->slug === Status::REJECTED;
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status?->name ?? 'Pending';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status?->slug) {
            Status::APPROVED => 'bg-success',
            Status::REJECTED => 'bg-danger',
            Status::IN_REVIEW => 'bg-info',
            default => 'bg-secondary',
        };
    }

    public function getStartLabelAttribute(): string
    {
        return $this->starts_at?->format('Y-m-d H:i') ?? $this->estimated_start_date?->format('Y-m-d') ?? '-';
    }

    public function getEndLabelAttribute(): string
    {
        return $this->ends_at?->format('Y-m-d H:i') ?? '-';
    }

    public function getDurationLabelAttribute(): string
    {
        if (!$this->duration_type) {
            return $this->duration ? "{$this->duration} months" : '-';
        }

        $count = (float) $this->duration_count;

        return $count . ' ' . Str::plural(self::DURATION_TYPES[$this->duration_type], $count == 1 ? 1 : 2);
    }

    public function getPriceLabelAttribute(): string
    {
        return $this->total_price === null ? '-' : CoworkingSpace::formatPrice($this->total_price);
    }

    public function coworkingSpace()
    {
        return $this->belongsTo(CoworkingSpace::class)->withTrashed(); // bookings outlive a deleted space
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApplyFilter($query, $request)
    {
        if ($request->filled('status')) {
            $query->where(function ($q) use ($request) {
                $q->whereHas('status', fn ($status) => $status->where('name', 'like', '%' . $request->status . '%'));
                if (str_contains('pending', strtolower($request->status))) {
                    $q->orWhereNull('status_id');
                }
            });
        }
        
        if ($request->filled('space_type')) {
            $query->where('space_type', $request->space_type);
        }

        if ($request->filled('people_count')) {
            $query->where('people_count', $request->people_count);
        }

        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('created_at', [$request->from_date, $request->to_date]);
        }

        // Filter by related coworkingSpace fields
        if ($request->filled('coworking_name') || $request->filled('coworking_email') || $request->filled('coworking_phone')) {
            $query->whereHas('coworkingSpace', function ($q) use ($request) {
                if ($request->filled('coworking_name')) {
                    $q->whereAny(['name', 'facility_name'], 'like', '%' . $request->coworking_name . '%');
                }
                if ($request->filled('coworking_email')) {
                    $q->where('email', 'like', '%' . $request->coworking_email . '%');
                }
                if ($request->filled('coworking_phone')) {
                    $q->where('phone', 'like', '%' . $request->coworking_phone . '%');
                }
            });
        }

        return $query;
    }

    public function getDurationInMonthsAttribute()
    {
        return match ($this->duration) {
            '0-3'   => 3,
            '3-6'   => 6,
            '6-12'  => 12,
            '12+'   => 18, // or pick a default like 12/24 depending on business rule
            default => 0,
        };
    }

    public function getEndDateAttribute()
    {
        if ($this->ends_at) {
            return $this->ends_at;
        }

        if (!$this->estimated_start_date || !$this->duration_in_months) {
            return null;
        }

        return $this->estimated_start_date->copy()->addMonths($this->duration_in_months);
    }

    public function getRemainingDaysAttribute()
    {
        if (!$this->end_date) {
            return null;
        }

        return Carbon::now()->diffInDays($this->end_date, false);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }
}
