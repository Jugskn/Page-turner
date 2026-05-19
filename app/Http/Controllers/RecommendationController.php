<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateUserRecommendationsJob;
use App\Models\AiRecommendation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class RecommendationController extends Controller
{
    public function refresh(): RedirectResponse
    {
        $user = Auth::user();

        Cache::forget("ai.recommendations.user.{$user->id}");

        AiRecommendation::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'status' => 'queued',
                'summary' => 'Generating personalized recommendations…',
                'book_ids' => [],
            ]
        );

        GenerateUserRecommendationsJob::dispatch($user->id);

        return back()->with('status', 'AI recommendations are being prepared. Refresh shortly.');
    }
}
