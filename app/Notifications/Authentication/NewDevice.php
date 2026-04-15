<?php

namespace App\Notifications\Authentication;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\OneSignal\OneSignalMessage;
use Rappasoft\LaravelAuthenticationLog\Models\AuthenticationLog;

class NewDevice extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * Authentication log model.
     *
     * @var AuthenticationLog
     */
    public AuthenticationLog $authenticationLog;

    /**
     * Create a new notification instance.
     *
     * @param AuthenticationLog $authenticationLog
     */
    public function __construct(AuthenticationLog $authenticationLog)
    {
        $this->onQueue('notifications');
        $this->authenticationLog = $authenticationLog;
    }

    /**
     * Get the notification channels.
     *
     * @param $notifiable
     * @return mixed
     */
    public function via($notifiable): mixed
    {
        return $notifiable->notifyAuthenticationLogVia();
    }

    /**
     * Determine if the notification should be sent.
     *
     * @param object $notifiable
     * @param mixed $channel
     * @return bool
     */
    public function shouldSend(object $notifiable, mixed $channel): bool
    {
        return config('mail.notifications.enabled') &&
            config('authentication-log.notifications.new-device.enabled') &&
            $notifiable->new_device_notification;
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
            ->setTemplate(config('services.onesignal.notifications.templates.new_device'))
            ->setParameter('custom_data', [
                'name' => $notifiable->name,
                'device' => $this->authenticationLog->browser,
            ]);
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject(__('Your account logged in from a new device.'))
            ->markdown('authentication-log::emails.new', [
                'account' => $notifiable,
                'time' => $this->authenticationLog->login_at,
                'ipAddress' => $this->authenticationLog->ip_address,
                'browser' => $this->authenticationLog->user_agent,
                'location' => $this->authenticationLog->location,
            ]);
    }

    /**
     * Get the database representation of the notification.
     *
     * @param $notifiable
     * @return array
     */
    public function toDatabase($notifiable): array
    {
        return $this->toArray($notifiable);
    }

    /**
     * Get the array representation of the notification.
     *
     * @param $notifiable
     * @return array
     */
    public function toArray($notifiable): array
    {
        return [
            'title' => __('New login'),
            'body' => __('Your account logged in from a new device.'),
            'link' => config('app.frontend_url')."/notifications",
            'meta' => [
                'account' => $notifiable,
                'time' => $this->authenticationLog->login_at,
                'ipAddress' => $this->authenticationLog->ip_address,
                'browser' => $this->authenticationLog->user_agent,
                'location' => $this->authenticationLog->location,
            ],
        ];
    }
}
