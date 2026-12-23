<?php

namespace StatamicRadPack\Runway\Search;

use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Statamic\Search\Searchables\Provider as BaseProvider;
use Statamic\Support\Str;
use StatamicRadPack\Runway\Runway;

class Provider extends BaseProvider
{
    protected static $handle = 'runway';

    protected static $referencePrefix = 'runway';

    public function provide(): LazyCollection
    {
        $resources = $this->usesWildcard()
            ? Runway::allResources()->keys()
            : $this->keys;

        $models = (new LazyCollection($resources))
            ->flatMap(function ($handle) {
                $query = Runway::findResource($handle)->newEloquentQuery();

                $this->applyQueryScope($query);

                if (! $this->filter()) {
                    $query->whereStatus('published');
                }

                return $query->lazy(config('statamic.search.chunk_size'));
            });

        if ($filter = $this->filter()) {
            return $models->filter($filter)->values()->map->reference();
        }

        return $models->map->reference();
    }

    public function contains($searchable): bool
    {
        if (! $searchable instanceof Searchable) {
            return false;
        }

        $resource = $searchable->resource();

        if (! $this->usesWildcard() && ! in_array($resource->handle(), $this->keys)) {
            return false;
        }

        if ($filter = $this->filter()) {
            return (! $resource->hasPublishStates() || $searchable->published())
                && $filter($searchable);
        }

        $query = $resource->newEloquentQuery()
            ->whereKey($searchable->model()->getKey())
            ->whereStatus('published');

        $this->applyQueryScope($query);

        return $query->exists();
    }

    public function find(array $keys): Collection
    {
        return collect($keys)
            ->groupBy(fn ($key) => Str::before($key, '::'))
            ->flatMap(function ($items, $handle) {
                $ids = $items->map(fn ($item) => Str::after($item, '::'));

                return Runway::findResource($handle)
                    ->model()
                    ->whereStatus('published')
                    ->find($ids)
                    ->withRelationshipAutoloading();
            })
            ->mapInto(Searchable::class);
    }
}
