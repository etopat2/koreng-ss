<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\SchoolOwnedModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Level extends SchoolOwnedModel
{
    protected function casts(): array
    {
        return parent::casts() + ['active' => 'boolean'];
    }

    public function classes(): HasMany { return $this->hasMany(SchoolClass::class); }
}
