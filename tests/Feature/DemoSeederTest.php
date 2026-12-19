<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\CampusReport;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_seed_creates_both_roles_and_reports_without_duplicates(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertDemoAccounts('KampusDemo24!', 'KampusDemo24!');
    }

    public function test_production_seed_requires_separate_passwords(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords('a-shared-testing-password', 'a-shared-testing-password', function (): void {
            try {
                $this->seedProductionDemo();
                $this->fail('The seeder accepted a shared production password.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('DEMO_STAFF_PASSWORD', $exception->getMessage());
            }
        });

        $this->assertDatabaseCount('users', 0);
    }

    public function test_production_seed_uses_explicit_passwords_and_can_be_repeated(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords('a-student-testing-password', 'a-staff-testing-password', function (): void {
            $this->seedProductionDemo();
            $this->seedProductionDemo();
        });

        $this->assertDemoAccounts('a-student-testing-password', 'a-staff-testing-password');
    }

    public function test_production_seed_generates_and_prints_passwords_for_new_demo_accounts(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords(null, null, function (): void {
            $exitCode = Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
            $this->assertSame(0, $exitCode);

            $output = Artisan::output();
            $this->assertSame(1, preg_match('/ogrenci@kampus\.test \/ ([A-Za-z0-9]{24})/', $output, $student));
            $this->assertSame(1, preg_match('/gorevli@kampus\.test \/ ([A-Za-z0-9]{24})/', $output, $staff));
            $this->assertNotSame($student[1], $staff[1]);
            $this->assertDemoAccounts($student[1], $staff[1]);
        });
    }

    public function test_production_seed_does_not_promote_a_preexisting_student_account(): void
    {
        $this->app->instance('env', 'production');
        $existing = User::factory()->create(['email' => 'gorevli@kampus.test']);

        $this->withDemoPasswords('a-student-testing-password', 'a-staff-testing-password', function (): void {
            try {
                $this->seedProductionDemo();
                $this->fail('The seeder accepted an existing account with the wrong role.');
            } catch (RuntimeException $exception) {
                $this->assertStringContainsString('gorevli@kampus.test', $exception->getMessage());
            }
        });

        $this->assertFalse($existing->refresh()->isStaff());
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('campus_reports', 0);
    }

    private function seedProductionDemo(): void
    {
        $this->artisan('db:seed', [
            '--class' => DemoSeeder::class,
            '--force' => true,
            '--no-interaction' => true,
        ])->assertSuccessful()->run();
    }

    private function withDemoPasswords(?string $student, ?string $staff, callable $test): void
    {
        $previous = [
            'DEMO_STUDENT_PASSWORD' => getenv('DEMO_STUDENT_PASSWORD'),
            'DEMO_STAFF_PASSWORD' => getenv('DEMO_STAFF_PASSWORD'),
        ];

        putenv($student === null ? 'DEMO_STUDENT_PASSWORD' : "DEMO_STUDENT_PASSWORD={$student}");
        putenv($staff === null ? 'DEMO_STAFF_PASSWORD' : "DEMO_STAFF_PASSWORD={$staff}");

        try {
            $test();
        } finally {
            foreach ($previous as $name => $value) {
                putenv($value === false ? $name : "{$name}={$value}");
            }
        }
    }

    private function assertDemoAccounts(string $studentPassword, string $staffPassword): void
    {
        $student = User::query()->where('email', 'ogrenci@kampus.test')->sole();
        $staff = User::query()->where('email', 'gorevli@kampus.test')->sole();

        $this->assertFalse($student->isStaff());
        $this->assertTrue($staff->isStaff());
        $this->assertTrue(Hash::check($studentPassword, $student->password));
        $this->assertTrue(Hash::check($staffPassword, $staff->password));
        $this->assertDatabaseCount('users', 2);
        $this->assertSame(
            [ReportStatus::Handled, ReportStatus::Received, ReportStatus::Pending],
            $student->reports()->orderBy('id')->pluck('status')->all(),
        );
        $this->assertSame(3, CampusReport::query()->count());
    }
}
