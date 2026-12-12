<?php

declare(strict_types=1);

namespace App\Domain\Settings\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'school_id'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
