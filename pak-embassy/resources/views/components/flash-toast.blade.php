@foreach(['success', 'error'] as $type)
@if(session($type))
<script>document.addEventListener('DOMContentLoaded', () => showToast(@json(e(session($type))), @json($type)));</script>
@endif
@endforeach
