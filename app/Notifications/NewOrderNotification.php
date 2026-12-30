<?php

namespace App\Notifications;

use App\Mail\NewOrderMail;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): NewOrderMail
    {
        return (new NewOrderMail(order: $this->order))->to($notifiable->email);
    }
}
