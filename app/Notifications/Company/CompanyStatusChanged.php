<?php

namespace App\Notifications\Company;

use App\Models\Company;
use App\Models\CompanyStatusLog;
use Illuminate\Notifications\Notification;
use Illuminate\Bus\Queueable;
use App\Models\User;

class CompanyStatusChanged extends Notification
{
    use Queueable;

    /**
     * The company instance for which the status changed.
     *
     * @var Company
     */
    protected Company $company;

    /**
     * The reason for the status change.
     *
     * @var CompanyStatusLog
     */
    protected CompanyStatusLog $log;

    /**
     * Create a new notification instance.
     *
     * @param Company $company
     * @param CompanyStatusLog $log
     */
    public function __construct(Company $company, CompanyStatusLog $log)
    {
        $this->company = $company;
        $this->log = $log;
    }

    /**
     * Determine the delivery channels for the notification.
     *
     * @param User $notifiable
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification for database storage.
     *
     * @param User $notifiable
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'message' => __($this->log->reason, [
                'status' => __("custom.sat.{$this->log->blacklist}.statuses.{$this->log->blacklist_status}")
            ]),
            'data' => [
                'company_id'   => $this->company->id,
                'company_name' => $this->company->name,
                'old_status'   => $this->company->getOriginal('status'),
                'new_status'   => $this->company->getAttribute('status'),
            ],
        ];
    }
}
