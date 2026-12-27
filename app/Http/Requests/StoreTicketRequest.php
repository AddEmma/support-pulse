<?php

namespace App\Http\Requests;

use App\Enums\SupportTier;
use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:180'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:160'],
            'channel' => ['nullable', Rule::in(['email', 'telegram', 'api', 'webhook'])],
            'body' => ['required', 'string', 'max:5000'],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'tier' => ['nullable', Rule::enum(SupportTier::class)],
            'run_triage' => ['nullable', 'boolean'],
        ];
    }
}
