<?php

namespace App\Models;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Database\Factories\CampusReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

#[Fillable(['type', 'category', 'building', 'room', 'title', 'description'])]
#[Hidden(['photo_path'])]
class CampusReport extends Model
{
    /** @use HasFactory<CampusReportFactory> */
    use HasFactory, SoftDeletes;

    public const CATEGORIES = [
        'Teknik donanım',
        'Elektrik ve aydınlatma',
        'Temizlik ve bakım',
        'İnternet ve ağ',
        'Mobilya ve donanım',
        'Diğer',
    ];

    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'status' => ReportStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reference(): string
    {
        return sprintf('KB-%04d', $this->id);
    }

    public function isPending(): bool
    {
        return $this->status === ReportStatus::Pending;
    }

    /** @param array{type: string, category: string, building: string, room: string, title: string, description: string} $details */
    public function revise(array $details, ?string $newPhoto): void
    {
        $query = $this->newQuery()->whereKey($this->getKey())->where('status', ReportStatus::Pending->value);

        if ($newPhoto !== null) {
            $query->where('photo_path', $this->photo_path);
            $details['photo_path'] = $newPhoto;
        }

        if ($query->update($details) !== 1) {
            throw ValidationException::withMessages(['report' => 'Bildirim değişti. Sayfayı yenileyip tekrar deneyin.']);
        }
    }

    public function withdraw(): bool
    {
        return $this->newQuery()->whereKey($this->getKey())->where('status', ReportStatus::Pending->value)->delete() === 1;
    }

    public function advanceTo(ReportStatus $target, ?string $note): void
    {
        if ($this->status->next() !== $target) {
            throw ValidationException::withMessages(['progress' => 'Geçerli bir sonraki durumu seçin.']);
        }

        $changes = ['status' => $target->value];

        if ($note !== null) {
            $changes['staff_note'] = $note;
        }

        $changed = $this->newQuery()->whereKey($this->getKey())->where('status', $this->status->value)->update($changes);

        if ($changed !== 1) {
            throw ValidationException::withMessages(['progress' => 'Durum başka bir oturumda değişti. Tekrar deneyin.']);
        }
    }
}
