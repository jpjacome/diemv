<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Something for sale in «Bottega by DIEM V». «Compra ya» opens a WhatsApp chat with the item already written.
 */
#[Fillable(['name', 'description', 'price', 'photo_path', 'is_published', 'sort'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Product $product) => $product->photo_path && Storage::disk('public')->delete($product->photo_path));
    }

    /**
     * Published, in the team's order.
     *
     * @param  Builder<Product>  $query
     */
    public function scopeForPage(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderBy('id');
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /**
     * «$25» or «$25,50».
     */
    public function priceLabel(): string
    {
        $price = (float) $this->price;

        return '$'.number_format($price, fmod($price, 1.0) === 0.0 ? 0 : 2, ',', '.');
    }

    /**
     * The WhatsApp chat with the team, the item already in the message; null until they set their number.
     */
    public function whatsappUrl(): ?string
    {
        $number = Setting::whatsappNumber();

        return $number ? "https://wa.me/{$number}?text=".rawurlencode("Hola, quiero comprar: {$this->name} ({$this->priceLabel()})") : null;
    }
}
