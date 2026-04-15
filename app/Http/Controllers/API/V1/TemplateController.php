<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\Template\TemplateFilter;
use App\Http\Requests\API\V1\Template\CreateRequest;
use App\Http\Requests\API\V1\Template\DeleteRequest;
use App\Http\Requests\API\V1\Template\GetRequest;
use App\Http\Requests\API\V1\Template\UpdateRequest;
use App\Http\Resources\API\V1\Fee\FeeResource;
use App\Http\Resources\API\V1\Template\TemplateResource;
use App\Models\Template;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

class TemplateController extends Controller
{
    /**
     * Get all fee templates.
     *
     * @param TemplateFilter $filter
     * @return AnonymousResourceCollection
     */
    public function index(TemplateFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();
        if (! empty($request['query'])) {
            return TemplateResource::collection(
                Template::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return $builder
                        ->when($request->user()->hasRole('promoter'), function (Builder $query) use ($request) {
                            return $query->whereHas('account.client.company.promotersExternal', function (Builder $user) use ($request) {
                                return $user->where('id', $request->user()->id);
                            });
                        })
                        ->with([
                            'account.client',
                            'fees.commissionerAccount.client',
                        ])->withCount('fees');
                })->paginate($filter->paginate())
            );
        }

        return TemplateResource::collection(
            Template::when($request->user()->hasRole('promoter'), function (Builder $query) use ($request) {
                return $query->whereHas('account.client.company.promotersExternal', function (Builder $user) use ($request) {
                    return $user->where('id', $request->user()->id);
                });
            })->with([
                'account.client',
                'fees.commissionerAccount.client',
            ])->withCount('fees')->filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Get template by ID.
     *
     * @param GetRequest $request
     * @return TemplateResource
     */
    public function get(GetRequest $request): TemplateResource
    {
        return new TemplateResource(Template::with([
            'account.client',
            'fees.commissionerAccount.client',
        ])->find($request['id']));
    }

    /**
     * Creates a template.
     *
     * @param CreateRequest $request
     * @return TemplateResource
     */
    public function store(CreateRequest $request): TemplateResource
    {
        $template = Template::create(Arr::except($request->validated(), 'fees'));

        $fees = $request->input('fees', []);

        $template->fees()->createMany($fees);

        return new TemplateResource($template->load('account.client'));
    }

    /**
     * Updates a template.
     */
    public function update(UpdateRequest $request): TemplateResource
    {
        $template = Template::updateOrCreate([
            'id' => $request['id'],
        ], $request->validated());

        $fees = $request->input('fees', []);
        $fees = collect($fees)->map(function ($fee) {
            if (Arr::get($fee, 'commissioner')) {
                $fee['commissioner_account_id'] = Arr::get($fee, 'commissioner.id');
            }

            return $fee;
        });

        $template->fees()->delete();

        $template->fees()->createMany($fees);

        return new TemplateResource($template);
    }

    /**
     * Deletes a template.
     */
    public function delete(DeleteRequest $request): Response
    {
        Template::find($request['id'])->delete();

        return response()->noContent();
    }

    /**
     * Fee template fees.
     */
    public function fees(Request $request, string $id): AnonymousResourceCollection
    {
        return FeeResource::collection(
            template_fees($id, request()->user()->client?->id)
        );
    }
}
