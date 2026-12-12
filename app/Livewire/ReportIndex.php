<?php

namespace App\Livewire;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\CampusReport;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class ReportIndex extends Component
{
    use WithPagination;

    public string $status = '';

    public string $type = '';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $user = auth()->user();
        $isStaff = $user->isStaff();
        $query = CampusReport::query();

        if (! $isStaff) {
            $query->whereBelongsTo($user, 'reporter');
        }

        $counts = $isStaff
            ? (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->get()->mapWithKeys(
                fn (CampusReport $group): array => [$group->status->value => (int) $group->total],
            ) : null;

        if ($status = ReportStatus::tryFrom($this->status)) {
            $query->where('status', $status->value);
        }

        if ($type = ReportType::tryFrom($this->type)) {
            $query->where('type', $type->value);
        }

        $reports = $query->with('reporter:id,name')->orderByDesc('created_at')->orderByDesc('id')->paginate(8);

        return view('livewire.report-index', compact('reports', 'counts', 'isStaff'));
    }
}
