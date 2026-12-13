<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Activitylog\Models\Activity;

/** @mixin Activity */
class AuditEntry extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event' => $this->event,
            'description' => $this->description,
            'causer_id' => $this->causer_id,
            'causer_name' => $this->causer?->getAttribute('name'),
            'created_at' => $this->created_at?->toIso8601String(),
            'properties' => $this->properties,
        ];
    }
}
