<?php

namespace App\Services;

use App\Jobs\ProcessBillReturns;
use App\Models\Area;
use App\Models\Bill;
use App\Models\BillReturn;
use App\Models\Client;
use App\Models\Status;
use App\Models\User;
use App\Support\Data\Data;
use App\Support\Transaction\TransactionContext;
use App\Support\Transaction\TransactionFactory;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillWorkflowService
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
        $this->workflows = Data::get('statuses', 'regular.types');
    }

    /**
     * Initialize the workflow for a Bill.
     *
     * @param Bill $bill
     * @return void
     * @throws Exception
     */
    public function start(Bill $bill): void
    {
        $type = $bill->type;

        if (!isset($this->workflows[$type])) {
            throw new Exception("Unknown workflow type: {$type}");
        }

        // Remove previous statuses to start fresh (optional)
        $bill->areaStatuses()->delete();

        $workflow = $this->workflows[$type];

        // If the bill is not a draft, skip the first step (pending.promotion)
        $firstStep = $bill->is_draft ? $workflow[0] : $workflow[1];
        [$statusCode, $areaCode] = explode('.', $firstStep);

        $area = Area::where('code', $areaCode)->firstOrFail();
        $status = Status::where('code', $statusCode)->firstOrFail();

        $bill->areaStatuses()->create([
            'area_id' => $area->id,
            'status_id' => $status->id,
            'is_active' => true,
            'started_at' => now(),
            'assigned_user_id' => null,
        ]);
    }

    /**
     * Advance all active areas for the given Bill.
     * Each active area advances its own status independently.
     *
     * @param Bill $bill
     * @param string $userId
     * @return void
     * @throws Exception
     */
    public function advance(Bill $bill, string $userId): void
    {
        DB::transaction(function () use ($bill, $userId) {

            // Load user with roles and areas
            $user = User::with('roles.areas')->findOrFail($userId);
            $userAreaCodes = $user->roles->flatMap->areas->pluck('code')->unique()->toArray();

            $activeStatuses = $bill->areaStatuses()
                ->where('is_active', true)
                ->with(['area', 'status'])
                ->whereHas('area', function (Builder $query) use ($userAreaCodes) {
                    $query->whereIn('code', $userAreaCodes);
                })->get();

            if ($activeStatuses->isEmpty()) {
                throw new Exception("No active statuses to advance for Bill ID {$bill->id}");
            }

            $workflow = $this->workflows[$bill->type] ?? null;
            if (! $workflow) {
                throw new Exception("Workflow not defined for bill type '{$bill->type}'");
            }

            // Keep track of which area was last assigned to the user
            $areaAssignedUsers = [];

            foreach ($activeStatuses as $currentStatus) {
                $area = $currentStatus->area;
                $status = $currentStatus->status;

                // Skip areas not in user's allowed areas
                if (! in_array($area->code, $userAreaCodes, true)) {
                    continue;
                }

                $currentStep = implode('.', [$status->code, $area->code]);
                $currentIndex = array_search($currentStep, $workflow);

                if ($currentIndex === false) {
                    throw new Exception("Current step '{$currentStep}' not found in workflow");
                }

                // Mark current status as inactive, completed
                $currentStatus->update([
                    'is_active' => false,
                    'ended_at' => now(),
                    'completed_by' => $userId,
                ]);

                $areaAssignedUsers[$area->code] = $userId;

                $nextIndex = $currentIndex + 1;

                // Special branching for 'full' workflow after approved.verification
                if (
                    $bill->type === 'full' &&
                    $workflow[$currentIndex] === 'in_progress.verification' &&
                    $area->code === 'verification'
                ) {
                    $this->activateParallelAreas($bill, ['billing', 'operation']);
                    continue;
                }

                // Activate next step if it exists
                if (isset($workflow[$nextIndex])) {
                    [$nextStatusCode, $nextAreaCode] = explode('.', $workflow[$nextIndex]);
                    $nextArea = Area::where('code', $nextAreaCode)->firstOrFail();
                    $nextStatus = Status::where('code', $nextStatusCode)->firstOrFail();

                    // Avoid duplicates (might already exist if parallel areas)
                    $exists = $bill->areaStatuses()
                        ->where('area_id', $nextArea->id)
                        ->where('status_id', $nextStatus->id)
                        ->exists();

                    if (! $exists) {
                        $bill->areaStatuses()->create([
                            'area_id' => $nextArea->id,
                            'status_id' => $nextStatus->id,
                            'is_active' => true,
                            'started_at' => now(),
                            'assigned_user_id' => $areaAssignedUsers[$nextAreaCode] ?? null,
                        ]);
                    }
                }
            }
        });
    }

    /**
     * Activate parallel areas.
     *
     * @throws Exception
     */
    protected function activateParallelAreas(Bill $bill, array $areaCodes): void
    {
        $context = new TransactionContext(Str::orderedUuid());

        $totalCommissions = array_sum(array_column($bill->commissions ?? [], 'amount'));
        $netAmount = $bill->total - $totalCommissions;
        $baseAmount = $bill->total;

        if ($netAmount > 0) {
            $this->depositNetAmountToClient($bill, $netAmount, $baseAmount, $context);
        }

        $commissions = $bill->commissions ?? [];
        foreach ($commissions as $commission) {
            $this->createCommissionTransaction($commission, $bill, $context);
        }


        $returns = $bill->returns()->where('status', 'pending')->get();
        if ($returns->isNotEmpty()) {
            $this->queueReturnsProcessing($bill, $returns, $context);
        }

        foreach ($areaCodes as $code) {
            $area = Area::where('code', $code)->firstOrFail();

            $exists = $bill->areaStatuses()
                ->where('area_id', $area->id)
                ->where('is_active', true)
                ->exists();

            if (! $exists) {
                $bill->areaStatuses()->create([
                    'area_id' => $area->id,
                    'status_id' => Status::firstWhere('code', 'received')?->id,
                    'is_active' => true,
                    'started_at' => now(),
                    'assigned_user_id' => null,
                ]);
            }
        }
    }

    /**
     * Create a transaction for a commission.
     *
     * @param array $commission
     * @param Bill $bill
     * @param TransactionContext $context
     * @return void
     */
    protected function createCommissionTransaction(array $commission, Bill $bill, TransactionContext $context): void
    {
        DB::transaction(function () use ($commission, $bill, $context) {

            $sellerId = $commission['seller_id'];
            $amount = $commission['amount'];
            $baseAmount = $commission['calculated_on'];

            $user = User::find($sellerId);
            if (!$user) {
                throw new Exception("Seller not found with ID: {$sellerId}");
            }

            $client = Client::where('user_id', $user->id)->first();
            if (!$client) {
                throw new Exception("Client not found for user ID: {$user->id}");
            }

            $account = $client->accounts()->first();
            if (!$account) {
                throw new Exception("No account found for client ID: {$client->id}");
            }

            $transactionData = [
                'to_account_id' => $account->id,
                'amount' => $amount,
                'base_amount' => $baseAmount,
                'description' => "Comisión por solicitud #{$bill->internal_id}",
                'is_commission' => true,
                'commission_type' => $commission['type'],
                'commission_base' => $commission['base'],
                'commission_value' => $commission['value'],
            ];

            TransactionFactory::make('deposit', $transactionData, $context, true);
        });
    }

    /**
     * Deposit net amount to client's account.
     *
     * @param Bill $bill
     * @param float $netAmount
     * @param float $baseAmount
     * @param TransactionContext $context
     * @return void
     * @throws Exception
     */
    protected function depositNetAmountToClient(Bill $bill, float $netAmount, float $baseAmount, TransactionContext $context): void
    {
        DB::transaction(function () use ($bill, $netAmount, $baseAmount, $context) {

            // Verify bill has an associated client
            if (!$bill->client) {
                throw new Exception("Client not found for bill ID: {$bill->id}");
            }

            // Get a client's first account
            $account = $bill->client->accounts()->first();
            if (!$account) {
                throw new Exception("No account found for client ID: {$bill->client->id}");
            }

            // Create net amount deposit transaction
            $transactionData = [
                'to_account_id' => $account->id,
                'amount' => $netAmount,
                'base_amount' => $baseAmount,
                'description' => "Solicitud #{$bill->internal_id}",
                'is_commission' => false,
            ];

            // Create transaction
            TransactionFactory::make('deposit', $transactionData, $context, true);
        });
    }

    /**
     * Queue returns.
     *
     * @param Bill $bill
     * @param Collection $returns
     * @param TransactionContext $context
     * @return void
     */
    protected function queueReturnsProcessing(Bill $bill, Collection $returns, TransactionContext $context): void
    {
        $returnsData = $returns->map(function (BillReturn $return) {
            return $return->toArray();
        })->toArray();

        ProcessBillReturns::dispatch(
            $bill->id,
            $returnsData,
            $context->trackingId,
            auth()->id()
        )->onQueue('returns');

        $bill->returns()->where('status', 'pending')->update([
            'status' => 'queued',
            'queued_at' => now(),
        ]);
    }

    /**
     * Cancel the bill at a specific area/status.
     *
     * @param Bill $bill
     * @param int $areaId
     * @param string $reason
     * @param string|null $userId
     * @return void
     * @throws Exception
     */
    public function cancel(Bill $bill, int $areaId, string $reason, ?string $userId = null): void
    {
        $status = $bill->areaStatuses()
            ->where('area_id', $areaId)
            ->where('is_active', true)
            ->first();

        if (!$status) {
            throw new Exception("No active status found for area ID {$areaId} to cancel");
        }

        $status->update([
            'status_id' => Status::firstWhere('code', 'canceled')?->id,
            'is_active' => false,
            'ended_at' => now(),
            'completed_by' => $userId,
        ]);

        // TODO: Log cancellation reason in history or related table
    }

    /**
     * Check if bill can be advanced in an area.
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
}
