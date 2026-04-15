<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\OneSignal\OneSignalChannel;
use NotificationChannels\OneSignal\OneSignalMessage;

class ResetPassword extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * Reset token.
     *
     * @var string
     */
    protected string $token;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $token)
    {
        $this->onQueue('notifications');
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return array_filter([
            config('services.onesignal.notifications.enabled') ? OneSignalChannel::class : null,
        ]);
    }

    /**
     * Get the OneSignal representation of the notification.
     *
     * @param User $notifiable
     * @return OneSignalMessage
     */
    public function toOneSignal(User $notifiable): OneSignalMessage
    {
        return OneSignalMessage::create()
            ->setTemplate(config('services.onesignal.notifications.templates.forgot_password'))
            ->setParameter('include_unsubscribed', true)
            ->setParameter('custom_data', [
                'name' => $notifiable->name,
                'url' => config('app.frontend_url') . "/reset-password/{$this->token}?email={$notifiable->email}"
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
