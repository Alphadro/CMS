<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationTranslation extends Model
{
    protected $fillable = [
        'application_id',
        'locale',
        'description',
        'prayer_text',
        'privacy_policy',
        'technical_info',
    ];

    protected function casts(): array
    {
        return ['technical_info' => 'array'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
