<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class School extends Model
{
    use HasUlids, SoftDeletes;

    protected $fillable = ['name', 'motto', 'established_year', 'village', 'parish', 'sub_county', 'district', 'country', 'version'];

    protected function casts(): array
    {
        return ['established_year' => 'integer', 'version' => 'integer'];
    }

    public static function current(): ?self
    {
        $id = config('kss.school_id');
        if (is_string($id) && $id !== '') {
            return static::query()->find($id);
        }

        return static::query()->orderBy('id')->first();
    }

    public static function currentId(): ?string
    {
        return static::current()?->getKey();
    }
}
