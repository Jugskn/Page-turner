<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Support\Facades\Cache;

class CategoryApiController extends Controller
{
    public function index()
    {
        return Cache::remember('api.categories', 600, fn () => Category::withCount('books')->orderBy('name')->get());
    }
}
