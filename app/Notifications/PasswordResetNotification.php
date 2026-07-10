<?php

namespace App\Notifications;

use App\Mail\PasswordResetMail;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use InvalidArgumentException;

class PasswordResetNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): Mailable
    {
        $user = $this->user($notifiable);

        return (new PasswordResetMail(
            resetUrl: $this->resetUrl($user),
            name: $user->name,
        ))->to($user->email);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $user = $this->user($notifiable);

        return [
            'email' => $user->email,
        ];
    }

    private function resetUrl(User $notifiable): string
    {
        return URL::route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }

    private function user(object $notifiable): User
    {
        if (! $notifiable instanceof User) {
            throw new InvalidArgumentException('Password reset notifications can only be sent to users.');
        }

        return $notifiable;
    }
}
