<?php

namespace StatamicRadPack\Runway\Tests\GraphQL;

use PHPUnit\Framework\Attributes\Test;
use StatamicRadPack\Runway\Tests\Fixtures\Models\Post;
use StatamicRadPack\Runway\Tests\TestCase;

class ResourceIndexQueryTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('statamic.graphql.enabled', true);
        $app['config']->set('runway.resources.'.Post::class.'.graphql', true);
    }

    #[Test]
    public function it_filters_on_allowed_filters()
    {
        config()->set('statamic.graphql.resources.runway', [
            'posts' => ['allowed_filters' => ['title']],
        ]);

        $post = Post::factory()->create(['title' => 'Test One']);
        Post::factory()->create(['title' => 'Test Two']);

        $query = <<<'GQL'
{
    posts(filter: {title: {contains: "one"}}) {
        data {
            id
        }
    }
}
GQL;

        $this
            ->post('/graphql', ['query' => $query])
            ->assertOk()
            ->assertExactJson(['data' => ['posts' => ['data' => [
                ['id' => $post->id],
            ]]]]);
    }

    #[Test]
    public function it_filters_on_resource_fields_when_allowed_filters_arent_configured()
    {
        $post = Post::factory()->create(['title' => 'Test One', 'sort_order' => 1]);
        Post::factory()->create(['title' => 'Test One', 'sort_order' => 2]);
        Post::factory()->create(['title' => 'Test Two', 'sort_order' => 1]);

        $query = <<<'GQL'
{
    posts(filter: {title: {contains: "one"}, sort_order: 1}) {
        data {
            id
        }
    }
}
GQL;

        $this
            ->post('/graphql', ['query' => $query])
            ->assertOk()
            ->assertExactJson(['data' => ['posts' => ['data' => [
                ['id' => $post->id],
            ]]]]);
    }

    #[Test]
    public function it_doesnt_filter_on_forbidden_filters()
    {
        config()->set('statamic.graphql.resources.runway', [
            'posts' => ['allowed_filters' => ['title']],
        ]);

        Post::factory()->create(['slug' => 'test-one']);

        $query = <<<'GQL'
{
    posts(filter: {slug: {starts_with: "test"}}) {
        data {
            id
        }
    }
}
GQL;

        $this
            ->post('/graphql', ['query' => $query])
            ->assertOk()
            ->assertJson(['errors' => [[
                'message' => 'validation',
                'extensions' => [
                    'validation' => ['filter' => ['Forbidden: slug']],
                ],
            ]]])
            ->assertJsonMissingPath('data.posts.data');
    }

    #[Test]
    public function it_doesnt_return_unpublished_models_when_published_isnt_an_allowed_filter()
    {
        Post::factory()->unpublished()->create();

        $query = <<<'GQL'
{
    posts(filter: {published: false}) {
        data {
            id
        }
    }
}
GQL;

        $this
            ->post('/graphql', ['query' => $query])
            ->assertOk()
            ->assertJson(['errors' => [[
                'message' => 'validation',
                'extensions' => [
                    'validation' => ['filter' => ['Forbidden: published']],
                ],
            ]]])
            ->assertJsonMissingPath('data.posts.data');
    }

    #[Test]
    public function it_returns_unpublished_models_when_published_is_an_allowed_filter()
    {
        config()->set('statamic.graphql.resources.runway', [
            'posts' => ['allowed_filters' => ['published']],
        ]);

        Post::factory()->create();
        $unpublished = Post::factory()->unpublished()->create();

        $query = <<<'GQL'
{
    posts(filter: {published: false}) {
        data {
            id
        }
    }
}
GQL;

        $this
            ->post('/graphql', ['query' => $query])
            ->assertOk()
            ->assertExactJson(['data' => ['posts' => ['data' => [
                ['id' => $unpublished->id],
            ]]]]);
    }
}
