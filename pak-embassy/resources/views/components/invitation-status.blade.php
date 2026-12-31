@props(['invitation'])
{{-- CR-002: how far an invited person or company has got --}}
@if($invitation?->isExpired())
    <span class="badge bg-secondary p-2">Invitation Expired</span>
@else
    <span class="badge bg-warning text-dark p-2">{{ $invitation?->started_at ? 'Registration Started' : 'Invited' }}</span>
    @if($invitation)
        <div class="small text-muted">Link: {{ $invitation->expires_at->diffForHumans(['parts' => 2, 'short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }} left</div>
    @endif
@endif
