<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'         => ['required', 'string', 'max:255'],
            'subject'      => ['required', 'string', 'max:255'],
            'content'      => ['required', 'string'],
            'channel'      => ['required', 'in:email,sms,zalo,push'],
            'target_type'  => ['required', 'in:all,selected'],
            'max_retries'  => ['required', 'integer', 'min:0', 'max:10'],
            'customer_ids' => ['required_if:target_type,selected', 'array'],
            'customer_ids.*' => ['integer', 'exists:customers,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_ids.required_if' => 'Vui lòng chọn ít nhất một khách hàng khi target_type là "selected".',
        ];
    }
}
