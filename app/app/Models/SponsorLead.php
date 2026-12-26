<?php

namespace App\Models;

use Database\Factories\SponsorLeadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Someone who wants to sponsor and left their email on the billboard.
 */
#[Fillable(['email', 'contacted_at'])]
class SponsorLead extends Model
{
    /** @use HasFactory<SponsorLeadFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contacted_at' => 'datetime',
        ];
    }
}
