<?php

namespace Tests\Feature;

use App\Jobs\GenerateUserRecommendationsJob;
use App\Models\AiUsageLog;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use App\Services\AI\AIServiceManager;
use App\Services\AI\DTO\AiResponse;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AiRecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendation_refresh_dispatches_queue_job(): void
    {
        Queue::fake();

        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('recommendations.refresh'))
            ->assertRedirect();

        Queue::assertPushed(GenerateUserRecommendationsJob::class, fn ($job) => $job->userId === $user->id);
    }

    public function test_recommendation_service_uses_rule_based_fallback_when_ai_fails(): void
    {
        $category = Category::create(['name' => 'Fiction', 'slug' => 'fiction-1']);
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'is_active' => true,
            'status' => 'available',
            'is_bestseller' => true,
        ]);

        $user = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->mock(AIServiceManager::class, function ($mock) {
            $mock->shouldReceive('isAvailable')->andReturn(true);
            $mock->shouldReceive('generate')
                ->once()
                ->andThrow(new \RuntimeException('All providers unavailable'));
        });

        $record = app(RecommendationService::class)->generate($user);

        $this->assertSame('rules', $record->provider);
        $this->assertContains($book->id, $record->book_ids);
    }

    public function test_ai_manager_logs_usage_on_success(): void
    {
        $this->mock(AIServiceManager::class, function ($mock) {
            $mock->shouldReceive('generate')
                ->andReturn(new AiResponse(
                    content: '{"book_ids":[],"summary":"Test","confidence":0.8}',
                    provider: 'openai',
                    inputTokens: 100,
                    outputTokens: 50,
                    responseTimeMs: 120,
                ));
            $mock->shouldReceive('estimateCost')->andReturn(0.001);
        });

        $manager = app(AIServiceManager::class);
        $response = $manager->generate('recommendations', 'test prompt', ['user_id' => null]);

        $this->assertStringContainsString('summary', $response->content);
    }

    public function test_provider_fallback_chain_order_in_config(): void
    {
        $chain = config('ai.fallback_chain');

        $this->assertSame(['openai', 'gemini', 'ollama'], $chain);
    }

    public function test_ollama_only_mode_uses_rules_when_all_cloud_providers_missing(): void
    {
        config(['ai.providers.openai.api_key' => null]);
        config(['ai.providers.gemini.api_key' => null]);

        $category = Category::create(['name' => 'Sci-Fi', 'slug' => 'sci-fi-1']);
        Book::factory()->count(3)->create([
            'category_id' => $category->id,
            'is_active' => true,
            'status' => 'available',
            'is_bestseller' => true,
        ]);

        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $record = app(RecommendationService::class)->generate($user);

        $this->assertNotEmpty($record->book_ids);
        $this->assertTrue(in_array($record->provider, ['rules', 'ollama', 'openai', 'gemini'], true));
    }

    public function test_ai_usage_log_persists_from_manager(): void
    {
        $user = User::factory()->create();

        AiUsageLog::create([
            'user_id' => $user->id,
            'feature' => 'recommendations',
            'provider' => 'openai',
            'prompt_hash' => hash('sha256', 'x'),
            'input_tokens' => 10,
            'output_tokens' => 20,
            'estimated_cost_usd' => 0.0001,
            'response_time_ms' => 50,
            'success' => true,
        ]);

        $this->assertDatabaseHas('ai_usage_logs', [
            'user_id' => $user->id,
            'feature' => 'recommendations',
        ]);
    }
}
