<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'site_logo',
        'favicon',
        'facebook',
        'twitter',
        'linkedin',
        'instagram',
        'invitation_valid_hours',
    ];

    /** How long a registration link works (CR-002); the Embassy Admin can change it in General Settings. */
    public static function invitationValidHours(): int
    {
        return self::first()?->invitation_valid_hours ?? 48;
    }

    public function images()
    {
        return $this->morphMany(Image::class, 'imageable');
    }
}