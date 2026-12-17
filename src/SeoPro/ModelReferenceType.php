<?php

namespace StatamicRadPack\Runway\SeoPro;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\LazyCollection;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Fields\Field;
use Statamic\SeoPro\BrokenLinks\Reference;
use Statamic\SeoPro\BrokenLinks\ReferenceType;
use Statamic\Support\Arr;
use Statamic\Support\Str;
use StatamicRadPack\Runway\Resource;
use StatamicRadPack\Runway\Runway;

class ModelReferenceType extends ReferenceType
{
    protected static $handle = 'runway';

    public function items(): iterable
    {
        return LazyCollection::make(Runway::allResources())
            ->filter(fn (Resource $resource) => $resource->hasRouting())
            ->flatMap(fn (Resource $resource) => $resource->newEloquentQuery()->lazy())
            ->values();
    }

    public function find(Reference $reference): ?Model
    {
        $resource = Runway::allResources()->get(Str::before($reference->id, '::'));

        if (! $resource?->hasRouting()) {
            return null;
        }

        return $resource->newEloquentQuery()->find(Str::after($reference->id, '::'));
    }

    public function id($model): string
    {
        return "{$model->runwayResource()->handle()}::{$model->getKey()}";
    }

    /**
     * Uses the stored values, rather than the model's accessors, so only
     * links which can be edited by the user will be tracked.
     */
    public function values($model): array
    {
        $resource = $model->runwayResource();

        $attributes = collect($model->getAttributes())
            ->map(fn ($value) => is_string($value) && json_validate($value) ? json_decode($value, true) : $value)
            ->all();

        return $resource->blueprint()->fields()->all()
            ->map(function (Field $field) use ($resource, $attributes) {
                $handle = $field->handle();

                if ($prefix = $resource->nestedFieldPrefix($handle)) {
                    return Arr::get($attributes, $prefix.'.'.Str::after($handle, "{$prefix}_"));
                }

                return $attributes[$handle] ?? null;
            })
            ->all();
    }

    public function site($model): ?string
    {
        $site = method_exists($model, 'runwaySite')
            ? $model->runwaySite()
            : $model->getAttributes()['site'] ?? null;

        return is_string($site) && Site::get($site) ? $site : null;
    }

    public function title($model): ?string
    {
        $titleField = $model->runwayResource()->titleField();

        return $titleField ? $model->getFieldValue($titleField) : null;
    }

    public function editUrl($model): ?string
    {
        return User::current()->can('edit', [$model->runwayResource(), $model])
            ? $model->runwayEditUrl()
            : null;
    }
}
