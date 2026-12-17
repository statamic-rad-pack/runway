<?php

namespace StatamicRadPack\Runway;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Spatie\ErrorSolutions\Contracts\SolutionProviderRepository;
use Statamic\API\Cacher;
use Statamic\API\Middleware\Cache;
use Statamic\Console\Commands\StaticWarm;
use Statamic\Exceptions\NotFoundHttpException;
use Statamic\Facades\Blueprint;
use Statamic\Facades\CP\Nav;
use Statamic\Facades\GraphQL;
use Statamic\Facades\Permission;
use Statamic\Facades\Search;
use Statamic\Fieldtypes\Link;
use Statamic\Http\Middleware\RequireStatamicPro;
use Statamic\Listeners\UpdateAssetReferences;
use Statamic\Listeners\UpdateTermReferences;
use Statamic\Providers\AddonServiceProvider;
use Statamic\SeoPro\BrokenLinks\ReferenceType;
use Statamic\Statamic;
use StatamicRadPack\Runway\GraphQL\NestedFieldsType;
use StatamicRadPack\Runway\Http\Controllers\ApiController;
use StatamicRadPack\Runway\Ignition\SolutionProviders\TraitMissing;
use StatamicRadPack\Runway\Policies\ResourcePolicy;
use StatamicRadPack\Runway\Routing\RunwayUri;
use StatamicRadPack\Runway\Search\Provider as SearchProvider;
use StatamicRadPack\Runway\Search\Searchable;
use StatamicRadPack\Runway\SeoPro\ModelReferenceType;

use function Illuminate\Events\queueable;

class ServiceProvider extends AddonServiceProvider
{
    protected $vite = [
        'publicDirectory' => 'dist',
        'hotFile' => 'vendor/runway/hot',
        'input' => [
            'resources/js/cp.js',
        ],
    ];

    public function boot()
    {
        parent::boot();

        $this->mergeConfigFrom(__DIR__.'/../config/runway.php', 'runway');

        if (! config('runway.disable_migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        $this->publishes([
            __DIR__.'/../config/runway.php' => config_path('runway.php'),
        ], 'runway-config');

        $this->registerIgnitionSolutionProviders();

        Statamic::booted(function () {
            if ($this->shouldDiscoverResources()) {
                Runway::discoverResources();
            }

            $this
                ->registerRouteBindings()
                ->registerPermissions()
                ->registerPolicies()
                ->registerNavigation()
                ->registerBlueprints()
                ->registerLinkTypes()
                ->registerSearchProvider()
                ->registerReferenceUpdaterHook()
                ->bootGraphQl()
                ->bootApi()
                ->bootModelEventListeners()
                ->bootBrokenLinkTracking()
                ->bootDataRepository();
        });
    }

    protected function registerIgnitionSolutionProviders(): void
    {
        try {
            $this->app->make(SolutionProviderRepository::class)
                ->registerSolutionProvider(TraitMissing::class);
        } catch (BindingResolutionException $e) {
            //
        }
    }

    protected function registerRouteBindings(): self
    {
        Route::bind('resource', function ($value) {
            if (! Statamic::isCpRoute()) {
                return $value;
            }

            throw_unless(
                Runway::hasResource($value),
                new NotFoundHttpException("Runway resource [$value] not found.")
            );

            return Runway::findResource($value);
        });

        Route::bind('model', function ($value) {
            if (! Statamic::isCpRoute()) {
                return $value;
            }

            $resource = request()->route('resource');
            $model = $resource?->newEloquentQuery()->firstWhere($resource->model()->qualifyColumn($resource->routeKey()), $value);

            throw_unless(
                $model,
                new NotFoundHttpException("Model [$value] for resource [{$resource->handle()}] not found.")
            );

            return $model;
        });

        return $this;
    }

