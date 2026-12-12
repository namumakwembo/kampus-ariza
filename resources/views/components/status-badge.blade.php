@props(['status'])
<span {{ $attributes->class(['status-pill', 'status-'.$status->value]) }}>
    <span class="status-dot" aria-hidden="true"></span>{{ $status->label() }}
</span>
