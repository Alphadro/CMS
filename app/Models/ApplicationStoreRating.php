<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationStoreRating extends Model
{
    protected $fillable = ['application_id', 'store', 'rating', 'total_votes', 'source_url', 'position'];

    protected function casts(): array
    {
        return ['rating' => 'decimal:2', 'total_votes' => 'integer', 'position' => 'integer'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
