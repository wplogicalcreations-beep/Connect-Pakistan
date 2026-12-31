{{-- Event Mode filter for event listings. The choice is kept in the page address, so exports and paging follow it.
     window.URL: inside an inline handler, plain URL means document.URL, which is only text. --}}
<select id="eventModeFilter" name="event_mode" data-list-filter aria-label="Filter by event mode" autocomplete="off"
        class="form-select mb-3" style="max-width: 220px;"
        onchange="event.stopPropagation(); const url = new window.URL(window.location.href); url.searchParams.delete('page'); if (this.value) { url.searchParams.set('event_mode', this.value); } else { url.searchParams.delete('event_mode'); } window.location.href = url;">
    <option value="">All Event Modes</option>
    @foreach (\App\Models\Event::MODES as $value => $label)
        <option value="{{ $value }}" @selected(request('event_mode') === $value)>{{ $label }}</option>
    @endforeach
</select>
