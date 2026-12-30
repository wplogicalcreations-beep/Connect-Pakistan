<?php

namespace App\Services;

use App\Mail\InvitationMail;
use App\Models\GeneralSetting;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** CR-002: invitations by email, for individuals and companies. */
class InvitationService
{
    public const SESSION_KEY = 'invitation_id';

    public function inviteIndividual(array $data): void
    {
        DB::transaction(function () use ($data) {
            User::releaseDeletedEmail($data['email']);
            if (User::onlyTrashed()->where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages(['email' => 'This email belongs to a deleted account. Please use another email.']);
            }

            $user = User::create(['name' => $data['name'] ?? null, 'email' => $data['email'], 'is_active' => 0, 'step' => 0]);
            $user->assignRole('customer');
            $this->send($user);
        });
    }

    /**
     * Email a new link; any earlier link stops working. If the email cannot be sent
     * nothing is changed, so an earlier link keeps working.
     */
    public function send(User $user): void
    {
        DB::transaction(function () use ($user) {
            $token = Str::random(64);
            $hours = GeneralSetting::invitationValidHours();

            Invitation::updateOrCreate(['user_id' => $user->id], [
                'token' => hash('sha256', $token),
                'invited_by' => Auth::id(),
                'sent_at' => now(),
                'expires_at' => now()->addHours($hours),
            ]);

            Mail::to($user->email)->send(new InvitationMail($user, route('invitation.open', $token), $hours));
        });
    }

    public function resend(User $user): void
    {
        if (!$user->isPendingInvitation()) {
            throw ValidationException::withMessages(['invitation' => 'This registration is already completed.']);
        }

        $this->send($user);
    }

    /** The person this browser may register, once their link has been opened. */
    public function currentInvitee(string $role): ?User
    {
        $id = session(self::SESSION_KEY);
        $user = $id ? Invitation::pending()->find($id)?->user : null;

        return $user?->hasRole($role) ? $user : null;
    }

    public static function complete(User $user): void
    {
        $user->invitation()->pending()->update(['completed_at' => now()]);
    }
}
