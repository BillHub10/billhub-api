<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\OneSignal\OneSignalChannel;
use NotificationChannels\OneSignal\OneSignalMessage;

class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        $this->onQueue('notifications');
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
     * @param Invitation $notifiable
     * @return OneSignalMessage
     */
    public function toOneSignal(Invitation $notifiable): OneSignalMessage
    {
        return OneSignalMessage::create()
            ->setTemplate(config('services.onesignal.notifications.templates.invitation'))
            ->setParameter('include_unsubscribed', true)
            ->setParameter('custom_data', [
                'name' => $notifiable->name,
                'url' => config('app.frontend_url')."/auth/register?token={$notifiable->token}&email={$notifiable->email}",
            ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Completar registro')
            ->greeting('¡Hola!')
            ->line('Para completar el proceso de registro, da click en el siguiente botón:')
            ->action(
                'Registrarme',
                config('app.frontend_url')."/auth/register?token={$notifiable->token}&email={$notifiable->email}"
            )
            ->salutation('');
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
