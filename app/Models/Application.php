<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    protected $fillable = [
        'content_id', 'developer_name', 'version', 'package_identifier', 'platforms',
        'view_count', 'installation_count', 'total_votes', 'average_rating', 'prayer_translations',
    ];

    protected function casts(): array
    {
        return [
            'platforms' => 'array', 'view_count' => 'integer', 'installation_count' => 'integer',
            'total_votes' => 'integer', 'average_rating' => 'decimal:2', 'prayer_translations' => 'array',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function linkedContent(): BelongsToMany
    {
        return $this->belongsToMany(Content::class, 'content_applications')->withTimestamps();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ApplicationTranslation::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(ApplicationDownload::class)->orderBy('position');
    }

    public function storeRatings(): HasMany
    {
        return $this->hasMany(ApplicationStoreRating::class)->orderBy('position');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ApplicationReport::class)->latest();
    }
}
