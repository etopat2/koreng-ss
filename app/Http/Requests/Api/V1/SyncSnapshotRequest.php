<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SyncSnapshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['collection' => ['required', 'string'], 'page' => ['sometimes', 'string'], 'limit' => ['sometimes', 'integer', 'min:1', 'max:500']];
    }
}
