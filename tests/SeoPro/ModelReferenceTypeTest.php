<?php

namespace StatamicRadPack\Runway\Tests\SeoPro;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Addons\Manifest;
use Statamic\Facades\Role;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\SeoPro\BrokenLinks\Reference;
use Statamic\SeoPro\BrokenLinks\ReferenceTypes;
use Statamic\SeoPro\Facades\ExternalLink;
use Statamic\SeoPro\ServiceProvider as SeoProServiceProvider;
use StatamicRadPack\Runway\Runway;
use StatamicRadPack\Runway\SeoPro\ModelReferenceType;
use StatamicRadPack\Runway\Tests\Fixtures\Models\Author;
use StatamicRadPack\Runway\Tests\Fixtures\Models\Post;
use StatamicRadPack\Runway\Tests\TestCase;

class ModelReferenceTypeTest extends TestCase
{
    private string $directory;

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), SeoProServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $this->directory = sys_get_temp_dir().'/runway-external-links-'.uniqid();

        $app->make(Manifest::class)->manifest['statamic/seo-pro'] = [
            'id' => 'statamic/seo-pro',
            'slug' => 'seo-pro',
            'version' => '7.17.0',
            'namespace' => 'Statamic\\SeoPro',
            'autoload' => 'src',
            'provider' => SeoProServiceProvider::class,
        ];

        $app['config']->set('statamic.seo-pro.broken_links', [
            'enabled' => true,
            'driver' => 'file',
            'directory' => $this->directory,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    #[Test]
    public function it_registers_the_reference_type()
    {
        $this->assertInstanceOf(ModelReferenceType::class, app(ReferenceTypes::class)->find('runway'));
    }

    #[Test]
    public function it_tracks_links_when_a_model_is_saved()
    {
        $post = Post::factory()->create(['body' => 'See https://example.com/one']);

        $this->assertTracked(['https://example.com/one' => ["runway::post::{$post->id}::default"]]);

        $post->update(['body' => 'See https://example.com/two']);

        $this->assertTracked(['https://example.com/two' => ["runway::post::{$post->id}::default"]]);
    }

    #[Test]
    public function it_tracks_links_in_nested_fields()
    {
        $post = Post::factory()->create([
            'values' => ['alt_body' => '[Link](https://example.com/nested)'],
            'external_links' => ['links' => [['label' => 'Link', 'url' => 'https://example.com/grid']]],
        ]);

        $this->assertTracked([
            'https://example.com/grid' => ["runway::post::{$post->id}::default"],
            'https://example.com/nested' => ["runway::post::{$post->id}::default"],
        ]);
    }

    #[Test]
    public function it_doesnt_track_links_in_attributes_missing_from_the_blueprint()
    {
        Post::factory()->create(['mutated_value' => 'https://example.com']);

        $this->assertTracked([]);
    }

    #[Test]
    public function it_tracks_links_in_unpublished_models()
    {
        $post = Post::factory()->unpublished()->create(['body' => 'https://example.com']);

        $this->assertTracked(['https://example.com' => ["runway::post::{$post->id}::default"]]);
    }

    #[Test]
    public function it_removes_references_when_a_model_is_deleted()
    {
        $a = Post::factory()->create(['body' => 'https://example.com']);
        $b = Post::factory()->create(['body' => 'https://example.com']);

        $a->delete();

        $this->assertTracked(['https://example.com' => ["runway::post::{$b->id}::default"]]);

        $b->delete();

        $this->assertTracked([]);
    }

    #[Test]
    public function it_doesnt_track_links_for_resources_without_routing()
    {
        $author = Author::factory()->create(['name' => 'https://example.com']);

        $this->artisan('statamic:seo-pro:scan-broken-links')->assertSuccessful();

        $this->assertTracked([]);
        $this->assertNull($this->type()->find(new Reference('runway', "author::{$author->id}", 'default')));
    }

    #[Test]
    public function it_doesnt_track_links_when_broken_link_checking_is_disabled()
    {
        config(['statamic.seo-pro.broken_links.enabled' => false]);

        Post::factory()->create(['body' => 'https://example.com']);

        $this->assertTracked([]);
    }

    #[Test]
    public function it_scans_existing_models_and_removes_stale_references()
    {
        $deleted = Post::factory()->create(['body' => 'https://example.com/stale']);
        $deleted->deleteQuietly();

        $post = Post::factory()->createQuietly(['body' => 'https://example.com']);

        $this->assertTracked(['https://example.com/stale' => ["runway::post::{$deleted->id}::default"]]);

        $this->artisan('statamic:seo-pro:scan-broken-links')->assertSuccessful();

        $this->assertTracked(['https://example.com' => ["runway::post::{$post->id}::default"]]);
    }

    #[Test]
    public function it_tracks_links_against_the_models_site()
    {
        config(['statamic.system.multisite' => true]);

        Site::setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://localhost/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://localhost/fr/'],
        ]);

        Schema::table('posts', fn (Blueprint $table) => $table->string('site')->nullable());

        $post = Post::factory()->make(['body' => 'https://example.com']);
        $post->site = 'fr';
        $post->save();

        $this->assertTracked(['https://example.com' => ["runway::post::{$post->id}::fr"]]);

        $post->site = 'en';
        $post->save();

        $this->assertTracked(['https://example.com' => ["runway::post::{$post->id}::en"]]);

        $post->site = 'invalid';
        $post->save();

        $this->assertTracked(['https://example.com' => ["runway::post::{$post->id}::en"]]);
    }

    #[Test]
    public function it_gets_the_site_from_the_runway_site_method()
    {
        config(['statamic.system.multisite' => true]);

        Site::setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://localhost/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://localhost/fr/'],
        ]);

        $model = new class extends Post
        {
            public function runwaySite(): ?string
            {
                return $this->locale;
            }
        };

        // The method takes precedence over the `site` column.
        $model->site = 'en';
        $model->locale = 'fr';
        $this->assertEquals('fr', $this->type()->site($model));

        $model->locale = 'invalid';
        $this->assertNull($this->type()->site($model));

        $model->locale = null;
        $this->assertNull($this->type()->site($model));
    }

    #[Test]
    public function it_finds_the_model_and_its_title()
    {
        $post = Post::factory()->create(['title' => 'Hello World']);

        $reference = new Reference('runway', "post::{$post->id}", 'default');

        $this->assertTrue($post->is($this->type()->find($reference)));
        $this->assertEquals('Hello World', $reference->title());

        $this->assertNull($this->type()->find(new Reference('runway', 'post::999', 'default')));
        $this->assertNull($this->type()->find(new Reference('runway', 'missing::1', 'default')));
    }

    #[Test]
    public function it_supports_nested_title_fields()
    {
        config()->set('runway.resources.'.Post::class.'.title_field', 'values_alt_title');

        Runway::discoverResources();

        $post = Post::factory()->create(['values' => ['alt_title' => 'Nested Title']]);

        $this->assertEquals('Nested Title', $this->type()->title($post));
    }

    #[Test]
    public function it_only_returns_the_edit_url_when_the_user_can_edit_the_model()
    {
        $post = Post::factory()->create();

        Role::make('viewer')->addPermission('view post')->save();
        Role::make('editor')->addPermission('edit post')->save();

        $this->actingAs(User::make()->id('viewer')->email('viewer@example.com')->assignRole('viewer'));
        $this->assertNull($this->type()->editUrl($post));

        $this->actingAs(User::make()->id('editor')->email('editor@example.com')->assignRole('editor'));
        $this->assertEquals($post->runwayEditUrl(), $this->type()->editUrl($post));
    }

    private function type(): ModelReferenceType
    {
        return app(ModelReferenceType::class);
    }

    private function assertTracked(array $expected): void
    {
        $actual = ExternalLink::all()
            ->mapWithKeys(fn ($link) => [$link->url() => $link->references()->map->key()->values()->all()])
            ->sortKeys()
            ->all();

        $this->assertSame($expected, $actual);
    }
}
