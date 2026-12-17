<?php

namespace App\Http\Requests\Reports;

use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of the project expense report (T-18): the project (required, not archived) and an
 * optional date range.
 */
class ProjectExpenseReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('reports.export');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'project' => ['required', 'integer', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }

    public function chosenProject(): Project
    {
        return Project::query()->findOrFail($this->integer('project'));
    }
}
