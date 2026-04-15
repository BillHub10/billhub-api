<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\InternalBillRequest;
use App\Models\Area;
use App\Models\InternalBillRequestAreaStatus;
use App\Models\Status;
use App\Models\User;
use App\Support\Data\Data;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Exception;
use Illuminate\Support\Facades\Log;

class InternalBillRequestWorkflowService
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
        $this->workflows = Data::get('statuses', 'internal_bill_request.types');
    }

    /**
     * Initialize the workflow and return the starting area code.
     *
     * Debug version with logs.
     *
     * Rules:
     * - Workflow starts at index 0.
     * - If creator has any *.staff role → self assign.
     * - Otherwise → assign lowest workload user of first area.
     *
     * @param InternalBillRequest $request
     * @param string $userId
     * @return string
     * @throws Exception
     */
    public function start(InternalBillRequest $request, string $userId): string
    {
        $type = $request->type;

        if (!isset($this->workflows[$type])) {
            throw new Exception("Unknown workflow type: {$type}");
        }

        DB::transaction(function () use ($request, $userId, $type, &$areaCode) {

            Log::info('IBR START WORKFLOW', [
                'request_id' => $request->id,
                'type' => $type,
                'creator_id' => $userId,
            ]);

            $request->areaStatuses()->delete();

            $workflow = $this->workflows[$type];

            Log::info('IBR WORKFLOW STEPS', [
                'workflow' => $workflow,
            ]);

            $user = User::findOrFail($userId);

            $startIndex = $this->resolveStartIndex($request, $user, $workflow);

            $startStep = $workflow[$startIndex];

            [$statusCode, $areaCode] = explode('.', $startStep);

            Log::info('IBR START STEP', [
                'step' => $startStep,
                'status_code' => $statusCode,
                'area_code' => $areaCode,
            ]);

            $area = Area::where('code', $areaCode)->firstOrFail();
            $status = Status::where('code', $statusCode)->firstOrFail();

            $roles = $user->getRoleNames();

            Log::info('IBR USER ROLES', [
                'user_id' => $user->id,
                'roles' => $roles,
            ]);

            $isStaffUser = $roles->contains(fn ($role) => str_ends_with($role, '.staff'));

            Log::info('IBR IS STAFF?', [
                'user_id' => $user->id,
                'is_staff' => $isStaffUser,
            ]);

            if ($isStaffUser) {

                $assignedUserId = $user->id;

                Log::info('IBR ASSIGNMENT', [
                    'mode' => 'SELF ASSIGN (staff creator)',
                    'assigned_user_id' => $assignedUserId,
                ]);

            } else {

                $balancedUser = $this->findAssignableUserForArea($area, $request);

                $assignedUserId = $balancedUser->id;

                Log::info('IBR ASSIGNMENT', [
                    'mode' => 'BALANCED',
                    'assigned_user_id' => $assignedUserId,
                    'area' => $area->code,
                ]);
            }

            $request->areaStatuses()->create([
                'area_id' => $area->id,
                'status_id' => $status->id,
                'is_active' => true,
                'started_at' => now(),
                'assigned_user_id' => $assignedUserId,
            ]);

            Log::info('IBR AREA STATUS CREATED', [
                'request_id' => $request->id,
                'area' => $area->code,
                'status' => $status->code,
                'assigned_user_id' => $assignedUserId,
            ]);

        });

        return $areaCode;
    }

    /**
     * Advance workflow to next step(s).
     *
     * Rules:
     * - User can advance only statuses from their areas.
     * - If next step is SAME area → keep assigned_user_id.
     * - If next step is DIFFERENT area → balance assignment.
     * - Auto-skip statuses with code "approved".
     *
     * @param InternalBillRequest $request
     * @param string $userId
     * @return void
     * @throws Exception
     */
    public function advance(InternalBillRequest $request, string $userId): bool
    {
        return DB::transaction(function () use ($request, $userId) {

            $didAdvance = false;

            $user = User::findOrFail($userId);

            $activeStatuses = $request->areaStatuses()
                ->where('is_active', true)
                ->with(['area', 'status'])
                ->lockForUpdate()
                ->get();

            Log::info('DEBUG ADVANCE', [
                'user_roles' => $user->getRoleNames(),
                'derived_areas' => $user->getRoleNames()
                    ->map(fn ($role) => explode('.', $role)[0])
                    ->unique()
                    ->toArray(),
                'active_statuses' => $activeStatuses
                    ->map(fn ($s) => $s->area->code),
            ]);

            // 🔥 filtrar solo áreas del usuario
            $activeStatuses = $activeStatuses->filter(
                fn ($status) => $this->userHasArea($user, $status->area->code)
            );

            if ($activeStatuses->isEmpty()) {
                Log::info('IBR ADVANCE SKIPPED', [
                    'request_id' => $request->id,
                    'user_id' => $userId,
                    'reason' => 'No matching active areas for user',
                ]);

                return false;
            }

            $workflow = $this->workflows[$request->type] ?? null;

            if (!$workflow) {
                throw new Exception("Workflow not defined for request type '{$request->type}'");
            }

            foreach ($activeStatuses as $currentStatus) {

                $area = $currentStatus->area;
                $status = $currentStatus->status;

                $currentStep = "{$status->code}.{$area->code}";
                $currentIndex = array_search($currentStep, $workflow, true);

                if ($currentIndex === false) {
                    throw new Exception("Current step '{$currentStep}' not found in workflow");
                }

                // 🔥 cerrar status actual
                $currentStatus->update([
                    'is_active' => false,
                    'ended_at' => now(),
                    'completed_by' => $userId,
                ]);

                $didAdvance = true;

                $nextIndex = $currentIndex + 1;

                // 🔥 avanzar workflow (puede saltar varios)
                while (isset($workflow[$nextIndex])) {

                    [$nextStatusCode, $nextAreaCode] = explode('.', $workflow[$nextIndex]);

                    $nextArea = Area::where('code', $nextAreaCode)->first();
                    $nextStatus = Status::where('code', $nextStatusCode)->first();

                    if (!$nextArea || !$nextStatus) {
                        throw new Exception("Next step not found: {$workflow[$nextIndex]}");
                    }

                    // 🔥 evitar duplicados activos
                    $exists = $request->areaStatuses()
                        ->where('area_id', $nextArea->id)
                        ->where('status_id', $nextStatus->id)
                        ->whereNull('ended_at')
                        ->exists();

                    if (!$exists) {

                        // 🔥 mantener asignación si es misma área
                        if ($nextArea->id === $area->id) {
                            $nextAssignedUserId = $currentStatus->assigned_user_id;
                        } else {
                            $nextAssignedUserId = $this->findAssignableUserForArea($nextArea)->id;
                        }

                        $newStatus = $request->areaStatuses()->create([
                            'area_id' => $nextArea->id,
                            'status_id' => $nextStatus->id,
                            'is_active' => true,
                            'started_at' => now(),
                            'assigned_user_id' => $nextAssignedUserId,
                        ]);

                        $didAdvance = true;

                        // 🔥 auto-skip approved
                        if ($nextStatus->code === 'approved') {
                            $newStatus->update([
                                'is_active' => false,
                                'ended_at' => now(),
                                'completed_by' => $userId,
                            ]);

                            $nextIndex++;
                            continue;
                        }

                        break;
                    }

                    $nextIndex++;
                }
            }

            return $didAdvance;
        });
    }

    public function autoAdvance(InternalBillRequest $request): void
    {
        while (true) {
            $active = $request->areaStatuses()
                ->where('is_active', true)
                ->with('area')
                ->first();

            if (!$active) {
                return;
            }

            $user = $this->findAssignableUserForArea($active->area);

            $advanced = $this->advance($request, $user->id);

            if (!$advanced) {
                break;
            }
        }
    }

    public function completeVerification(InternalBillRequest $request, string $userId): void
    {
        DB::transaction(function () use ($request, $userId) {

            $current = $request->areaStatuses()
                ->where('is_active', true)
                ->whereHas('area', fn ($q) => $q->where('code', 'verification'))
                ->whereHas('status', fn ($q) => $q->where('code', 'in_progress'))
                ->firstOrFail();

            $current->update([
                'is_active' => false,
                'ended_at' => now(),
                'completed_by' => $userId,
            ]);

            $completed = Status::where('code', 'completed')->first();

            $request->areaStatuses()->create([
                'area_id' => $current->area_id,
                'status_id' => $completed->id,
                'is_active' => true,
                'started_at' => now(),
                'assigned_user_id' => $current->assigned_user_id,
            ]);

            $this->startBilling($request);
        });
    }

    protected function startBilling(InternalBillRequest $request): void
    {
        $billingArea = Area::where('code', 'billing')->first();
        $inProgress = Status::where('code', 'in_progress')->first();

        $exists = $request->areaStatuses()
            ->where('area_id', $billingArea->id)
            ->where('status_id', $inProgress->id)
            ->whereNull('ended_at')
            ->exists();

        if ($exists) {
            return;
        }

        $user = $this->findAssignableUserForArea($billingArea);

        $request->areaStatuses()->create([
            'area_id' => $billingArea->id,
            'status_id' => $inProgress->id,
            'is_active' => true,
            'started_at' => now(),
            'assigned_user_id' => $user->id,
        ]);
    }

    public function approveVerification(InternalBillRequest $request, string $userId): void
    {
        DB::transaction(function () use ($request, $userId) {

            $current = $request->areaStatuses()
                ->where('is_active', true)
                ->whereHas('area', fn ($q) => $q->where('code', 'verification'))
                ->whereHas('status', fn ($q) => $q->where('code', 'completed'))
                ->firstOrFail();

            $current->update([
                'is_active' => false,
                'ended_at' => now(),
                'completed_by' => $userId,
            ]);

            $approved = Status::where('code', 'approved')->first();

            $request->areaStatuses()->create([
                'area_id' => $current->area_id,
                'status_id' => $approved->id,
                'is_active' => true,
                'started_at' => now(),
                'assigned_user_id' => $current->assigned_user_id,
            ]);

            $this->tryCompleteRequest($request);
        });
    }

    protected function tryCompleteRequest(InternalBillRequest $request): void
    {
        $verificationApproved = $request->areaStatuses()
            ->whereHas('area', fn ($q) => $q->where('code', 'verification'))
            ->whereHas('status', fn ($q) => $q->where('code', 'approved'))
            ->exists();

        $billingCompleted = $request->areaStatuses()
            ->whereHas('area', fn ($q) => $q->where('code', 'billing'))
            ->whereHas('status', fn ($q) => $q->where('code', 'completed'))
            ->exists();

        if ($verificationApproved && $billingCompleted) {
            $request->update([
                'status' => 'completed',
            ]);
        }
    }

    protected function userHasArea(User $user, string $areaCode): bool
    {
        return $user->getRoleNames()
            ->contains(fn ($role) => str_starts_with($role, "{$areaCode}."));
    }

    /**
     * Check if request can be advanced in an area.
     *
     * @param Bill $bill
     * @param int $areaId
     * @return bool
     */
    public function canAdvance(Bill $bill, int $areaId): bool
    {
        $status = $bill->areaStatuses()
            ->where('area_id', $areaId)
            ->where('is_active', true)
            ->first();

        return $status !== null;
    }

    /**
     * Index.
     *
     * @param InternalBillRequest $request
     * @param User $user
     * @param array $workflow
     * @return int
     */
    protected function resolveStartIndex(InternalBillRequest $request, User $user, array $workflow): int
    {
        $userAreaCodes = $user->getRoleNames()
            ->map(fn ($role) => explode('.', $role)[0])
            ->unique()
            ->toArray();

        foreach ($workflow as $index => $step) {
            [$statusCode, $areaCode] = explode('.', $step);

            if (
                $statusCode === 'pending' &&
                in_array($areaCode, $userAreaCodes, true)
            ) {
                return $index;
            }
        }

        return 0;
    }

    /**
     * Find a staff user with the lowest workload for a given area.
     *
     * @param Area $area
     * @return User
     * @throws Exception
     */
    protected function findAssignableUserForArea(Area $area): User
    {
        $staffRoleName = "{$area->code}.staff";

        $users = User::whereHas('roles', function (Builder $query) use ($staffRoleName) {
            $query->where('name', $staffRoleName);
        })->get();

        if ($users->isEmpty()) {
            throw new Exception("No staff users found for area '{$area->code}' (role: {$staffRoleName})");
        }

        return $this->assignLowestLoadUser($users, $area);
    }

    /**
     * Assign the user with the lowest active workload for an area.
     *
     * @param Collection<int, User> $users
     * @param Area $area
     * @return User
     */
    protected function assignLowestLoadUser(Collection $users, Area $area): User
    {
        $activeCounts = InternalBillRequestAreaStatus::select(
            'assigned_user_id',
            DB::raw('COUNT(*) as total')
        )
            ->where('area_id', $area->id)
            ->where('is_active', true)
            ->whereIn('assigned_user_id', $users->pluck('id'))
            ->groupBy('assigned_user_id')
            ->pluck('total', 'assigned_user_id');

        $users->each(function ($user) use ($activeCounts) {
            $user->active_count = $activeCounts[$user->id] ?? 0;
        });

        return $users->sortBy('active_count')->first();
    }
}
