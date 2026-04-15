<?php

namespace App\Http\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

abstract class Filter
{
    /**
     * Defaults.
     *
     * @var string[]
     */
    protected array $orderBy = [
        'id',
        'desc',
    ];

    /**
     * Sortable columns for this filter.
     *
     * @var string[]
     */
    protected array $sortableColumns = [];

    /**
     * The request instance.
     *
     * @var Request
     */
    protected Request $request;

    /**
     * The builder instance.
     *
     * @var Builder
     */
    protected Builder $builder;

    /**
     * Initialize a new filter instance.
     *
     * @param Request $request
     * @return void
     */
    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Make.
     *
     * @param Request $request
     * @return static
     */
    public static function make(Request $request): static
    {
        return new static($request);
    }

    /**
     * Apply the filters on the builder.
     *
     * @param Builder $builder
     * @param array $filterable
     * @return Builder
     */
    public function apply(Builder $builder, array $filterable = []): Builder
    {
        $this->builder = $builder;

        foreach ($this->request->all() as $name => $value) {
            $not = false;
            if (str_ends_with($name, '_not')) {
                $not = true;
                $name = str_replace('_not', '', $name);
            }
            $method = Str::camel($name);
            if (method_exists($this, $method)) {
                call_user_func_array([$this, $method], array_filter([$value, $not]));
            }
        }

        return $this->builder;
    }

    /**
     * Apply default order if no sort_by/sort_dir is present.
     *
     * @return Builder
     */
    public function applyDefaultOrder(): Builder
    {
        if ($this->request->filled('sort_by')) {
            return $this->builder;
        }

        if (isset($this->orderBy[0]) && isset($this->orderBy[1])) {
            $this->builder->orderBy($this->orderBy[0], $this->orderBy[1]);
        }

        return $this->builder;
    }

    /**
     * Get builder.
     *
     * @return Builder
     */
    public function getBuilder(): Builder
    {
        return $this->builder;
    }

    /**
     * Get request.
     *
     * @return Request
     */
    public function getRequest(): Request
    {
        return $this->request;
    }

    /**
     * Pagination length.
     *
     * @return int
     */
    public function paginate(): int
    {
        return (int) ($this->request->get('perPage') ?? 12);
    }

    /**
     * Order by defaults.
     *
     * @return array
     */
    public function orderBy(): array
    {
        if ($this->request->filled('sort_dir') && $this->request->filled('sort_by')) {
            $direction = strtolower($this->request->input('sort_dir')) === 'desc' ? 'desc' : 'asc';
            $column = $this->request->input('sort_by');

            if (!empty($this->sortableColumns) && !in_array($column, $this->sortableColumns)) {
                return $this->orderBy;
            }

            return [$column, $direction];
        }

        return $this->orderBy;
    }

    /**
     * Sort by column with validation.
     *
     * @param string $column
     * @return Builder
     */
    public function sortBy(string $column): Builder
    {
        if (!empty($this->sortableColumns) && !in_array($column, $this->sortableColumns)) {
            return $this->builder;
        }

        $direction = strtolower($this->request->input('sort_dir')) === 'desc' ? 'desc' : 'asc';

        if (str_contains($column, '.')) {
            return $this->orderByRelationship($column, $direction);
        }

        return $this->builder->orderBy($column, $direction);
    }

    /**
     * Order by a relationship column using a subquery.
     *
     * @param string $column
     * @param string $direction
     * @return Builder
     */
    protected function orderByRelationship(string $column, string $direction): Builder
    {
        [$relationName, $relatedColumn] = explode('.', $column, 2);

        $relationMethod = Str::camel($relationName);

        if (!method_exists($this->builder->getModel(), $relationMethod)) {
            return $this->builder;
        }

        $relation = $this->builder->getModel()->{$relationMethod}();

        if (!$relation instanceof Relation) {
            return $this->builder;
        }

        if ($relation instanceof \Illuminate\Database\Eloquent\Relations\BelongsTo) {
            $subquery = $relation->getRelated()
                ->select($relatedColumn)
                ->whereColumn(
                    $relation->getQualifiedOwnerKeyName(),
                    $relation->getQualifiedForeignKeyName()
                );
        } else {
            $subquery = $relation->getRelated()
                ->select($relatedColumn)
                ->whereColumn(
                    $relation->getQualifiedForeignKeyName(),
                    $relation->getQualifiedParentKeyName()
                )
                ->limit(1);
        }

        return $this->builder->orderBy($subquery, $direction);
    }
}
