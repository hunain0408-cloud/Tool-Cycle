<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// One notification class for the whole site: shown in the app, and emailed when $email is true.
// People without an account (AnonymousNotifiable) only get the email.
class SiteNotification extends Notification
{
    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public bool $email = true,
    ) {}

    public function via(object $notifiable): array
    {
        if ($notifiable instanceof AnonymousNotifiable) {
            return ['mail'];
        }

        return $this->email ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $actionLabel = ($notifiable instanceof User && $notifiable->isAdmin())
            ? 'Open Admin Panel'
            : 'Open ToolCycle';

        return (new MailMessage)
            ->subject($this->title.' - ToolCycle')
            ->greeting('Hello '.($notifiable->name ?? 'there').',')
            ->line($this->message)
            ->action($actionLabel, $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url];
    }
}
