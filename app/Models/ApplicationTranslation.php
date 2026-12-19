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

    public function experiences(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationExperience::class, 'application_translation_id')->orderBy('position');
    }

    public function faqs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationFaq::class, 'application_translation_id')->orderBy('position');
    }

    public function updates(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ApplicationUpdate::class, 'application_translation_id')->orderBy('position');
    }
}
