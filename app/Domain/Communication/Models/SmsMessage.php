<?php

declare(strict_types=1);

namespace App\Domain\Communication\Models;

use App\Support\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SmsMessage extends Model
{
    use BelongsToSchool, HasUlids, SoftDeletes;

    protected $fillable = ['school_id', 'created_by', 'recipient', 'message', 'event', 'status', 'segments', 'cost_estimate_ugx', 'attempts', 'provider_message_id', 'failure_reason', 'delivery_report_id', 'version'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'segments' => 'integer', 'cost_estimate_ugx' => 'integer', 'attempts' => 'integer', 'version' => 'integer'];
    }
}
