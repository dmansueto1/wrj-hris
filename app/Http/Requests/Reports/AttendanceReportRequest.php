<?php

namespace App\Http\Requests\Reports;

use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters of the attendance report (T-18): a date range (required), and optionally one employee
 * (archived ones too) and one project.
 */
class AttendanceReportRequest extends FormRequest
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
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'user' => ['nullable', 'integer', 'exists:users,id'],
            'project' => ['nullable', 'integer', 'exists:projects,id'],
        ];
    }

    public function chosenUser(): ?User
    {
        return $this->filled('user') ? User::withTrashed()->findOrFail($this->integer('user')) : null;
    }

    public function chosenProject(): ?Project
    {
        return $this->filled('project') ? Project::withTrashed()->findOrFail($this->integer('project')) : null;
    }
}
