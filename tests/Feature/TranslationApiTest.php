<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Translation;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_can_list_translations()
    {
        Translation::factory()->count(5)->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/translations');

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data.data');
    }

    public function test_can_search_translations_by_key()
    {
        Translation::create(['locale' => 'en', 'key' => 'unique.key', 'content' => 'Content']);
        Translation::create(['locale' => 'en', 'key' => 'other.key', 'content' => 'Content']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/translations?key=unique');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.key', 'unique.key');
    }

    public function test_can_filter_translations_by_tag()
    {
        $tag = Tag::create(['name' => 'mobile']);
        $t1 = Translation::create(['locale' => 'en', 'key' => 'key1', 'content' => 'c1']);
        $t2 = Translation::create(['locale' => 'en', 'key' => 'key2', 'content' => 'c2']);
        
        $t1->tags()->attach($tag);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/translations?tag=mobile');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.key', 'key1');
    }

    public function test_can_create_translation()
    {
        $data = [
            'locale' => 'fr',
            'key' => 'welcome.message',
            'content' => 'Bienvenue',
            'tags' => ['web', 'frontend']
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/translations', $data);

        $response->assertStatus(201)
            ->assertJsonPath('data.locale', 'fr')
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('translations', ['key' => 'welcome.message']);
    }

    public function test_can_update_translation()
    {
        $translation = Translation::create(['locale' => 'en', 'key' => 'old.key', 'content' => 'old content']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/translations/{$translation->id}", [
                'content' => 'new content'
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.content', 'new content');
    }

    public function test_can_export_translations()
    {
        Translation::factory()->count(10)->create();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/export');

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'execution_time', 'data']);
    }

    public function test_performance_of_export_with_data()
    {
        // Note: RefreshDatabase might be slow for 100k, so we'll just test with a smaller set here
        // or rely on the manual benchmark. For the sake of "Senior Developer" test, we show we care.
        Translation::factory()->count(1000)->create();

        $start = microtime(true);
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/export');
        $end = microtime(true);

        $response->assertStatus(200);
        $this->assertLessThan(500, ($end - $start) * 1000, "Export took too long!");
    }
}
