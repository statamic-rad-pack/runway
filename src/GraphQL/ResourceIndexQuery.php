<?php

namespace StatamicRadPack\Runway\GraphQL;

use Facades\Statamic\API\FilterAuthorizer;
use GraphQL\Type\Definition\Type;
use Illuminate\Support\Str;
use Statamic\Facades\GraphQL;
use Statamic\GraphQL\Middleware\AuthorizeFilters;
use Statamic\GraphQL\Queries\Concerns\FiltersQuery;
use Statamic\GraphQL\Queries\Query;
use Statamic\GraphQL\Types\JsonArgument;
use Statamic\Query\OrderBy;
use StatamicRadPack\Runway\Resource;

class ResourceIndexQuery extends Query
{
    use FiltersQuery {
        filterQuery as traitFilterQuery;
    }

    protected $middleware = [
        AuthorizeFilters::class,
    ];

    public function __construct(protected Resource $resource)
    {
        parent::__construct();

        $this->attributes['name'] = Str::lower($this->resource->plural());
    }

    public function type(): Type
    {
        return GraphQL::paginate(GraphQL::type("runway_graphql_types_{$this->resource->handle()}"));
    }

    public function args(): array
    {
        return [
            'limit' => GraphQL::int(),
            'page' => GraphQL::int(),
            'filter' => GraphQL::type(JsonArgument::NAME),
            'sort' => GraphQL::listOf(GraphQL::string()),
        ];
    }

    public function resolve($root, $args)
    {
        $query = $this->resource->newEloquentQuery()->with($this->resource->eagerLoadingRelationships());

        $this->filterQuery($query, $args['filter'] ?? []);
        $this->sortQuery($query, $args['sort'] ?? []);

        return $query->paginate(
            $args['limit'] ?? null,
            ['*'],
            'page',
            $args['page'] ?? null
        );
    }

    private function filterQuery($query, $filters)
    {
        if (! isset($filters['status']) && ! isset($filters['published'])) {
            $filters['status'] = 'published';
        }

        $this->traitFilterQuery($query, $filters);
    }

    public function allowedFilters($args)
    {
        $handle = Str::plural($this->resource->handle());

        if ($this->hasConfiguredFilters($handle)) {
            return FilterAuthorizer::allowedForSubResources('graphql', 'runway', $handle);
        }

        return $this->resource
            ->blueprint()
            ->fields()
            ->all()
            ->keys()
            ->merge(array_keys(app("runway_graphql_types_{$this->resource->handle()}")->nonBlueprintFields()))
            ->reject(fn (string $field) => in_array($field, ['status', 'published']))
            ->values()
            ->all();
    }

    private function hasConfiguredFilters(string $handle): bool
    {
        return collect([$handle, '*'])
            ->contains(fn (string $key) => config("statamic.graphql.resources.runway.{$key}.allowed_filters") !== null);
    }

    protected function sortQuery($query, $sorts): void
    {
        if (empty($sorts)) {
            $sorts = ["{$this->resource->orderBy()} {$this->resource->orderByDirection()}"];
        }

        foreach ($sorts as $sort) {
            $order = 'asc';

            if (Str::contains($sort, ' ')) {
                [$sort, $order] = explode(' ', (string) $sort);
            }

            if ($sort = OrderBy::column($sort)) {
                $query->runwayOrderBy($sort, $order);
            }
        }
    }
}
