<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;

class InvitationMail extends Mailable
{
    public function __construct(public User $user, public string $link, public int $validHours)
    {
    }

    public function build()
    {
        return $this->subject('Your invitation to register - Pakistan in KSA Connect')
            ->view('emails.invitation')
            ->text('emails.invitation-text');
    }
}
