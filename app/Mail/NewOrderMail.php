<?php

namespace App\Mail;

use App\Models\CompanyMeta;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        $companyName = CompanyMeta::getValue('name', config('app.name'));

        return new Envelope(
            subject: "Nuevo pedido #{$this->order->id} — {$companyName}",
        );
    }

    public function content(): Content
    {
        $this->order->loadMissing('items');

        return new Content(
            view: 'emails.new-order',
            with: [
                'companyName' => CompanyMeta::getValue('name', config('app.name')),
                'logoUrl' => CompanyMeta::getValue('logo') ?: url('/images/logos/logo-color.png'),
                'order' => $this->order,
                'ordersUrl' => route('orders.index'),
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
