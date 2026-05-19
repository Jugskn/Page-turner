{{-- AI Recommendations --}}
<div class="pt-ai-panel p-6" role="region" aria-label="AI personalized recommendations">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <p class="text-xs font-medium text-emerald-700 uppercase tracking-wider">AI-powered</p>
            <h2 class="text-lg font-semibold text-gray-900">Recommended for You</h2>
        </div>
        @if ($user->hasVerifiedEmail())
            <form action="{{ route('recommendations.refresh') }}" method="POST">
                @csrf
                <button type="submit" class="btn-primary-sm px-4 py-2 rounded-md">
                    Refresh suggestions
                </button>
            </form>
        @endif
    </div>

    @if (isset($aiRecommendation) && $aiRecommendation && in_array($aiRecommendation->status, ['queued', 'processing']))
        <p class="text-sm text-gray-600 mb-3" aria-live="polite">
            Generating personalized recommendations from your order history…
        </p>
        @if ($recommendedBooks->isNotEmpty())
            <p class="text-sm text-gray-600 mb-3">
                <span class="inline-flex items-center rounded bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800 mr-1">Preview</span>
                {{ e($recommendationPreviewSummary ?? $aiRecommendation->summary) }}
            </p>
            <div class="grid sm:grid-cols-2 gap-3 opacity-90">
                @foreach ($recommendedBooks as $book)
                    <a href="{{ route('books.show', $book) }}" class="flex items-center gap-3 border border-emerald-100 rounded-md p-3 hover:bg-emerald-50/50 transition">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-gray-900 truncate">{{ $book->title }}</p>
                            <p class="text-xs text-gray-500">{{ $book->author }} · ₱{{ number_format($book->price, 0) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    @elseif ($recommendedBooks->isNotEmpty())
        <p class="text-sm text-gray-600 mb-4">
            <span class="inline-flex items-center rounded bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800 mr-1">AI-generated</span>
            {{ e($aiRecommendation->summary ?? '') }}
        </p>
        <div class="grid sm:grid-cols-2 gap-3">
            @foreach ($recommendedBooks as $book)
                <a href="{{ route('books.show', $book) }}" class="flex items-center gap-3 border border-gray-100 rounded-md p-3 hover:bg-emerald-50 transition">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-gray-900 truncate">{{ $book->title }}</p>
                        <p class="text-xs text-gray-500">{{ $book->author }} · ₱{{ number_format($book->price, 0) }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    @elseif ($totalOrders > 0)
        <p class="text-sm text-gray-600">We are preparing suggestions from your purchases. Click “Refresh suggestions” or check back shortly.</p>
    @else
        <p class="text-sm text-gray-500">{{ config('ai.graceful_message') }}</p>
        <p class="text-xs text-gray-400 mt-2">Place an order first so we can personalize recommendations from your reading history.</p>
    @endif
</div>
