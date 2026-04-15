<?php

namespace App\Observers;

use App\Models\InternalBill;
use App\Models\User;
use Illuminate\Support\Str;

class InternalBillObserver
{

    /**
     * Billing users.
     *
     * @var null|array
     */
    protected ?array $billingUsers = null;

    /**
     * Handle the InternalBill "creating" event.
     *
     * @param InternalBill $bill
     * @return void
     */
    public function creating(InternalBill $bill): void
    {
        $this->generateInternalId($bill);
        $this->assignUserEquitably($bill);
        $bill->status = 'pending';

        if (empty($bill->tracking_id)) {
            $bill->tracking_id = Str::orderedUuid();
        }
    }

    /**
     * Generate internal ID for the bill.
     *
     * @param InternalBill $bill
     * @return void
     */
    private function generateInternalId(InternalBill $bill): void
    {
        $latest = InternalBill::query()
            ->whereNotNull('internal_id')
            ->orderByDesc('created_at')
            ->value('internal_id');

        if ($latest && preg_match('/I-(\d+)/', $latest, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        $bill->internal_id = 'I-' . str_pad($nextNumber, 7, '0', STR_PAD_LEFT);
    }

    /**
     * Assign users equitably in round-robin fashion.
     *
     * @param InternalBill $bill
     * @return void
     */
    private function assignUserEquitably(InternalBill $bill): void
    {
        $userIds = $this->getBillingUserIds();

        if (empty($userIds)) {
            return;
        }

        $lastAssignedUserId = InternalBill::query()
            ->whereNotNull('assigned_user_id')
            ->latest()
            ->value('assigned_user_id');

        $nextUserId = $this->getNextUserId($userIds, $lastAssignedUserId);
        $bill->assigned_user_id = $nextUserId;
    }

    /**
     * Get cached billing user IDs.
     *
     * @return array
     */
    private function getBillingUserIds(): array
    {
        if ($this->billingUsers === null) {
            $this->billingUsers = User::whereHas('roles', function ($query) {
                $query->where('name', 'billing.internal');
            })
                ->orderBy('id')
                ->pluck('id')
                ->toArray();
        }

        return $this->billingUsers;
    }

    /**
     * Get next user ID using round-robin algorithm.
     *
     * @param array $userIds
     * @param string|null $lastAssignedUserId
     * @return string
     */
    private function getNextUserId(array $userIds, ?string $lastAssignedUserId): string
    {
        if (!$lastAssignedUserId) {
            return $userIds[0];
        }

        $lastIndex = array_search($lastAssignedUserId, $userIds);

        if ($lastIndex === false || $lastIndex === count($userIds) - 1) {
            return $userIds[0];
        }

        return $userIds[$lastIndex + 1];
    }
}
