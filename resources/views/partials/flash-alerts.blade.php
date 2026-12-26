@php
    $alertTypes = [
        'success' => ['label' => 'Success', 'role' => 'status', 'dismiss' => 7000],
        'error' => ['label' => 'Error', 'role' => 'alert', 'dismiss' => 0],
        'warning' => ['label' => 'Attention', 'role' => 'status', 'dismiss' => 9000],
        'info' => ['label' => 'Information', 'role' => 'status', 'dismiss' => 7000],
    ];
@endphp

@if (collect($alertTypes)->keys()->contains(fn ($type) => is_string(session($type)) && session($type) !== ''))
    <div class="flash-alert-stack" aria-label="Notifications">
        @foreach ($alertTypes as $type => $alert)
            @php($message = session($type))
            @if (is_string($message) && $message !== '')
                <section class="flash-alert flash-alert-{{ $type }}" role="{{ $alert['role'] }}" aria-live="{{ $alert['role'] === 'alert' ? 'assertive' : 'polite' }}" data-flash-alert data-auto-dismiss="{{ $alert['dismiss'] }}">
                    <div class="flash-alert-copy">
                        <strong>{{ $alert['label'] }}</strong>
                        <p>{{ $message }}</p>
                    </div>
                    <button class="flash-alert-dismiss" type="button" aria-label="Dismiss {{ strtolower($alert['label']) }} message" data-flash-dismiss>
                        <span aria-hidden="true">&times;</span>
                    </button>
                </section>
            @endif
        @endforeach
    </div>
@endif