    protected function registerPermissions(): self
    {
        Permission::group('runway', 'Runway', function () {
            foreach (Runway::allResources() as $resource) {
                Permission::register("view {$resource->handle()}", function ($permission) use ($resource) {
                    $permission
                        ->label($this->permissionLabel('view', $resource))
                        ->children([
                            Permission::make("edit {$resource->handle()}")
                                ->label($this->permissionLabel('edit', $resource))
                                ->children(array_filter([
                                    Permission::make("create {$resource->handle()}")
                                        ->label($this->permissionLabel('create', $resource)),

                                    $resource->hasPublishStates()
                                        ? Permission::make("publish {$resource->handle()}")
                                            ->label($this->permissionLabel('publish', $resource))
                                        : null,

                                    $resource->orderable()
                                        ? Permission::make("reorder {$resource->handle()}")
                                            ->label($this->permissionLabel('reorder', $resource))
                                        : null,

                                    Permission::make("delete {$resource->handle()}")
                                        ->label($this->permissionLabel('delete', $resource)),
                                ])),
                        ]);
                });
            }
        });

        Gate::policy(
            \StatamicRadPack\Runway\Search\Searchable::class,
            \StatamicRadPack\Runway\Search\SearchablePolicy::class
        );

        return $this;
    }

    protected function registerPolicies(): self
    {
        Gate::policy(Resource::class, ResourcePolicy::class);

        return $this;
    }

    protected function registerNavigation(): self
    {
        Nav::extend(function ($nav) {
            Runway::allResources()
                ->reject(fn ($resource) => $resource->hidden())
                ->each(function (Resource $resource) use (&$nav) {
                    $nav->create($resource->name())
                        ->section('Content')
                        ->icon(File::get(__DIR__.'/../resources/svg/database.svg'))
                        ->route('runway.index', ['resource' => $resource->handle()])
                        ->can('view', $resource);
                });
        });

        return $this;
    }

    protected function registerBlueprints(): self
    {
        try {
            Blueprint::addNamespace('runway', base_path('resources/blueprints/runway'));

            if (! app()->runningInConsole()) {
                Runway::allResources()->each(fn (Resource $resource) => $resource->blueprint());
            }
        } catch (QueryException $e) {
            // A QueryException will be thrown when using the Eloquent Driver, where the `blueprints` table is
            // yet to be migrated (for example: during a fresh install). We'll catch the exception here and
            // ignore it to prevent any errors during the `composer dump-autoload` command.

            Log::warning('Runway attempted to register its blueprint namespace. However, it seems the `blueprints` table has yet to be migrated.');
        }

        return $this;
    }

    protected function registerLinkTypes(): self
    {
        Runway::allResources()
            ->filter
            ->hasRouting()
            ->each(fn (Resource $resource) => Link::extend(ResourceLinkType::PREFIX.$resource->handle(), ResourceLinkType::class));

        return $this;
    }

    protected function bootGraphQl(): self
    {
        Runway::allResources()
            ->each(function (Resource $resource) {
                $this->app->bind("runway_graphql_types_{$resource->handle()}", fn () => new \StatamicRadPack\Runway\GraphQL\ResourceType($resource));
                GraphQL::addType("runway_graphql_types_{$resource->handle()}");

                $resource->nestedFieldPrefixes()->each(fn (string $nestedFieldPrefix) => GraphQL::addType(new NestedFieldsType($resource, $nestedFieldPrefix)));
            })
            ->filter
            ->graphqlEnabled()
            ->each(function (Resource $resource) {
                $this->app->bind("runway_graphql_queries_{$resource->handle()}_index", fn () => new \StatamicRadPack\Runway\GraphQL\ResourceIndexQuery($resource));

                $this->app->bind("runway_graphql_queries_{$resource->handle()}_show", fn () => new \StatamicRadPack\Runway\GraphQL\ResourceShowQuery($resource));

                GraphQL::addQuery("runway_graphql_queries_{$resource->handle()}_index");
                GraphQL::addQuery("runway_graphql_queries_{$resource->handle()}_show");
            });

        return $this;
    }

    protected function bootApi(): self
    {
        if (config('statamic.api.enabled')) {
            Route::middleware([
                RequireStatamicPro::class,
                Cache::class,
            ])->group(function () {
                Route::middleware(config('statamic.api.middleware'))
                    ->name('statamic.api.')
                    ->prefix(config('statamic.api.route'))
                    ->group(function () {
                        Route::name('runway.index')->get('runway/{resourceHandle}', [ApiController::class, 'index']);
                        Route::name('runway.show')->get('runway/{resourceHandle}/{model}', [ApiController::class, 'show']);
                    });
            });
        }

        return $this;
    }

