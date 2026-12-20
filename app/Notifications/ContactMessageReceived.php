<?php

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the shop's contact email when someone writes through the contact form. */
class ContactMessageReceived extends Notification
{
    public function __construct(private ContactMessage $contactMessage) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->contactMessage;

        return (new MailMessage)
            ->subject('Contact form: '.($m->topic ?: 'message').' — '.$m->name)
            ->replyTo($m->email, $m->name)
            ->line('From: '.$m->name.' <'.$m->email.'>')
            ->line('Topic: '.($m->topic ?: '—'))
            ->line('Page: '.($m->page_code ?: '—').' · '.($m->locale ?: 'en'))
            ->line($m->message);
    }
}
