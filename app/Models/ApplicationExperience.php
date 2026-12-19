<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationExperience extends Model
{
    protected $fillable = ['application_translation_id', 'display_name', 'source_store', 'rating', 'body', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['rating' => 'decimal:2', 'is_active' => 'boolean', 'position' => 'integer'];
    }

    public function translation(): BelongsTo
    {
        return $this->belongsTo(ApplicationTranslation::class, 'application_translation_id');
    }
}
