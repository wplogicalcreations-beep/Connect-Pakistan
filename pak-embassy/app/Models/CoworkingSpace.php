<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CoworkingSpace extends Model
{
    use SoftDeletes;

    public const TYPES = ['Meeting Room', 'Coworking Space', 'Hot Desk', 'Dedicated Desk', 'Private Office', 'Shared Office'];

    protected $fillable = [
        'space_id',
        'name',
        'facility_name',
        'phone',
        'email',
        'starting_price',
        'month_rentals',
        'hourly_price',
        'daily_price',
        'people',
        'space_type',
        'location',
        'is_active',
        'is_available',
        'space_overview',
        'space_description',
        'space_amenities',
        'embed_map_url'
    ];

    protected $attributes = ['is_available' => true];

    protected $casts = ['is_available' => 'boolean'];

    /** What individuals and companies may see and book. */
    public function scopePublished($query)
    {
        return $query->where('is_active', true);
    }

    /** Published spaces to suggest next to this one, those of the same facility first. */
    public function otherSpaces()
    {
        return self::published()->with('images')->whereKeyNot($this->id)
            ->orderByRaw('facility_name = ? desc', [$this->facility_name])->latest()->limit(3)->get();
    }

    public static function formatPrice($price): string
    {
        return 'SAR ' . preg_replace('/\.00$/', '', number_format((float) $price, 2));
    }

    /** How the space can be booked: its price by hours and/or days. Spaces without any price yet can be booked both ways. */
    public function bookingPrices(): array
    {
        $prices = ['hours' => $this->hourly_price, 'days' => $this->daily_price];

        return array_filter($prices, fn ($price) => $price !== null) ?: $prices;
    }

    /** Taken by one booking at a time; desks and open spaces are shared, so staff decide there. */
    public function isExclusive(): bool
    {
        return in_array($this->space_type, ['Meeting Room', 'Private Office'], true);
    }

    /** Requests of this person that have not ended yet. */
    public function currentBookingsOf($user)
    {
        return $this->bookingRequests()->with('status')->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', BookingRequest::localNow()))
            ->orderBy('starts_at')->limit(10)->get();
    }

    /** Rooms of different facilities can have the same name. */
    public function getFullNameAttribute(): string
    {
        return $this->name . ($this->facility_name ? " ({$this->facility_name})" : '');
    }

    public function getPriceLabelAttribute(): string
    {
        $prices = [];
        foreach (['hour' => $this->hourly_price, 'day' => $this->daily_price] as $unit => $price) {
            if ($price !== null) {
                $prices[] = self::formatPrice($price) . " / {$unit}";
            }
        }
        if (!$prices && $this->starting_price) { // saved before hourly and daily prices existed
            $prices[] = "SAR {$this->starting_price} / {$this->month_rentals} months";
        }

        return implode(' or ', $prices) ?: '-';
    }

    /** First words of a formatted text, for lists. */
    public function excerpt(string $field): string
    {
        $html = preg_replace('~\s*</li>\s*(?=<li)~i', ', ', (string) $this->{$field}); // List items read "WiFi, Screen"
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES);

        return Str::limit(Str::squish($text), 120);
    }

    public function scopeApplyFilter($query, $request)
    {
        foreach (['space_id', 'facility_name', 'space_type'] as $column) {
            if ($request->filled($column)) {
                $query->where($column, 'like', '%' . $request->$column . '%');
            }
        }
        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }
        if ($request->filled('phone')) {
            $query->where('phone', 'like', '%' . $request->phone . '%');
        }
        if ($request->filled('starting_price')) {
            $query->where('starting_price', 'like', '%' . $request->starting_price . '%');
        }
        if ($request->filled('people')) {
            $query->where('people', 'like', '%' . $request->people . '%');
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->whereBetween('created_at', [$request->from_date, $request->to_date]);
        }

        return $query;
    }

    public function images()
    {
        return $this->morphMany(Image::class, 'imageable');
    }

    public function bookingRequests()
    {
        return $this->hasMany(BookingRequest::class);
    }

    public function newRequestsCount()
    {
        return $this->bookingRequests()
            ->where(function($query) {
                $query->whereNull('status_id')
                    ->orWhereHas('status', function($q) {
                        $q->where('slug', 'pending');
                    });
            })
            ->count();
    }
}
