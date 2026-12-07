@component('mail::message')
# Itinerary {{ $actionLabel }}

Hello {{ $userName }},

An itinerary has been **{{ $actionLabel }}** to you.

@component('mail::panel')
**Itinerary:** {{ $itineraryTitle }}  
**Duration:** {{ $itineraryDuration }}  
**Destination:** {{ $destination }}  
**Status:** {{ ucfirst((string) $status) }}
@endcomponent

@if (!empty($itineraryUrl))
@component('mail::button', ['url' => $itineraryUrl])
Open Itinerary Detail
@endcomponent
@endif

Please review this itinerary as soon as possible.

Thank you,  
{{ config('app.name') }}
@endcomponent