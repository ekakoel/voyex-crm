@component('mail::message')
# Inquiry Deadline Reminder

Hello {{ $userName }},

The deadline for this inquiry is **{{ $deadlineLabel }}**. Please review it and record the next action.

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

Thank you,  
{{ config('app.name') }}
@endcomponent
