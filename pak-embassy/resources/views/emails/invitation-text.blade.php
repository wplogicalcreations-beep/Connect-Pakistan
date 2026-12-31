Dear {!! $user->name ?: 'Sir/Madam' !!},

The Embassy of Pakistan invites you to register on the Pakistan in KSA Connect portal. Please open this link to complete your registration:

{!! $link !!}

This link is valid for {{ $validHours }} {{ Str::plural('hour', $validHours) }} and is only for you. Please do not forward it.

If you were not expecting this invitation, you can ignore this email.
