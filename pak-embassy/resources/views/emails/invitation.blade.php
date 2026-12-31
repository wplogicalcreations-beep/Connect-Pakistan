<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your invitation to register</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="background-color: #0a5c2f; color: #fff; padding: 20px; text-align: center;">
        <h2 style="margin: 0;">Pakistan in KSA Connect</h2>
        <div>Embassy of Pakistan, Kingdom of Saudi Arabia</div>
    </div>
    <div style="background-color: #f8f9fa; padding: 20px;">
        <p>Dear {{ $user->name ?: 'Sir/Madam' }},</p>
        <p>The Embassy of Pakistan invites you to register on the Pakistan in KSA Connect portal. Please use the button below to complete your registration.</p>
        <p style="text-align: center; margin: 28px 0;">
            <a href="{{ $link }}" style="background-color: #0a5c2f; color: #fff; padding: 12px 28px; text-decoration: none; border-radius: 4px; display: inline-block;">Complete your registration</a>
        </p>
        <p>If the button does not work, copy this link into your browser:<br><a href="{{ $link }}" style="word-break: break-all;">{{ $link }}</a></p>
        <p>This link is valid for {{ $validHours }} {{ Str::plural('hour', $validHours) }} and is only for you. Please do not forward it.</p>
        <p>If you were not expecting this invitation, you can ignore this email.</p>
    </div>
</body>
</html>
