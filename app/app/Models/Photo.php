<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A photo in the About section's gallery.
 */
#[Fillable(['path', 'alt', 'sort'])]
class Photo extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Photo $photo) => Storage::disk('public')->delete($photo->path));
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
