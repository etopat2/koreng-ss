<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradingScheme extends SchoolOwnedModel
{
    /** @return HasMany<GradingBand, $this> */
    public function bands(): HasMany
    {
        return $this->hasMany(GradingBand::class)->orderBy('sort_order');
    }

    /** @return HasMany<AggregationRule, $this> */
    public function aggregationRules(): HasMany
    {
        return $this->hasMany(AggregationRule::class);
    }

    protected function casts(): array
    {
        return parent::casts() + ['configuration' => 'array', 'active' => 'boolean'];
    }
}
