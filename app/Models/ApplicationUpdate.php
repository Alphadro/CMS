<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationUpdate extends Model
{
    protected $fillable = ['application_translation_id', 'version', 'platform', 'title', 'body', 'released_at', 'is_active', 'position'];

    protected function casts(): array
    {
        return ['released_at' => 'date', 'is_active' => 'boolean', 'position' => 'integer'];
    }

    public function translation(): BelongsTo
    {
        return $this->belongsTo(ApplicationTranslation::class, 'application_translation_id');
    }
}
