@props(['space'])
<span {{ $attributes->class(['badge', $space->is_available ? 'bg-success' : 'bg-secondary']) }}>{{ $space->is_available ? 'Available' : 'Not Available' }}</span>
