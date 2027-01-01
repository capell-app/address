@php
    /** @var \Capell\Address\Widget\ContactDetailsWidgetRenderData $widget */
@endphp

@if (! $widget->isEmpty())
    <div class="capell-contact-details my-6 space-y-3">
        @if ($widget->heading !== null)
            <h2>{{ $widget->heading }}</h2>
        @endif

        <address class="capell-contact-details__address space-y-3 not-italic">
            @if ($widget->lines !== [])
                <p>
                    @foreach ($widget->lines as $line)
                        {{ $line }}
                        @if (! $loop->last)
                            <br />
                        @endif
                    @endforeach
                </p>
            @endif

            @if ($widget->phone !== null)
                <p><a href="{{ $widget->phoneLink() }}">{{ $widget->phone }}</a></p>
            @endif

            @if ($widget->email !== null)
                <p><a href="mailto:{{ $widget->email }}">{{ $widget->email }}</a></p>
            @endif
        </address>
    </div>
@endif
