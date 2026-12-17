<x-mail::message>
# {{ ui_phrase('Invoice installment reminder') }}

{{ $overdue ? ui_phrase('An invoice installment is overdue. Please follow up with the customer.') : ui_phrase('An invoice installment is due. Please follow up with the customer.') }}

**{{ ui_phrase('Invoice') }}:** {{ $invoiceNumber }}  
**{{ ui_phrase('Booking') }}:** {{ $bookingNumber }}  
**{{ ui_phrase('Installment') }}:** {{ $installmentNumber }}  
**{{ ui_phrase('Due Date') }}:** {{ $dueDate }}  
**{{ ui_phrase('Outstanding') }}:** {{ $outstanding }}

<x-mail::button :url="$invoiceUrl">
{{ ui_phrase('Open Invoice') }}
</x-mail::button>

{{ ui_phrase('Regards') }},<br>
{{ config('app.name') }}
</x-mail::message>
