<?php

namespace App\Services;

use App\Models\Area;
use App\Models\InternalBill;
use App\Models\Status;
use App\Support\Data\Data;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InternalBillWorkflowService
{
    /**
     * Workflows config.
     *
     * @var array<string, array<int, string>>
     */
    protected array $workflows;

    /**
     * Constructor.
     */
    public function __construct()
    {
        $this->workflows = Data::get('statuses', 'internal.types');
    }

    /**
     * Initialize the workflow for an InternalBill.
     *
     * @param InternalBill $internalBill
     * @return void
     * @throws Exception
     */
    public function start(InternalBill $internalBill): void
    {
        $type = $internalBill->type;

        if (!isset($this->workflows[$type])) {
            throw new Exception("Unknown workflow type: {$type}");
        }

        // Remove previous statuses to start fresh
        $internalBill->areaStatuses()->delete();

        $workflow = $this->workflows[$type];

        // Start with the first step: in_progress.operation
        $firstStep = $workflow[0];
        [$statusCode, $areaCode] = explode('.', $firstStep);

        $area = Area::where('code', $areaCode)->firstOrFail();
        $status = Status::where('code', $statusCode)->firstOrFail();

        $internalBill->areaStatuses()->create([
            'area_id' => $area->id,
            'status_id' => $status->id,
            'is_active' => true,
            'started_at' => now(),
            'assigned_user_id' => null,
        ]);
    }

    /**
     * Advance the workflow for the given InternalBill.
     * This follows a linear flow without parallel areas.
     *
     * @param InternalBill $internalBill
     * @param string $userId
     * @return void
     * @throws Exception
     */
    public function advance(InternalBill $internalBill, string $userId): void
    {
        DB::transaction(function () use ($internalBill, $userId) {

            // Load user with roles and areas
            $user = User::with('roles.areas')->findOrFail($userId);
            $userAreaCodes = $user->roles->flatMap->areas->pluck('code')->unique()->toArray();

            $activeStatus = $internalBill->areaStatuses()
                ->where('is_active', true)
                ->with(['area', 'status'])
                ->whereHas('area', function (Builder $query) use ($userAreaCodes) {
                    $query->whereIn('code', $userAreaCodes);
                })->first();

            if (!$activeStatus) {
                throw new Exception("No active status found to advance for InternalBill ID {$internalBill->id}");
            }

            $workflow = $this->workflows[$internalBill->type] ?? null;
            if (!$workflow) {
                throw new Exception("Workflow not defined for internal bill type '{$internalBill->type}'");
            }

            $area = $activeStatus->area;
            $status = $activeStatus->status;

            // Skip if area not in user's allowed areas
            if (!in_array($area->code, $userAreaCodes, true)) {
                throw new Exception("User not authorized to advance area: {$area->code}");
            }

            $currentStep = implode('.', [$status->code, $area->code]);
            $currentIndex = array_search($currentStep, $workflow);

            if ($currentIndex === false) {
                throw new Exception("Current step '{$currentStep}' not found in workflow");
            }

            // Validate required fields based on current area
            $this->validateAreaRequirements($internalBill, $area->code);

            // Mark current status as inactive, completed
            $activeStatus->update([
                'is_active' => false,
                'ended_at' => now(),
                'completed_by' => $userId,
            ]);

            $nextIndex = $currentIndex + 1;

            // Activate next step if it exists
            if (isset($workflow[$nextIndex])) {
                [$nextStatusCode, $nextAreaCode] = explode('.', $workflow[$nextIndex]);
                $nextArea = Area::where('code', $nextAreaCode)->firstOrFail();
                $nextStatus = Status::where('code', $nextStatusCode)->firstOrFail();

                $internalBill->areaStatuses()->create([
                    'area_id' => $nextArea->id,
                    'status_id' => $nextStatus->id,
                    'is_active' => true,
                    'started_at' => now(),
                    'assigned_user_id' => null,
                ]);

                // If we're moving from approved.operation to in_progress.verification,
                // or from approved.verification to in_progress.billing, advance automatically
                if (($currentStep === 'approved.operation' && $workflow[$nextIndex] === 'in_progress.verification') ||
                    ($currentStep === 'approved.verification' && $workflow[$nextIndex] === 'in_progress.billing')) {
                    // Recursive call to advance automatically to the next status
                    $this->advance($internalBill, $userId);
                }
            }
        });
    }

    /**
     * Validate required fields for the current area before advancing.
     *
     * @param InternalBill $internalBill
     * @param string $areaCode
     * @return void
     * @throws ValidationException
     */
    protected function validateAreaRequirements(InternalBill $internalBill, string $areaCode): void
    {
        $rules = [];
        $messages = [];

        switch ($areaCode) {
            case 'operation':
                $rules = [
                    'receiver_company_id' => 'required|exists:companies,id',
                    'amount' => 'required|numeric|min:0.01',
                ];
                break;

            case 'verification':
                $rules = [
                    'issuer_company_id' => 'required|exists:companies,id',
                    'payment_id' => 'required|exists:payments,id',
                ];
                break;

            case 'billing':
                $rules = [
                    'is_ready_for_billing' => 'required|boolean|accepted',
                ];
                break;
        }

        if (!empty($rules)) {
            $validator = Validator::make($internalBill->toArray(), $rules);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }
        }
    }

    /**
     * Cancel the internal bill at the current active status.
     *
     * @param InternalBill $internalBill
     * @param int $areaId
     * @param string $reason
     * @param string|null $userId
     * @return void
     * @throws Exception
     */
    public function cancel(InternalBill $internalBill, int $areaId, string $reason, ?string $userId = null): void
    {
        $status = $internalBill->areaStatuses()
            ->where('area_id', $areaId)
            ->where('is_active', true)
            ->first();

        if (!$status) {
            throw new Exception("No active status found for area ID {$areaId} to cancel");
        }

        $status->update([
            'status_id' => Status::firstWhere('code', 'cancelled')?->id,
            'is_active' => false,
            'ended_at' => now(),
            'completed_by' => $userId,
        ]);
    }

    /**
     * Check if internal bill can be advanced in the current area.
     *
     * @param InternalBill $internalBill
     * @param int $areaId
     * @return bool
     */
    public function canAdvance(InternalBill $internalBill, int $areaId): bool
    {
        $status = $internalBill->areaStatuses()
            ->where('area_id', $areaId)
            ->where('is_active', true)
            ->first();

        return $status !== null;
    }

    /**
     * Get the current active status for an internal bill.
     *
     * @param InternalBill $internalBill
     * @return mixed
     */
    public function getCurrentStatus(InternalBill $internalBill): mixed
    {
        return $internalBill->areaStatuses()
            ->where('is_active', true)
            ->with(['area', 'status'])
            ->first();
    }
}
