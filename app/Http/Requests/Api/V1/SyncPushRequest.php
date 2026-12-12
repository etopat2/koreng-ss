<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class SyncPushRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'device_id' => ['required', 'string', 'max:120'], 'client_time' => ['required', 'date'],
            'mutations' => ['present', 'array', 'max:50'], 'mutations.*.mid' => ['required', 'string', 'max:26'],
            'mutations.*.collection' => ['required', 'string'], 'mutations.*.record_id' => ['required', 'string', 'max:26'],
            'mutations.*.op' => ['required', 'in:create,update,delete'], 'mutations.*.fields' => ['sometimes', 'array'],
            'mutations.*.hlc' => ['sometimes', 'array'], 'mutations.*.hlc.*' => ['string', 'max:120'],
            'mutations.*.base_version' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
