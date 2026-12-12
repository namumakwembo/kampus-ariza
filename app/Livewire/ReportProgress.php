<?php

namespace App\Livewire;

use App\Enums\ReportStatus;
use App\Models\CampusReport;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ReportProgress extends Component
{
    #[Locked]
    public int $reportId;

    public string $note = '';

    public function mount(CampusReport $report): void
    {
        $this->reportId = $report->id;
    }

    public function advance(string $target): void
    {
        $report = CampusReport::findOrFail($this->reportId);
        Gate::authorize('process', $report);

        $state = ReportStatus::tryFrom($target);
        if ($state === null) {
            $this->addError('progress', 'Geçerli bir sonraki durumu seçin.');

            return;
        }

        $this->note = trim($this->note);
        $this->validate(['note' => ['string', 'max:500']], ['note.max' => 'Görevli notu en fazla 500 karakter olabilir.']);
        $report->advanceTo($state, $this->note === '' ? null : $this->note);

        $this->reset('note');
        $this->resetValidation();
        session()->flash('progressNotice', 'Bildirim durumu güncellendi.');
    }

    public function render(): View
    {
        $report = CampusReport::findOrFail($this->reportId);
        Gate::authorize('view', $report);
        $isStaff = auth()->user()->isStaff();

        return view('livewire.report-progress', compact('report', 'isStaff'));
    }
}
