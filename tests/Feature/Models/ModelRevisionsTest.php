<?php

namespace StatamicRadPack\Runway\Tests\Feature\Models;

use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Folder;
use Statamic\Facades\Role;
use Statamic\Facades\User;
use StatamicRadPack\Runway\Tests\Fixtures\Models\Post;
use StatamicRadPack\Runway\Tests\TestCase;

class ModelRevisionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['statamic.revisions.enabled' => true]);
    }

    protected function tearDown(): void
    {
        Folder::delete(__DIR__.'/../../__fixtures__/revisions');

        parent::tearDown();
    }

    #[Test]
    public function it_gets_revisions()
    {
        $this->travelTo('2024-01-01 10:30:00');

        $model = Post::factory()->create(['title' => 'Original title']);

        tap($model->makeRevision(), function ($copy) {
            $copy->message('Revision one');
            $copy->date(Carbon::parse('2023-12-12 15:00:00'));
        })->save();

        tap($model->makeRevision(), function ($copy) {
            $copy->message('Revision two');
            $copy->date(Carbon::parse('2024-01-01 08:00:00'));
        })->save();

        tap($model->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['title'] = 'Title modified in working copy';
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs(User::make()->id('user-1')->makeSuper()->save())
            ->get($model->runwayRevisionsUrl())
            ->assertOk()
            ->assertJsonPath('0.revisions.0.action', 'revision')
            ->assertJsonPath('0.revisions.0.message', 'Revision one')
            ->assertJsonPath('0.revisions.0.attributes.data.title', 'Original title')
            ->assertJsonPath('0.revisions.0.attributes.item_url', "http://localhost/cp/runway/post/{$model->id}/revisions/".Carbon::parse('2023-12-12 15:00:00')->timestamp)

            ->assertJsonPath('1.revisions.0.action', 'working')
            ->assertJsonPath('1.revisions.0.message', null)
            ->assertJsonPath('1.revisions.0.attributes.data.title', 'Title modified in working copy')
            ->assertJsonPath('1.revisions.0.attributes.item_url', "http://localhost/cp/runway/post/{$model->id}/revisions/".Carbon::parse('2024-01-01 10:30:00')->timestamp)

            ->assertJsonPath('1.revisions.1.action', 'revision')
            ->assertJsonPath('1.revisions.1.message', 'Revision two')
            ->assertJsonPath('1.revisions.1.attributes.data.title', 'Original title')
            ->assertJsonPath('1.revisions.1.attributes.item_url', "http://localhost/cp/runway/post/{$model->id}/revisions/".Carbon::parse('2024-01-01 08:00:00')->timestamp);
    }

    #[Test]
    public function user_with_view_permission_can_get_revisions()
    {
        $model = Post::factory()->create();

        Role::make('test')->addPermission('access cp')->addPermission('view post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->getJson($model->runwayRevisionsUrl())
            ->assertOk();
    }

    #[Test]
    public function user_without_view_permission_cant_get_revisions()
    {
        $model = Post::factory()->create();

        Role::make('test')->addPermission('access cp')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->getJson($model->runwayRevisionsUrl())
            ->assertForbidden();
    }

    #[Test]
    public function it_creates_a_revision()
    {
        $model = Post::factory()->unpublished()->create(['title' => 'Original title']);

        tap($model->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['title'] = 'Title modified in working copy';
            $copy->attributes($attrs);
        })->save();

        $this->assertFalse($model->published());
        $this->assertCount(0, $model->revisions());

        $this
            ->actingAs(User::make()->id('user-1')->makeSuper()->save())
            ->post($model->runwayCreateRevisionUrl(), ['message' => 'Test!'])
            ->assertOk();

        $model->refresh();

        $this->assertEquals($model->title, 'Original title');
        $this->assertFalse($model->published());
        $this->assertCount(1, $model->revisions());

        $revision = $model->latestRevision();

        $this->assertEquals($model->id, $revision->attributes()['id']);
        $this->assertFalse($revision->attributes()['published']);
        $this->assertEquals('Title modified in working copy', $revision->attributes()['data']['title']);

        $this->assertEquals('user-1', $revision->user()->id());
        $this->assertEquals('Test!', $revision->message());
        $this->assertEquals('revision', $revision->action());

        $this->assertTrue($model->hasWorkingCopy());
    }

    #[Test]
    public function user_with_edit_permission_can_create_a_revision()
    {
        $model = Post::factory()->create();

        Role::make('test')->addPermission('access cp')->addPermission('edit post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayCreateRevisionUrl(), ['message' => 'Test!'])
            ->assertOk();

        $this->assertCount(1, $model->revisions());
    }

    #[Test]
    public function user_without_edit_permission_cant_create_a_revision()
    {
        $model = Post::factory()->create();

        Role::make('test')->addPermission('access cp')->addPermission('view post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayCreateRevisionUrl(), ['message' => 'Test!'])
            ->assertForbidden();

        $this->assertCount(0, $model->revisions());
    }

    #[Test]
    public function it_gets_revision()
    {
        $model = Post::factory()->create(['title' => 'Original title']);

        $revision = $model->makeRevision()
            ->message('The revision')
            ->date(Carbon::parse('2023-12-12 15:00:00'));

        $revision->save();

        $this
            ->actingAs(User::make()->id('user-1')->makeSuper()->save())
            ->get($model->runwayRevisionUrl($revision))
            ->assertOk()
            ->assertJson([
                'title' => 'Original title',
                'editing' => true,
                'values' => [
                    'id' => $model->id,
                    'title' => 'Original title',
                ],
                'readOnly' => true,
            ]);
    }

    #[Test]
    public function user_with_view_permission_can_get_revision()
    {
        $model = Post::factory()->create();
        $revision = tap($model->makeRevision())->save();

        Role::make('test')->addPermission('access cp')->addPermission('view post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->getJson($model->runwayRevisionUrl($revision))
            ->assertOk();
    }

    #[Test]
    public function user_without_view_permission_cant_get_revision()
    {
        $model = Post::factory()->create();
        $revision = tap($model->makeRevision())->save();

        Role::make('test')->addPermission('access cp')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->getJson($model->runwayRevisionUrl($revision))
            ->assertForbidden();
    }

    #[Test]
    public function can_publish_a_model()
    {
        $model = Post::factory()->unpublished()->create();

        $this
            ->actingAs(User::make()->makeSuper()->save())
            ->post($model->runwayPublishUrl(), [
                'message' => 'Live live live!',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'reference',
                    'title',
                    'published',
                ],
            ]);

        $this->assertTrue($model->fresh()->published());
    }

    #[Test]
    public function user_with_publish_permission_can_publish_a_model()
    {
        $model = Post::factory()->unpublished()->create();

        Role::make('test')->addPermission('access cp')->addPermission('publish post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayPublishUrl())
            ->assertOk();

        $this->assertTrue($model->fresh()->published());
    }

    #[Test]
    public function user_without_publish_permission_cant_publish_a_model()
    {
        $model = Post::factory()->unpublished()->create();

        Role::make('test')->addPermission('access cp')->addPermission('edit post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayPublishUrl())
            ->assertForbidden();

        $this->assertFalse($model->fresh()->published());
    }

    #[Test]
    public function can_unpublish_a_model()
    {
        $model = Post::factory()->create();

        $this
            ->actingAs(User::make()->makeSuper()->save())
            ->post($model->runwayUnpublishUrl(), [
                'message' => 'Live live live!',
            ])
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'reference',
                    'title',
                    'published',
                ],
            ]);

        $this->assertFalse($model->fresh()->published());
    }

    #[Test]
    public function user_with_publish_permission_can_unpublish_a_model()
    {
        $model = Post::factory()->create();

        Role::make('test')->addPermission('access cp')->addPermission('publish post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayUnpublishUrl())
            ->assertOk();

        $this->assertFalse($model->fresh()->published());
    }

    #[Test]
    public function user_without_publish_permission_cant_unpublish_a_model()
    {
        $model = Post::factory()->create();

        Role::make('test')->addPermission('access cp')->addPermission('edit post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayUnpublishUrl())
            ->assertForbidden();

        $this->assertTrue($model->fresh()->published());
    }

    #[Test]
    public function it_restores_revision()
    {
        $model = Post::factory()->create(['title' => 'Some new title']);

        $revision = $model->makeRevision()
            ->message('The revision')
            ->attributes([
                'id' => $model->id,
                'published' => true,
                'data' => collect($model->getAttributes())->merge([
                    'title' => 'Original title',
                ])->all(),
            ]);

        $revision->save();

        $this
            ->actingAs(User::make()->id('user-1')->makeSuper()->save())
            ->post($model->runwayRestoreRevisionUrl(), ['revision' => $revision->date()->timestamp])
            ->assertOk()
            ->assertSessionHas('success');

        $workingCopy = $model->workingCopy();

        $this->assertEquals($model->id, $workingCopy->attributes()['id']);
        $this->assertEquals('Original title', $workingCopy->attributes()['data']['title']);
    }

    #[Test]
    public function user_with_edit_permission_can_restore_revision()
    {
        $model = Post::factory()->create();
        $revision = tap($model->makeRevision())->save();

        Role::make('test')->addPermission('access cp')->addPermission('edit post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayRestoreRevisionUrl(), ['revision' => $revision->date()->timestamp])
            ->assertOk();

        $this->assertTrue($model->hasWorkingCopy());
    }

    #[Test]
    public function user_without_edit_permission_cant_restore_revision()
    {
        $model = Post::factory()->create();
        $revision = tap($model->makeRevision())->save();

        Role::make('test')->addPermission('access cp')->addPermission('view post')->save();

        $this
            ->actingAs(User::make()->assignRole('test')->save())
            ->postJson($model->runwayRestoreRevisionUrl(), ['revision' => $revision->date()->timestamp])
            ->assertForbidden();

        $this->assertFalse($model->hasWorkingCopy());
    }

    #[Test]
    public function cant_restore_revision_that_does_not_exist()
    {
        $model = Post::factory()->create();

        $this
            ->actingAs(User::make()->makeSuper()->save())
            ->postJson($model->runwayRestoreRevisionUrl(), ['revision' => 'unknown'])
            ->assertNotFound();
    }
}
