<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// One notification class for the whole site: shown in the app, and emailed when $email is true.
// People without an account (AnonymousNotifiable) only get the email.
class SiteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public bool $email = true,
    ) {}

    // The in-app message is saved at once. The email is sent after the page has loaded, so nobody waits for it.
    public function viaConnections(): array
    {
        return ['database' => 'sync', 'mail' => 'deferred'];
    }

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
