<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\OneSignal\OneSignalChannel;
use NotificationChannels\OneSignal\OneSignalMessage;

class NewUser extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * User password.
     *
     * @var string
     */
    protected string $password;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $password)
    {
        $this->onQueue('notifications');
        $this->password = $password;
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
            ->setTemplate(config('services.onesignal.notifications.templates.new_user'))
            ->setParameter('include_unsubscribed', true)
            ->setParameter('custom_data', [
                'name' => $notifiable->name,
                'password' => $this->password,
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
