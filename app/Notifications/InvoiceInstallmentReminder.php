<?php

namespace App\Notifications;

use App\Models\InvoiceInstallment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvoiceInstallmentReminder extends Notification
{
    use Queueable;

    public function __construct(private readonly InvoiceInstallment $installment) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->installment->loadMissing('invoice.booking.quotation.inquiry.customer');
        $invoice = $this->installment->invoice;
        $booking = $invoice?->booking;
        $overdue = $this->installment->due_date?->lt(today()) ?? false;

        return (new MailMessage)
            ->subject($overdue ? 'Overdue invoice installment reminder' : 'Invoice installment due reminder')
            ->markdown('emails.invoices.installment-reminder', [
                'invoiceNumber' => $invoice?->invoice_number ?? '-',
                'bookingNumber' => $booking?->booking_number ?? '-',
                'installmentNumber' => $this->installment->installment_number,
                'dueDate' => $this->installment->due_date?->format('Y-m-d') ?? '-',
                'outstanding' => 'Rp '.number_format($this->installment->balanceIdr(), 0, ',', '.'),
                'invoiceUrl' => $invoice ? route('invoices.show', $invoice) : route('invoices.index'),
                'overdue' => $overdue,
            ]);
    }
}
