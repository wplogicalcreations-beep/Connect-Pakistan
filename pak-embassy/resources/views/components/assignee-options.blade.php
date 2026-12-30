@props(['groups'])
{{-- People an action item can be assigned to: group label => users --}}
<option value="">Select User</option>
@foreach($groups as $label => $users)
    @if($users->isNotEmpty())
        <optgroup label="{{ $label }}">
            @foreach($users as $user)
                <option value="{{ $user->id }}">{{ $user->assignee_label }}</option>
            @endforeach
        </optgroup>
    @endif
@endforeach
