<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Company\CompanyFilter;
use App\Http\Filters\API\V1\User\BuyerFilter;
use App\Http\Filters\API\V1\User\UserFilter;
use App\Http\Filters\API\V1\User\UserNotificationFilter;
use App\Http\Requests\API\V1\User\GetBuyerRequest;
use App\Http\Requests\API\V1\User\UpdateBuyerRequest;
use App\Http\Requests\API\V1\User\CreateRequest;
use App\Http\Requests\API\V1\User\DeleteRequest;
use App\Http\Requests\API\V1\User\DetachBuyerRequest;
use App\Http\Requests\API\V1\User\GetRequest;
use App\Http\Requests\API\V1\User\PasswordResetRequest;
use App\Http\Requests\API\V1\User\UpdateFieldRequest;
use App\Http\Requests\API\V1\User\UpdateRequest;
use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\Assignment\AssignmentResource;
use App\Http\Resources\API\V1\AuthenticationLog\AuthenticationLogResource;
use App\Http\Resources\API\V1\Client\ClientResource;
use App\Http\Resources\API\V1\Company\CompanyResource;
use App\Http\Resources\API\V1\HelpDesk\HelpDeskResource;
use App\Http\Resources\API\V1\Notification\NotificationResource;
use App\Http\Resources\API\V1\Relation\RelationResource;
use App\Http\Resources\API\V1\User\UserResource;
use App\Models\Company;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    /**
     * Validation rules.
     *
     * @var array[]
     */
    protected $rules = [
        'internal_id' => ['required', 'string', 'min:5', 'max:7'],
        'name' => ['required', 'max:255'],
        'lastname' => ['nullable', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'password' => ['required', 'max:255'],
        'mobile' => ['required', 'max:13'],
        'image' => ['required', 'image' ,'max:8192'],
        'is_active' => ['required', 'boolean'],
        'has_delivery_enabled' => ['required', 'boolean'],
        'timezone' => ['required', 'string'],
        'help_desk_id' => ['required', 'string', 'size:36', 'uuid', 'exists:help_desks,id'],
    ];

    /**
     * Get all users (paginated).
     *
     * @param UserFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(UserFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        if (! empty($request['query'])) {
            return UserResource::collection(User::search($request['query'])->query(function (Builder $query) use ($request) {
                return UserFilter::make($request)->apply($query)->with([
                    'assignments',
                    'client',
                    'helpDesks',
                    'roles'
                ]);
            })->paginate($filter->paginate()));
        }

        return UserResource::collection(
            User::with([
                'assignments',
                'client',
                'helpDesks',
                'roles'
            ])->filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Get user by ID.
     *
     * @param GetRequest $request
     * @return UserResource
     */
    public function get(GetRequest $request): UserResource
    {
        return new UserResource(User::with(['assignments', 'helpDesks', 'client', 'roles'])->find($request['id']));
    }

    /**
     * Creates a user.
     *
     * @param CreateRequest $request
     * @return UserResource
     */
    public function store(CreateRequest $request): UserResource
    {
        return DB::transaction(function () use ($request) {
            $password = Str::password(16, true, true, false, false);

            $user = User::create([
                ...$request->validated(),
                'password' => $password,
            ]);

            if ($request->user()->hasRole('leader')) {
                $user->helpDesks()->sync([
                    $request->user()->helpDesk?->id => ['role' => $request['role']]
                ]);
            }

            if ($request->user()->hasRole('promoter') && $request['role'] === 'associate') {
                $request->user()->assignRelationDownward(
                    $user,
                    $request->input('commission_type'),
                    $request->input('commission_value'),
                    $request->input('commission_base'),
                );
            }

            $user->syncRoles($request['role']);
            $user->load(['client', 'roles']);

            // $user->notify(new NewUser($password));

            return new UserResource($user);
        });
    }

    /**
     * Updates a user.
     *
     * @param UpdateRequest $request
     * @return UserResource
     */
    public function update(UpdateRequest $request): UserResource
    {
        return DB::transaction(function () use ($request) {
            $user = User::where('id', $request->id)->first();

            $user->update($request->validated());

            if (!empty($request['roles'])) {
                $user->syncRoles($request['roles']);
            }

            $currentUser = $request->user();
            if ($currentUser->hasRole('promoter') && $user->hasRole('associate')) {
                $relation = $currentUser->relationsAsSeller()
                    ->where('buyer_id', $user->id)
                    ->where('buyer_type', get_class($user))
                    ->first();

                $commissionType  = $request->commission_type;
                $commissionValue = $request->commission_value;
                $commissionBase  = $request->commission_base;

                if (!$relation) {
                    $currentUser->assignRelationDownward(
                        $user,
                        $commissionType,
                        $commissionValue,
                        $commissionBase
                    );
                } else {
                    $relation->update([
                        'commission_type'  => $commissionType,
                        'commission_value' => $commissionValue,
                        'commission_base'  => $commissionBase,
                    ]);
                }
            }

            $user->load(['roles']);

            return new UserResource($user);
        });
    }

    /**
     * Updates a single field
     *
     * @param UpdateFieldRequest $request
     * @param $id
     * @param $field
     * @return UserResource
     */
    public function updateField(UpdateFieldRequest $request, $id, $field): UserResource
    {
        $request->validate([
            $field => [
                ...$this->rules[$field],
                $field === 'email'
                    ? Rule::unique('users', 'email')->ignore($id)
                    : $this->rules[$field],
            ],
        ]);

        if ($field === 'image') {
            $path = $request->file($field)->storeAs(
                'profile',
                implode('.', [
                    $request->user()->id,
                    $request->file($field)->getClientOriginalExtension()
                ]));

            $user = User::find($id);

            $user->image = $path;
            $user->image_id = $user->image_id + 1;
            $user->save();

            return new UserResource($user);

        }

        $user = User::updateOrCreate([
            'id' => $request['id'],
        ], [
            $field => $request[$field],
        ]);

        return new UserResource($user);
    }

    /**
     * Deletes a user.
     *
     * @param DeleteRequest $request
     * @return Response
     */
    public function delete(DeleteRequest $request): Response
    {
        $user = User::find($request['id']);

        $user->delete();

        return response()->noContent();
    }

    /**
     * Get auth log.
     *
     * @param GetRequest $request
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function authLog(GetRequest $request, $id): AnonymousResourceCollection
    {
        return AuthenticationLogResource::collection(
            User::find($id)->authentications()->take(5)->get()
        );
    }

    /**
     * Associates.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function associates(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::find($id)->associates()->with(['client'])->paginate()
        );
    }

    /**
     * Promoters.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function promoters(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return UserResource::collection(
            User::find($id)->promoters()->with(['client'])->paginate()
        );
    }

    /**
     * Password reset.
     *
     * @param PasswordResetRequest $request
     * @param $id
     * @return JsonResponse
     * @throws ValidationException
     */
    public function passwordReset(PasswordResetRequest $request, $id): JsonResponse
    {
        $status = Password::sendResetLink(['email' => User::find($id)->email]);

        if ($status != Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['status' => __($status)]);
    }

    /**
     * User client.
     *
     * @param GetRequest $request
     * @param string $id
     * @return ClientResource
     */
    public function client(GetRequest $request, string $id): ClientResource
    {
        return new ClientResource(
            User::find($id)->client()->with(['accounts'])->get()
        );
    }

    /**
     * User's companies.
     *
     * @param CompanyFilter $filter
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function companies(CompanyFilter $filter, string $id): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $withBalance = $request->boolean('with_balance');

        if (! empty($request['query'])) {
            $collection = CompanyResource::collection(
                Company::search($request['query'])->query(function (Builder $query) use ($filter, $id) {
                    return $query
                        ->whereHas('users', fn ($q) => $q->where('users.id', $id))
                        ->where('status', 'approved')
                        ->filter($filter)
                        ->with([
                            'documents',
                            'documentRequest',
                            'latestOpinion',
                            'latestTaxSituationCertificate',
                            'client.accounts',
                        ]);
                })->paginate($filter->paginate())
            );
        } else {
            $builder = User::findOrFail($id)
                ->companies()
                ->filter($filter)
                ->with([
                    'documents',
                    'documentRequest',
                    'latestOpinion',
                    'latestTaxSituationCertificate',
                    'client.accounts',
                ]);

            $collection = CompanyResource::collection(
                $request->boolean('all')
                    ? $builder->get()
                    : $builder->paginate($filter->paginate())
            );
        }

        if ($withBalance) {
            $totalBalance = User::findOrFail($id)
                ->companies()
                ->filter($filter)
                ->with('client.accounts')
                ->get()
                ->pluck('client.accounts')
                ->flatten()
                ->sum('balance');

            $collection->additional([
                'total_balance' => $totalBalance,
            ]);
        }

        return $collection;
    }

    /**
     * Company incomes.
     *
     * @param CompanyFilter $filter
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function incomes(CompanyFilter $filter, string $id): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $start = $request->date('start');
        $end   = $request->date('end');
        $search = $request->input('query');

        if (! empty($search)) {
            $companies = Company::search($search)
                ->query(function ($query) use ($filter, $id, $start, $end) {
                    return $query
                        ->whereHas('users', fn ($q) => $q->where('users.id', $id))
                        ->where('status', 'approved')
                        ->filter($filter)
                        ->with(['accounts.incomes' => function ($query) use ($start, $end) {
                            if ($start) $query->whereDate('created_at', '>=', $start);
                            if ($end)   $query->whereDate('created_at', '<=', $end);
                        }]);
                })
                ->paginate($filter->paginate());
        } else {
            $companies = User::findOrFail($id)
                ->companies()
                ->where('status', 'approved')
                ->filter($filter)
                ->with(['accounts.incomes' => function ($query) use ($start, $end) {
                    if ($start) $query->whereDate('created_at', '>=', $start);
                    if ($end)   $query->whereDate('created_at', '<=', $end);
                }])
                ->paginate($filter->paginate());
        }

        $result = $companies->map(function ($company) {
            $transactions = $company->accounts->flatMap->incomes;

            $company->income = round($transactions->sum(fn($tx) => $tx->base_amount - $tx->amount), 2);

            return $company;
        });

        return CompanyResource::collection($result);
    }

    /**
     * Sync companies.
     *
     * @param Request $request
     * @param string $id
     * @return JsonResponse
     */
    public function syncCompanies(Request $request, string $id): JsonResponse
    {
        User::find($id)->companies()->sync($request['companies']);
        return $this->ok();
    }

    /**
     * User helpdesk.
     *
     * @param GetRequest $request
     * @param string $id
     * @return HelpDeskResource
     */
    public function helpDesk(GetRequest $request, string $id): HelpDeskResource
    {
        return new HelpDeskResource(
            User::find($id)->helpDesk()->get()
        );
    }

    /**
     * User help desk(s).
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection|HelpDeskResource
     */
    public function helpDesks(GetRequest $request, string $id): AnonymousResourceCollection|HelpDeskResource
    {
        $user = User::find($id);

        if ($user->hasRole(['leader', 'promoter'])) {
            return new HelpDeskResource($user->helpDesks()->first());
        }

        return HelpDeskResource::collection(
            User::find($id)->helpDesks()->get()
        );
    }

    /**
     * Sync user help des(k).
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function syncHelpDesks(Request $request, string $id): AnonymousResourceCollection
    {
        $user = User::find($id);

        if ($user->hasRole(['leader', 'promoter'])) {
            $user->helpDesks()->sync([
                $request['help_desk'] => ['role' => $user->roles[0]?->name]
            ]);
        } else {
            $user->helpDesks()->sync(collect($request['help_desks'])->mapWithKeys(function ($helpDesks) use ($user) {
                return [$helpDesks => ['role' => $user->roles[0]?->name]];
            })->toArray());
        }

        return HelpDeskResource::collection(
            User::find($id)->helpDesks()->get()
        );
    }

    /**
     * Get assignments.
     *
     * @param GetRequest $request
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function assignments(GetRequest $request, string $id): AnonymousResourceCollection
    {
        return AssignmentResource::collection(User::find($id)->assignments()->get());
    }

    /**
     * Get direct buyers (users and clients) of a user.
     *
     * @param BuyerFilter $filter
     * @param string $id
     * @return AnonymousResourceCollection
     */
    public function buyers(BuyerFilter $filter, string $id): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        $user = User::find($request['id']);

        return RelationResource::collection(
            $user->buyers()->filter($filter)->with(['buyer'])->paginate($filter->paginate())
        );
    }

    /**
     * Get the direct buyer of a user.
     *
     * @param GetBuyerRequest $request
     * @param string $id
     * @return RelationResource
     */
    public function buyer(GetBuyerRequest $request, string $id): RelationResource
    {
        $user = User::find($id);

        return new RelationResource($user->buyers()->where('buyer_id', $request->buyer_id)->first());
    }

    /**
     * Detach a buyer.
     *
     * @param DetachBuyerRequest $request
     * @param string $id
     * @return RelationResource
     */
    public function detachBuyer(DetachBuyerRequest $request, string $id): RelationResource
    {
        $user = User::find($id);

        $relation = $user->buyers()
            ->where('buyer_id', $request->buyer_id)
            ->first();

        $relation->delete();

        return new RelationResource($relation);
    }

    /**
     * Update buyer.
     *
     * @param UpdateBuyerRequest $request
     * @param string $id
     * @return RelationResource
     */
    public function updateBuyer(UpdateBuyerRequest $request, string $id): RelationResource
    {
        $user = User::find($id);

        $relation = $user->buyers()->where('buyer_id', $request->buyer_id)
            ->first();

        $relation->update([
            'commission_type' => $request->commission_type,
            'commission_value' => $request->commission_value,
            'commission_base' => $request->commission_base,
        ]);

        return new RelationResource($relation);
    }

    /**
     * Get seller of a user.
     *
     * @param GetRequest $request
     * @param string $id
     * @return RelationResource
     */
    public function seller(GetRequest $request, string $id): RelationResource
    {
        $user = User::find($id);
        return new RelationResource($user->seller);
    }

    /**
     * Sync assignments.
     *
     * @param GetRequest $request
     * @param string $id
     * @return JsonResponse
     */
    public function syncAssignments(Request $request, string $id): JsonResponse
    {
        User::find($id)->assignments()->sync($request['assignments']);
        return $this->ok();
    }

    /**
     * Company accounts.
     *
     * @param GetRequest $request
     * @param string $id
     * @param string $companyId
     * @return AnonymousResourceCollection
     */
    public function companyAccounts(GetRequest $request, string $id, string $companyId): AnonymousResourceCollection
    {
        return AccountResource::collection(
            User::find($id)->companyAccounts($companyId)->get()
        );
    }

    /**
     * Sync company accounts.
     *
     * @param GetRequest $request
     * @param string $id
     * @param string $companyId
     * @return JsonResponse
     */
    public function syncCompanyAccounts(Request $request, string $id, string $companyId): JsonResponse
    {
        DB::table('company_promoter_account')->where(['user_id' => $id, 'company_id' => $companyId])->delete();
        DB::table('company_promoter_account')->insert(
            collect($request->input('accounts'))->map(function ($account) use ($companyId, $id) {
                return [
                    'account_id' => $account,
                    'company_id' => $companyId,
                    'user_id' => $id,
                ];
            })->toArray()
        );
        return $this->ok();
    }

    /**
     * Notifications.
     *
     * @param UserNotificationFilter $filter
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function notifications(UserNotificationFilter $filter, $id): AnonymousResourceCollection
    {
        $user = User::find($id);
        return NotificationResource::collection(
            Notification::where('notifiable_id', $id)->filter($filter)->paginate($filter->paginate())
        )->additional(['meta' => ['unread_count' => $user->unreadNotifications()->count()]]);
    }
}
