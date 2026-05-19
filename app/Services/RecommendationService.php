<?php

namespace App\Services;

use App\Jobs\GenerateUserRecommendationsJob;
use App\Models\AiRecommendation;
use App\Models\Book;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AI\AIServiceManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class RecommendationService
{
    public const QUALIFYING_STATUSES = ['shipped', 'completed'];

    public function __construct(
        protected AIServiceManager $ai,
    ) {}

    public function ensureForUser(User $user): void
    {
        if ($user->isAdmin() || $this->purchasedBookIds($user)->isEmpty()) {
            return;
        }

        $record = AiRecommendation::query()->where('user_id', $user->id)->first();

        if ($record && $record->status === 'ready' && $record->isFresh()) {
            return;
        }

        if ($record && in_array($record->status, ['queued', 'processing'], true)) {
            return;
        }

        if (config('queue.default') === 'sync') {
            $this->generate($user);

            return;
        }

        AiRecommendation::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'status' => 'queued',
                'summary' => 'Generating personalized recommendations…',
                'book_ids' => [],
            ]
        );

        GenerateUserRecommendationsJob::dispatch($user->id);
    }

    public function getDisplayRecord(User $user): ?AiRecommendation
    {
        return AiRecommendation::query()->where('user_id', $user->id)->first();
    }

    public function resolveForDashboard(User $user): array
    {
        $record = $this->getDisplayRecord($user);

        if ($record && $record->status === 'ready' && $record->isFresh() && ! empty($record->book_ids)) {
            return [
                'record' => $record,
                'books' => $this->getRecommendedBooks($user),
            ];
        }

        if ($this->purchasedBookIds($user)->isEmpty()) {
            return ['record' => $record, 'books' => collect()];
        }

        $profile = $this->buildUserProfile($user);
        $candidates = $this->candidateBooks($user);

        if ($candidates->isEmpty()) {
            return ['record' => $record, 'books' => collect()];
        }

        [$bookIds, $summary] = $this->ruleBasedPick($candidates, $profile);
        $books = $this->booksByIds($bookIds);

        if (! $record || $record->status === 'failed') {
            $record = $this->storeRecommendation($user, $bookIds, $summary, 'rules', 0.65);
        }

        return [
            'record' => $record,
            'books' => $books,
            'preview_summary' => in_array($record?->status, ['queued', 'processing'], true) ? $summary : null,
        ];
    }

    public function getForUser(User $user): ?AiRecommendation
    {
        $cacheKey = "ai.recommendations.user.{$user->id}";

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return $cached instanceof AiRecommendation ? $cached : null;
        }

        $record = AiRecommendation::query()
            ->where('user_id', $user->id)
            ->where('status', 'ready')
            ->first();

        if ($record && $record->isFresh()) {
            Cache::put($cacheKey, $record, config('ai.recommendations.cache_ttl', 86400));

            return $record;
        }

        return null;
    }

    public function getRecommendedBooks(User $user): Collection
    {
        $record = $this->getForUser($user);

        if (! $record || empty($record->book_ids)) {
            return collect();
        }

        return $this->booksByIds($record->book_ids);
    }

    public function generate(User $user): AiRecommendation
    {
        $candidates = $this->candidateBooks($user);
        $profile = $this->buildUserProfile($user);

        if ($candidates->isEmpty()) {
            return $this->storeRecommendation($user, [], $this->fallbackSummary($user), 'rules', 0.5);
        }

        if (! $this->hasAiProviders()) {
            [$bookIds, $summary] = $this->ruleBasedPick($candidates, $profile);

            return $this->storeRecommendation($user, $bookIds, $summary, 'rules', 0.7);
        }

        try {
            $prompt = $this->buildPrompt($user, $profile, $candidates);
            $response = $this->ai->generate('recommendations', $prompt, ['user_id' => $user->id]);
            [$bookIds, $summary, $confidence] = $this->parseAiResponse($response->content, $candidates);

            if ($bookIds === []) {
                [$bookIds, $summary] = $this->ruleBasedPick($candidates, $profile);
                $confidence = 0.75;
                $provider = 'rules';
            } else {
                $provider = $response->provider;
            }

            return $this->storeRecommendation($user, $bookIds, $summary, $provider, $confidence);
        } catch (\Throwable) {
            [$bookIds, $summary] = $this->ruleBasedPick($candidates, $profile);

            return $this->storeRecommendation($user, $bookIds, $summary, 'rules', 0.7);
        }
    }

    protected function hasAiProviders(): bool
    {
        return $this->ai->isAvailable('openai')
            || $this->ai->isAvailable('gemini')
            || $this->ai->isAvailable('ollama');
    }

    protected function purchasedBookIds(User $user): Collection
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q
                ->where('user_id', $user->id)
                ->whereIn('status', self::QUALIFYING_STATUSES))
            ->pluck('book_id')
            ->unique()
            ->values();
    }

    protected function candidateBooks(User $user): Collection
    {
        $limit = config('ai.recommendations.candidate_limit', 30);
        $purchasedIds = $this->purchasedBookIds($user);

        $categoryIds = Book::query()
            ->whereIn('id', $purchasedIds)
            ->pluck('category_id')
            ->countBy()
            ->sortDesc()
            ->keys();

        $query = Book::query()
            ->select(['id', 'title', 'author', 'price', 'category_id', 'is_bestseller', 'format'])
            ->with(['category:id,name'])
            ->where('is_active', true)
            ->where('status', 'available')
            ->whereNotIn('id', $purchasedIds);

        if ($categoryIds->isNotEmpty()) {
            $query->whereIn('category_id', $categoryIds->take(5));
        } else {
            $query->where('is_bestseller', true);
        }

        $candidates = $query
            ->orderByDesc('is_bestseller')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        if ($candidates->count() < config('ai.recommendations.result_limit', 6)) {
            $extra = Book::query()
                ->select(['id', 'title', 'author', 'price', 'category_id', 'is_bestseller', 'format'])
                ->with(['category:id,name'])
                ->where('is_active', true)
                ->where('status', 'available')
                ->whereNotIn('id', $purchasedIds)
                ->whereNotIn('id', $candidates->pluck('id'))
                ->orderByDesc('is_bestseller')
                ->limit($limit - $candidates->count())
                ->get();

            $candidates = $candidates->merge($extra);
        }

        return $candidates;
    }

    protected function buildUserProfile(User $user): array
    {
        $orders = $user->orders()
            ->whereIn('status', self::QUALIFYING_STATUSES)
            ->with(['items.book.category'])
            ->latest('placed_at')
            ->limit(15)
            ->get();

        $categories = [];
        $categoryIds = [];
        $authors = [];
        $purchasedTitles = [];

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                if (! $item->book) {
                    continue;
                }
                $categories[] = $item->book->category?->name;
                $categoryIds[] = $item->book->category_id;
                $authors[] = $item->book->author;
                $purchasedTitles[] = $item->book->title;
            }
        }

        $categoryWeights = array_count_values(array_filter($categoryIds));
        arsort($categoryWeights);

        $reviews = $user->reviews()->with('book')->latest()->limit(10)->get();
        $highRated = $reviews->where('rating', '>=', 4)
            ->map(fn ($r) => $r->book?->title)
            ->filter()
            ->values()
            ->all();

        $lowRatedCategories = $reviews->where('rating', '<=', 2)
            ->map(fn ($r) => $r->book?->category_id)
            ->filter()
            ->unique()
            ->all();

        return [
            'categories' => array_values(array_unique(array_filter($categories))),
            'category_weights' => $categoryWeights,
            'authors' => array_values(array_unique(array_filter($authors))),
            'purchased_titles' => array_values(array_unique($purchasedTitles)),
            'high_rated_titles' => $highRated,
            'avoid_category_ids' => $lowRatedCategories,
            'completed_order_count' => $orders->where('status', 'completed')->count(),
            'order_count' => $orders->count(),
        ];
    }

    protected function buildPrompt(User $user, array $profile, Collection $candidates): string
    {
        $candidatePayload = $candidates->map(fn (Book $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'author' => $b->author,
            'category' => $b->category?->name,
            'price' => (float) $b->price,
        ])->values()->all();

        $limit = config('ai.recommendations.result_limit', 6);

        return <<<PROMPT
Recommend books for PageTurner customer "{$user->name}" based on REAL purchase history.
Completed/shipped orders: {$profile['order_count']} (completed: {$profile['completed_order_count']}).
Already purchased (do NOT recommend these): {$this->json($profile['purchased_titles'])}
Top categories from purchases: {$this->json($profile['categories'])}
Favorite authors: {$this->json($profile['authors'])}
Highly rated titles: {$this->json($profile['high_rated_titles'])}
Choose exactly {$limit} book IDs ONLY from the candidates JSON below.
Respond with ONLY valid JSON:
{"book_ids":[1,2,3],"summary":"2 sentence personalized explanation referencing their purchase history","confidence":0.85}
Candidates:
{$this->json($candidatePayload)}
PROMPT;
    }

    protected function parseAiResponse(string $content, Collection $candidates): array
    {
        if (preg_match('/\{[\s\S]*\}/', $content, $matches)) {
            $content = $matches[0];
        }

        $data = json_decode($content, true);

        if (! is_array($data)) {
            return [[], '', 0.0];
        }

        $allowed = $candidates->pluck('id')->all();
        $bookIds = array_values(array_intersect(
            array_map('intval', $data['book_ids'] ?? []),
            $allowed
        ));
        $bookIds = array_slice($bookIds, 0, config('ai.recommendations.result_limit', 6));
        $summary = trim((string) ($data['summary'] ?? ''));
        $confidence = min(1, max(0, (float) ($data['confidence'] ?? 0.75)));

        return [$bookIds, $summary, $confidence];
    }

    protected function ruleBasedPick(Collection $candidates, array $profile): array
    {
        $limit = config('ai.recommendations.result_limit', 6);
        $weights = $profile['category_weights'] ?? [];
        $authors = $profile['authors'] ?? [];
        $avoid = $profile['avoid_category_ids'] ?? [];

        $ranked = $candidates->sortByDesc(function (Book $book) use ($weights, $authors, $avoid) {
            if (in_array($book->category_id, $avoid, true)) {
                return -100;
            }

            $score = ($weights[$book->category_id] ?? 0) * 10;
            if (in_array($book->author, $authors, true)) {
                $score += 8;
            }
            if ($book->is_bestseller) {
                $score += 3;
            }

            return $score;
        });

        $bookIds = $ranked->take($limit)->pluck('id')->all();
        $topCategory = array_key_first($weights) !== null
            ? ($profile['categories'][0] ?? 'your favorite genres')
            : 'your favorite genres';
        $summary = count($profile['purchased_titles'] ?? []) > 0
            ? 'Based on books you bought in '.($profile['categories'][0] ?? $topCategory).', we selected titles from similar categories and authors you already enjoy.'
            : 'Popular picks selected for you from our catalog.';

        return [$bookIds, $summary];
    }

    protected function booksByIds(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return Book::query()
            ->select(['id', 'title', 'author', 'price', 'category_id', 'is_bestseller'])
            ->with(['category:id,name,slug'])
            ->whereIn('id', $ids)
            ->where('is_active', true)
            ->where('status', 'available')
            ->get()
            ->sortBy(fn (Book $book) => array_search($book->id, $ids, true))
            ->values();
    }

    protected function storeRecommendation(
        User $user,
        array $bookIds,
        string $summary,
        string $provider,
        float $confidence,
    ): AiRecommendation {
        $ttl = config('ai.recommendations.cache_ttl', 86400);
        $now = now();

        $record = AiRecommendation::updateOrCreate(
            ['user_id' => $user->id],
            [
                'book_ids' => $bookIds,
                'summary' => $summary ?: $this->fallbackSummary($user),
                'provider' => $provider,
                'confidence' => $confidence,
                'status' => 'ready',
                'generated_at' => $now,
                'expires_at' => $now->copy()->addSeconds($ttl),
            ]
        );

        Cache::forget("ai.recommendations.user.{$user->id}");
        Cache::put("ai.recommendations.user.{$user->id}", $record, $ttl);

        return $record;
    }

    protected function fallbackSummary(User $user): string
    {
        return "Hi {$user->name}, explore these picks curated from your reading history at PageTurner.";
    }

    protected function json(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '[]';
    }
}
