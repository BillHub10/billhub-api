<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Account\AccountFilter;
use App\Http\Filters\API\V1\Transaction\TransactionFilter;
use App\Http\Requests\API\V1\Account\CreateRequest;
use App\Http\Requests\API\V1\Account\DeleteRequest;
use App\Http\Requests\API\V1\Account\GetRequest;
use App\Http\Requests\API\V1\Account\UpdateRequest;
use App\Http\Resources\API\V1\Account\AccountResource;
use App\Http\Resources\API\V1\Template\TemplateResource;
use App\Http\Resources\API\V1\Transaction\TransactionResource;
use App\Models\Account;
use App\Models\Template;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AccountController extends Controller
{
    /**
     * Get all clients.
     *
     * @param AccountFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(AccountFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return AccountResource::collection(
                Account::search($request['query'])->query(function (Builder $builder) use ($request, $filter) {
                    return AccountFilter::make($request)
                        ->apply($builder)
                        ->with(['bank', 'client']);
                })->paginate($filter->paginate())
            );
        }
        return AccountResource::collection(
            Account::filter($filter)->with(['bank', 'client'])->paginate($filter->paginate())
        );
    }

    /**
     * Get account by ID.
     */
    public function get(GetRequest $request, $id): AccountResource
    {
        return new AccountResource(
            Account::with(['bank', 'client'])->where('id', $id)->orWhere('account_number', $id)->first()
        );
    }

    /**
     * Creates an account.
     */
    public function store(CreateRequest $request): AccountResource
    {
        return new AccountResource(
            Account::create($request->validated())
        );
    }

    /**
     * Updates an account.
     */
    public function update(UpdateRequest $request): AccountResource
    {
        $account = Account::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());

        return new AccountResource($account);
    }

    /**
     * Deletes a account.
     */
    public function delete(DeleteRequest $request): Response
    {
        $account = Account::find($request['id']);

        if ($account->user?->accounts()?->count === 0 && $account->user?->hasRole('commissioner')) {
            $account->user->syncRoles('client');
        }

        $account->delete();

        return response()->noContent();
    }

    /**
     * Get account templates.
     */
    public function templates(GetRequest $request, $id): AnonymousResourceCollection
    {
        return TemplateResource::collection(
            Template::with('fees')->where('account_id', $id)->get()
        );
    }

    /**
     * Account transactions.
     *
     * @param TransactionFilter $filter
     * @param $id
     * @return AnonymousResourceCollection
     */
    public function transactions(TransactionFilter $filter, $id): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        if (! empty($request['query'])) {
            return TransactionResource::collection(
                Transaction::search($request['query'])->query(function (Builder $builder) use ($id, $request) {
                    return TransactionFilter::make($request)
                        ->apply($builder)
                        ->where(function (Builder $query) use ($id) {
                            $query
                                ->where('from_account_id', $id)
                                ->orWhere('to_account_id', $id);
                        })
                        ->with(['from.client', 'to.client', 'bank']);
                })->orderBy(...$filter->orderBy())->paginate($filter->paginate())
            );
        }

        return TransactionResource::collection(
            Transaction::with(['from.client', 'to.client', 'bank'])
                ->where(function (Builder $query) use ($id) {
                    $query
                        ->where('from_account_id', $id)
                        ->orWhere('to_account_id', $id);
                })
                ->filter($filter)
                ->paginate($filter->paginate())
        );
    }
}
