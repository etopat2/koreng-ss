<?php

declare(strict_types=1);

namespace App\Domain\Fees\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProviderTransaction extends Model
{
    use BelongsToSchool, HasUlids, SoftDeletes;

    protected $fillable = ['school_id', 'provider', 'transaction_kind', 'provider_receipt_number', 'student_code', 'amount_minor', 'currency', 'provider_paid_at', 'completion_status', 'state', 'provider_payload', 'version'];

    protected function casts(): array
    {
        return ['provider_payload' => 'array', 'provider_paid_at' => 'datetime', 'amount_minor' => 'integer', 'version' => 'integer'];
    }
}
