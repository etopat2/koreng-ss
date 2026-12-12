<?php

declare(strict_types=1);

namespace App\Domain\Settings\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use BelongsToSchool, HasUlids;

    protected $fillable = ['group', 'key', 'value', 'school_id', 'version'];

    protected function casts(): array
    {
        return ['value' => 'json', 'version' => 'integer'];
    }
}
