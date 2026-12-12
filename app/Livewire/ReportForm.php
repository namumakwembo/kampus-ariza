<?php

namespace App\Livewire;

use App\Enums\ReportType;
use App\Models\CampusReport;
use App\Support\ReportPhotoStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ReportForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $reportId = null;

    public string $type = 'fault';

    public string $category = '';

    public string $building = '';

    public string $room = '';

    public string $title = '';

    public string $description = '';

    public $photo = null;

    public function mount(?CampusReport $report = null): void
    {
        if (! $report?->exists) {
            Gate::authorize('create', CampusReport::class);

            return;
        }

        Gate::authorize('update', $report);
        $this->reportId = $report->id;
        $this->type = $report->type->value;
        $this->category = $report->category;
        $this->building = $report->building;
        $this->room = $report->room;
        $this->title = $report->title;
        $this->description = $report->description;
    }

    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ReportType::class)],
            'category' => ['required', Rule::in(CampusReport::CATEGORIES)],
            'building' => ['required', 'string', 'max:80'],
            'room' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'min:5', 'max:1500'],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'extensions:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }

    protected function messages(): array
    {
        return [
            'type.*' => 'Bildirim türünü seçin.',
            'category.*' => 'Listeden bir kategori seçin.',
            'building.required' => 'Bina adını girin.',
            'room.required' => 'Oda numarasını veya alanı girin.',
            'title.required' => 'Kısa bir başlık girin.',
            'description.required' => 'Bildiriminizi kısaca açıklayın.',
            'description.min' => 'Açıklama en az 5 karakter olmalı.',
            'description.max' => 'Açıklama en fazla 1.500 karakter olabilir.',
            'photo.image' => 'Bir fotoğraf dosyası seçin.',
            'photo.extensions' => 'JPEG, PNG veya WebP formatında bir fotoğraf seçin.',
            'photo.mimetypes' => 'JPEG, PNG veya WebP formatında bir fotoğraf seçin.',
            'photo.max' => 'Fotoğraf en fazla 10 MB olabilir.',
            'photo.uploaded' => 'Fotoğraf yüklenemedi. En fazla 10 MB boyutunda bir fotoğraf seçin.',
        ];
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo');
    }

    public function clearPhoto(): void
    {
        $this->reset('photo');
        $this->resetValidation('photo');
    }

    public function save(ReportPhotoStorage $photos): void
    {
        $report = $this->reportId === null ? null : CampusReport::findOrFail($this->reportId);

        if ($report === null) {
            Gate::authorize('create', CampusReport::class);
        } else {
            Gate::authorize('update', $report);
        }

        $this->building = trim($this->building);
        $this->room = trim($this->room);
        $this->title = trim($this->title);
        $this->description = trim($this->description);

        $details = $this->validate();
        $photo = $details['photo'];
        unset($details['photo']);

        $oldPhoto = $report?->photo_path;
        $newPhoto = $photo === null ? null : $photos->store($photo);
        $editing = $report !== null;

        try {
            if ($editing) {
                $report->revise($details, $newPhoto);
            } else {
                $report = auth()->user()->reports()->make($details);
                $report->photo_path = $newPhoto;
                $report->save();
            }
        } catch (Throwable $exception) {
            if ($newPhoto !== null) {
                $photos->delete($newPhoto);
            }

            throw $exception;
        }

        if ($editing && $newPhoto !== null && $oldPhoto !== null) {
            $photos->delete($oldPhoto);
        }

        session()->flash('notice', $editing ? 'Bildirim güncellendi.' : 'Bildirim gönderildi.');
        $this->redirectRoute('reports.show', ['report' => $report->id]);
    }

    public function render(): View
    {
        $report = $this->reportId === null ? null : CampusReport::findOrFail($this->reportId);

        if ($report !== null) {
            Gate::authorize('view', $report);
        }

        return view('livewire.report-form', compact('report'));
    }
}
