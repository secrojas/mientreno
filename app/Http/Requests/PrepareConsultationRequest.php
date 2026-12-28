<?php

namespace App\Http\Requests;

use App\Enums\TrainingReportPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrepareConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('appointment')->user_id === $this->user()->id;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'questions' => ['nullable', 'string', 'max:2000'],
            'document_ids' => ['sometimes', 'array'],
            'document_ids.*' => [Rule::exists('medical_documents', 'id')->where('user_id', $this->user()->id)],
            'training_period_months' => ['nullable', Rule::enum(TrainingReportPeriod::class)],
            'share' => ['sometimes', 'boolean'],
        ];
    }
}
