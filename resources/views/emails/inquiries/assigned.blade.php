@component('mail::message')
# Inquiry {{ $actionLabel }}

Hello {{ $userName }},

An inquiry has been **{{ $actionLabel }}** to you.

@component('mail::panel')
**Inquiry:** {{ $inquiryNumber }}  
**Customer:** {{ $customerName }}  
**Deadline:** {{ $deadline }}  
**Status:** {{ ucfirst((string) $status) }}  
**Priority:** {{ ucfirst((string) $priority) }}
@endcomponent

@if (!empty($inquiryUrl))
@component('mail::button', ['url' => $inquiryUrl])
Open Inquiry Detail
@endcomponent
@endif

Please review this inquiry as soon as possible.

Thank you,  
{{ config('app.name') }}
@endcomponent