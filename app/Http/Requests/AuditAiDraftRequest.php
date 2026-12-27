<?php

namespace App\Http\Requests;

use App\Enums\AiAuditVerdict;
use App\Enums\AiFailureReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuditAiDraftRequest extends FormRequest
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
            'verdict' => ['required', Rule::in([AiAuditVerdict::Approved->value, AiAuditVerdict::NeedsFix->value])],
            'failure_reason' => ['nullable', 'required_if:verdict,needs_fix', Rule::enum(AiFailureReason::class)],
            'audit_notes' => ['nullable', 'string', 'max:1000'],
            'final_reply' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
