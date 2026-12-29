<?php

namespace App\Http\Requests\Mail;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $maxKb = (int) config('bel.uploads.max_size_kb', 10240);
        $isSend = $this->input('action', 'send') === 'send';

        return [
            'action' => ['required', Rule::in(['send', 'draft'])],
            'to_ids' => [$isSend ? 'required' : 'nullable', 'array', 'max:50'],
            'to_ids.*' => ['integer', 'exists:users,id'],
            'cc_ids' => ['nullable', 'array', 'max:50'],
            'cc_ids.*' => ['integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'min:1', 'max:220'],
            'body' => ['required', 'string', 'max:20000'],
            'parent_message_id' => ['nullable', 'exists:messages,id'],
            'is_forwarded' => ['nullable', 'boolean'],
            'attachment' => ['nullable', 'file', "max:{$maxKb}"],
        ];
    }
}
