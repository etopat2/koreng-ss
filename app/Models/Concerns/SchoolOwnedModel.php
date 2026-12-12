<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class SchoolOwnedModel extends Model
{
    use BelongsToSchool, HasUlids, SoftDeletes;

    protected $guarded = ['id', 'school_id'];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }
}
