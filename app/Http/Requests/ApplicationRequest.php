<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplicationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'request_key' => 'required|uuid',
            'version' => $this->isMethod('post') ? 'prohibited' : 'required|integer|min:1',
            'company' => 'required|string|max:250', 'position' => 'required|string|max:250',
            'status' => ['required', Rule::in(array_keys(Application::LABELS))],
            'applied_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.now($this->user()->timezone)->toDateString()],
            'url' => 'nullable|url:http,https|max:2048', 'job_code' => 'nullable|string|max:180',
            'source' => 'nullable|string|max:180', 'location' => 'nullable|string|max:255',
            'work_mode' => 'nullable|in:Remote,Hybrid,On-site',
            'job_description' => 'nullable|string|max:50000', 'notes' => 'nullable|string|max:10000',
            'salary_text' => 'nullable|string|max:255',
            'salary_min' => 'nullable|numeric|decimal:0,2|min:0|max:99999999999999',
            'salary_max' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999999999', Rule::when($this->filled('salary_min'), 'gte:salary_min')],
            'currency' => 'required_with:salary_min,salary_max|nullable|in:VND,USD',
            'period' => 'required_with:salary_min,salary_max|nullable|in:hour,month,year',
            'deadline_at' => 'nullable|date_format:Y-m-d\TH:i',
            'next_action' => 'required_with:next_action_at|nullable|string|max:255',
            'next_action_at' => 'nullable|date_format:Y-m-d\TH:i',
            'response' => 'sometimes|boolean', 'cancel_interviews' => 'sometimes|boolean',
        ];
    }
}
