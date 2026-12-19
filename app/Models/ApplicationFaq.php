<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationFaq extends Model
{
    protected $fillable = ['application_translation_id', 'question', 'answer', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function translation(): BelongsTo
    {
        return $this->belongsTo(ApplicationTranslation::class, 'application_translation_id');
    }
}
