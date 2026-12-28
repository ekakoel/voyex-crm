@component('mail::message')
# Unassigned Inquiries Need Attention

Hello {{ $userName }},

These active inquiries do not have an assignee and have a quotation deadline today or tomorrow. Please open one and start processing it; the system will assign it to you when you claim it.

@foreach ($items as $item)
@component('mail::panel')
**Inquiry:** {{ $item['number'] }}  
**Customer:** {{ $item['customer'] }}  
**Quotation Deadline:** {{ $item['deadline_label'] }} ({{ $item['deadline'] }})  
**Priority:** {{ $item['priority'] }}

[Open inquiry and claim it]({{ $item['url'] }})
@endcomponent
@endforeach

Thank you,  
{{ config('app.name') }}
@endcomponent
