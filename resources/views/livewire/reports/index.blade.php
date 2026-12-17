{{-- Reports (T-18): the attendance report and the project expense report, each downloaded as Excel or PDF. Not a table, so not paginated. --}}
<div class="flex flex-col gap-6">
    <x-page-header :title="__('Reports')" :description="__('Download attendance and project expense reports as Excel or PDF. Project totals match the project page.')" />

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Attendance report --}}
        <section class="flex flex-col rounded-card bg-white shadow-card ring-1 ring-brand-navy/5" data-test="attendance-report">
            <div class="flex items-start gap-3 border-b border-zinc-100 px-4 py-4 sm:px-6">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-tint text-brand-blue" aria-hidden="true">
                    <flux:icon icon="clock" class="size-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="font-semibold text-brand-navy">{{ __('Attendance report') }}</h2>
                    <p class="mt-0.5 text-sm text-zinc-500">{{ __('Every attendance by date and employee: project, clock in, clock out and status.') }}</p>
                </div>
            </div>

            <div class="flex flex-1 flex-col gap-4 px-4 py-4 sm:px-6">
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input type="date" wire:model.live="attendanceFrom" :label="__('From')" required data-test="attendance-from" />
                    <flux:input type="date" wire:model.live="attendanceTo" :label="__('To')" required data-test="attendance-to" />
                </div>

                <x-searchable-select
                    model="attendanceUser"
                    :value="$attendanceUser"
                    :options="$this->employeeOptions"
                    :empty-label="__('All employees')"
                    :placeholder="__('All employees')"
                    :search-placeholder="__('Search name or employee no.')"
                    :label="__('Employee')"
                    data-test="attendance-employee"
                />
                @error('attendanceUser') <flux:text class="text-sm text-danger">{{ $message }}</flux:text> @enderror

                <flux:select wire:model.live="attendanceProject" :label="__('Project')" data-test="attendance-project">
                    <flux:select.option value="">{{ __('All projects') }}</flux:select.option>
                    @foreach ($this->projects as $project)
                        <flux:select.option :value="$project->id">{{ $project->code }} · {{ $project->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                @if ($attendanceUser !== '' || $attendanceProject !== '' || [$attendanceFrom, $attendanceTo] !== $thisMonth)
                    <div>
                        <button type="button" wire:click="clearAttendanceFilters" class="text-xs font-medium text-brand-blue hover:text-brand-blue-dark hover:underline" data-test="attendance-clear">
                            {{ __('Clear filters') }}
                        </button>
                    </div>
                @endif

                <p class="text-xs text-zinc-500">{{ __('Void attendance is left out.') }}</p>

                <div class="mt-auto flex flex-col gap-2 pt-2 sm:flex-row">
                    <flux:button icon="table-cells" class="btn-accent" wire:click="export('attendance', 'xlsx')" data-test="attendance-xlsx">{{ __('Download Excel') }}</flux:button>
                    <flux:button icon="document-arrow-down" wire:click="export('attendance', 'pdf')" data-test="attendance-pdf">{{ __('Download PDF') }}</flux:button>
                </div>
            </div>
        </section>

        {{-- Project expense report --}}
        <section class="flex flex-col rounded-card bg-white shadow-card ring-1 ring-brand-navy/5" data-test="project-expense-report">
            <div class="flex items-start gap-3 border-b border-zinc-100 px-4 py-4 sm:px-6">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-tint text-brand-blue" aria-hidden="true">
                    <flux:icon icon="building-office-2" class="size-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="font-semibold text-brand-navy">{{ __('Project expense report') }}</h2>
                    <p class="mt-0.5 text-sm text-zinc-500">{{ __('Labor, materials, running expenses and budget used, with labor by worker and every material purchase with its markup.') }}</p>
                </div>
            </div>

            <div class="flex flex-1 flex-col gap-4 px-4 py-4 sm:px-6">
                <flux:select wire:model.live="expenseProject" :label="__('Project')" :placeholder="__('Select project')" required data-test="expense-project">
                    @foreach ($this->projects as $project)
                        <flux:select.option :value="$project->id">{{ $project->code }} · {{ $project->name }}</flux:select.option>
                    @endforeach
                </flux:select>

                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input type="date" wire:model.live="expenseFrom" :label="__('From')" data-test="expense-from" />
                    <flux:input type="date" wire:model.live="expenseTo" :label="__('To')" data-test="expense-to" />
                </div>
                <flux:text class="text-xs">{{ __('Leave the dates empty for all dates.') }}</flux:text>

                @if ($expenseProject !== '' || $expenseFrom !== '' || $expenseTo !== '')
                    <div>
                        <button type="button" wire:click="clearExpenseFilters" class="text-xs font-medium text-brand-blue hover:text-brand-blue-dark hover:underline" data-test="expense-clear">
                            {{ __('Clear filters') }}
                        </button>
                    </div>
                @endif

                <div class="mt-auto flex flex-col gap-2 pt-2 sm:flex-row">
                    <flux:button icon="table-cells" class="btn-accent" wire:click="export('project-expenses', 'xlsx')" data-test="expense-xlsx">{{ __('Download Excel') }}</flux:button>
                    <flux:button icon="document-arrow-down" wire:click="export('project-expenses', 'pdf')" data-test="expense-pdf">{{ __('Download PDF') }}</flux:button>
                </div>
            </div>
        </section>
    </div>
</div>
