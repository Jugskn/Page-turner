<?php

namespace App\Models;

use App\Concerns\Shardable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable;

class Book extends Model implements Auditable
{
    use AuditableTrait, HasFactory, Searchable, Shardable;

    protected $fillable = [
        'isbn',
        'title',
        'author',
        'publisher',
        'format',
        'description',
        'price',
        'stock',
        'category_id',
        'status',
        'is_active',
        'published_at',
        'publication_year',
        'is_bestseller',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_bestseller' => 'boolean',
            'published_at' => 'datetime',
            'publication_year' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('status', 'available');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function shouldBeSearchable(): bool
    {
        return (bool) $this->is_active && $this->status === 'available';
    }

    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'isbn' => $this->isbn,
            'title' => $this->title,
            'description' => $this->description,
            'author' => $this->author,
            'category_id' => $this->category_id,
            'is_active' => $this->is_active,
            'price' => (float) $this->price,
        ];
    }
}
