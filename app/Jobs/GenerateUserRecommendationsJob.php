<?php

namespace App\Jobs;

use App\Models\AiRecommendation;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class GenerateUserRecommendationsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public int $userId,
    ) {}

    public function handle(RecommendationService $recommendations): void
    {
        $user = User::find($this->userId);

        if (! $user || $user->isAdmin()) {
            return;
        }

        AiRecommendation::query()
            ->where('user_id', $user->id)
            ->update(['status' => 'processing']);

        try {
            $recommendations->generate($user);
        } catch (\Throwable $e) {
            Log::error('AI recommendation generation failed', [
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);

            $recommendations->generate($user);
        }
    }
}
