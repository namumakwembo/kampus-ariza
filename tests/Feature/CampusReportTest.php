<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Livewire\ReportForm;
use App\Livewire\ReportIndex;
use App\Livewire\ReportProgress;
use App\Models\CampusReport;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class CampusReportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_student_can_submit_a_photo_report_and_open_it(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();
        $this->actingAs($student)->get(route('reports.create'))->assertOk();

        $component = $this->filledForm()
            ->set('photo', UploadedFile::fake()->image('projektor.jpg'))
            ->call('save')->assertHasNoErrors();

        $report = $student->reports()->sole();
        $component->assertRedirect(route('reports.show', $report));
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertSame('B-204', $report->room);
        Storage::disk('local')->assertExists($report->photo_path);

        $this->get(route('reports.show', $report))->assertOk()->assertSee('Projektör görüntü vermiyor');
        $this->get(route('reports.photo', $report))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_form_rejects_a_blank_room_and_a_non_image_upload(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $this->filledForm()->set('room', '  ')->call('save')
            ->assertHasErrors(['room' => 'required'])
            ->set('photo', UploadedFile::fake()->create('belge.pdf', 2, 'application/pdf'))
            ->assertHasErrors(['photo' => 'image']);

        $this->assertDatabaseCount('campus_reports', 0);
    }

    public function test_student_cannot_open_another_students_report_or_photo(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('ariza.jpg')->store('report-photos', 'local');
        $report = CampusReport::factory()->create(['photo_path' => $path, 'title' => 'Başka bir öğrencinin bildirimi']);

        $this->actingAs(User::factory()->create());
        $this->get(route('reports.index'))->assertOk()->assertDontSee($report->title);
        $this->get(route('reports.show', $report))->assertForbidden();
        $this->get(route('reports.photo', $report))->assertForbidden();
        $this->get(route('reports.edit', $report))->assertForbidden();
        $this->delete(route('reports.destroy', $report))->assertForbidden();
        $this->get('/storage/'.$path)->assertNotFound();
    }

    public function test_student_can_edit_and_withdraw_a_pending_report(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('eski.jpg')->store('report-photos', 'local');
        $report = CampusReport::factory()->create(['photo_path' => $path]);
        $this->actingAs($report->reporter);

        Livewire::test(ReportForm::class, ['report' => $report])
            ->set('room', 'B-206')
            ->set('photo', UploadedFile::fake()->image('yeni.jpg'))
            ->call('save')->assertHasNoErrors()->assertRedirect(route('reports.show', $report));

        $report->refresh();
        $this->assertSame('B-206', $report->room);
        Storage::disk('local')->assertExists($report->photo_path);
        Storage::disk('local')->assertMissing($path);

        $this->delete(route('reports.destroy', $report))->assertRedirect(route('reports.index'));
        $this->assertSoftDeleted($report);
        $this->get(route('reports.show', $report))->assertNotFound();
        $this->get(route('reports.photo', $report))->assertNotFound();
    }

    public function test_student_cannot_change_status_or_edit_a_received_report(): void
    {
        $report = CampusReport::factory()->create(['status' => ReportStatus::Received]);

        $this->actingAs($report->reporter);
        Livewire::test(ReportProgress::class, ['report' => $report])
            ->call('advance', 'handled')->assertForbidden();
        $this->get(route('reports.edit', $report))->assertForbidden();
        $this->delete(route('reports.destroy', $report))->assertForbidden();

        $this->assertSame(ReportStatus::Received, $report->fresh()->status);
    }

    public function test_staff_can_filter_reports_and_process_them_in_order(): void
    {
        $report = CampusReport::factory()->create(['title' => 'Sınıf projektörü arızalı']);
        $other = CampusReport::factory()->create(['status' => ReportStatus::Handled, 'title' => 'Sonuçlanan diğer kayıt']);
        $staff = User::factory()->create(['is_staff' => true]);
        $this->actingAs($staff);

        $this->get(route('reports.create'))->assertForbidden();
        Livewire::test(ReportIndex::class)
            ->assertSee($report->title)->assertSee($other->title)
            ->set('status', 'pending')->assertSee($report->title)->assertDontSee($other->title);

        Livewire::test(ReportProgress::class, ['report' => $report])
            ->call('advance', 'handled')->assertHasErrors('progress')
            ->set('note', 'Teknik ekibe iletildi.')
            ->call('advance', 'received')->assertHasNoErrors()->assertSee('Teslim Alındı')
            ->call('advance', 'handled')->assertHasNoErrors()->assertSee('Tamamlandı');

        $this->assertSame(ReportStatus::Handled, $report->fresh()->status);
        $this->actingAs($report->reporter)->get(route('reports.show', $report))
            ->assertOk()->assertSee('Teknik ekibe iletildi.')->assertSee('Tamamlandı');
    }

    private function filledForm(): Testable
    {
        return Livewire::test(ReportForm::class)
            ->set('category', 'Teknik donanım')
            ->set('building', 'Mühendislik Fakültesi')
            ->set('room', 'B-204')
            ->set('title', 'Projektör görüntü vermiyor')
            ->set('description', 'Projektörde sinyal yok uyarısı görünüyor.');
    }
}
