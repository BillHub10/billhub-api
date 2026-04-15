<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Filters\API\V1\SAT\RegimeFilter;
use App\Http\Requests\API\V1\SAT\DeleteArticle69BRequest;
use App\Http\Requests\API\V1\SAT\DeleteArticle69Request;
use App\Http\Resources\API\V1\SAT\RegimeResource;
use App\Models\Company;
use App\Models\SAT\Article69;
use App\Models\SAT\Article69B;
use App\Http\Controllers\Controller;
use App\Http\Filters\API\V1\SAT\Article69BFilter;
use App\Http\Filters\API\V1\SAT\Article69Filter;
use App\Http\Resources\API\V1\SAT\Article69BResource;
use App\Http\Resources\API\V1\SAT\Article69Resource;
use App\Models\SAT\Regime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SATController extends Controller
{
    /**
     * Article 69.
     *
     * @param Article69Filter $filter
     * @return AnonymousResourceCollection
     */
    public function article69(Article69Filter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        if (! empty($request['query'])) {
            return Article69Resource::collection(
                Article69::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return Article69Filter::make($request)->apply($builder);
                })->paginate($filter->paginate())
            );
        }

        return Article69Resource::collection(
            Article69::filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Article 69B.
     *
     * @param Article69BFilter $filter
     * @return AnonymousResourceCollection
     */
    public function article69B(Article69BFilter $filter): AnonymousResourceCollection
    {
        $request = $filter->getRequest();

        if (! empty($request['query'])) {
            return Article69Resource::collection(
                Article69B::search($request['query'])->query(function (Builder $builder) use ($request) {
                    return Article69BFilter::make($request)->apply($builder);
                })->paginate($filter->paginate())
            );
        }

        return Article69BResource::collection(
            Article69B::filter($filter)->paginate($filter->paginate())
        );
    }

    /**
     * Delete records from Article 69 list.
     *
     * @param DeleteArticle69Request $request
     * @param $rfc
     * @return JsonResponse
     */
    public function deleteArticle69(DeleteArticle69Request $request, $rfc): JsonResponse
    {
        $matches = Article69::where('rfc', $rfc)->get();
        foreach ($matches as $match) {
            $match->delete();
        }
        return $this->ok();
    }

    /**
     * Delete records from Article 69-B list.
     *
     * @param DeleteArticle69BRequest $request
     * @param $rfc
     * @return JsonResponse
     */
    public function deleteArticle69B(DeleteArticle69BRequest $request, $rfc): JsonResponse
    {
        $matches = Article69B::where('rfc', $rfc)->get();
        foreach ($matches as $match) {
            $match->delete();
        }
        return $this->ok();
    }

    /**
     * SAT regimes.
     *
     * @param RegimeFilter $filter
     * @return AnonymousResourceCollection
     */
    public function regimes(RegimeFilter $filter): AnonymousResourceCollection
    {
        return RegimeResource::collection(
            Regime::filter($filter)->paginate($filter->paginate())
        );
    }
}