    protected function registerSearchProvider(): self
    {
        SearchProvider::register();

        Search::addContentSearchable(SearchProvider::class);

        return $this;
    }

    protected function registerReferenceUpdaterHook(): self
    {
        $referenceUpdaterHook = function ($payload, $next) {
            return LazyCollection::make(Runway::allResources())->flatMap(function (Resource $resource) {
                return $resource->newEloquentQuery()->lazy();
            });
        };

        UpdateTermReferences::hook('additional', $referenceUpdaterHook);
        UpdateAssetReferences::hook('additional', $referenceUpdaterHook);

        return $this;
    }

    protected function bootModelEventListeners(): self
    {
        Runway::allResources()
            ->map(fn ($resource) => get_class($resource->model()))
            ->each(function ($class) {
                Event::listen('eloquent.saved: '.$class, queueable(fn ($model) => Search::updateWithinIndexes(new Searchable($model))));
                Event::listen('eloquent.deleted: '.$class, queueable(fn ($model) => Search::deleteFromIndexes(new Searchable($model))));

                Event::listen('eloquent.saved: '.$class, fn () => $this->invalidateApiCache());
                Event::listen('eloquent.deleted: '.$class, fn () => $this->invalidateApiCache());
            });

        return $this;
    }

    protected function bootBrokenLinkTracking(): self
    {
        if (! class_exists(ReferenceType::class)) {
            return $this;
        }

        ModelReferenceType::register();

        // SEO Pro may boot after Runway, so its config can't be relied upon until the events are fired.
        $enabled = fn (): bool => (bool) config('statamic.seo-pro.broken_links.enabled', false);

        Runway::allResources()
            ->filter(fn (Resource $resource) => $resource->hasRouting())
            ->map(fn (Resource $resource) => get_class($resource->model()))
            ->each(function (string $class) use ($enabled) {
                Event::listen('eloquent.saved: '.$class, function ($model) use ($enabled) {
                    if (! $enabled()) {
                        return;
                    }

                    // When the model's site changes, its links need to be removed from the previous site.
                    if ($original = $model->getRawOriginal()) {
                        $previous = $model->newInstance()->setRawAttributes($original);
                        $type = app(ModelReferenceType::class);

                        if (! $type->reference($previous)->is($type->reference($model))) {
                            ModelReferenceType::removeReferences($previous);
                        }
                    }

                    ModelReferenceType::scan($model);
                });

                Event::listen('eloquent.deleted: '.$class, function ($model) use ($enabled) {
                    if ($enabled()) {
                        ModelReferenceType::removeReferences($model);
                    }
                });
            });

        return $this;
    }

    protected function invalidateApiCache(): void
    {
        if (! config('statamic.api.enabled') || ! config('statamic.api.cache.expiry')) {
            return;
        }

        app(Cacher::class)->handleInvalidationEvent(new class extends \Statamic\Events\Event {});
    }

    protected function bootDataRepository(): self
    {
        if (Runway::usesRouting()) {
            $this->app->singleton(ModelRepository::class);

            $this->app->get(\Statamic\Contracts\Data\DataRepository::class)
                ->setRepository('runway', ModelRepository::class);

            if (config('runway.static_warming', true)) {
                StaticWarm::hook('additional', function ($urls, $next) {
                    return $next($urls->merge(RunwayUri::select('uri')->pluck('uri')->all()));
                });
            }
        }

        return $this;
    }

    protected function permissionLabel($permission, $resource): string
    {
        $translationKey = "runway.permissions.{$permission}";

        $label = trans($translationKey, [
            'resource' => $resource->name(),
        ]);

        if ($label == $translationKey) {
            return match ($permission) {
                'view' => "View {$resource->name()}",
                'edit' => "Edit {$resource->name()}",
                'create' => "Create {$resource->name()}",
                'publish' => "Manage {$resource->name()} Publish State",
                'reorder' => "Reorder {$resource->name()}",
                'delete' => "Delete {$resource->name()}"
            };
        }

        return $label;
    }

    protected function shouldDiscoverResources(): bool
    {
        if (Str::startsWith(request()->path(), '_ignition/')) {
            return false;
        }

        return true;
    }
}
