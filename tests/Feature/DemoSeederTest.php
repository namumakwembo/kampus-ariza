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

    public function test_production_seed_rejects_short_passwords(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords('too-short', 'a-staff-testing-password', function (): void {
            try {
                $this->seedProductionDemo();
                $this->fail('The seeder accepted a short production password.');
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

    public function test_production_seed_generates_a_shared_demo_password(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords(null, null, function (): void {
            $password = $this->generateSharedPassword();
            $this->assertDemoAccounts($password, $password);
        });
    }

    public function test_password_rotation_updates_both_demo_accounts_and_preserves_reports(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords('a-student-testing-password', 'a-staff-testing-password', function (): void {
            $this->seedProductionDemo();
        });

        $report = CampusReport::query()->firstOrFail();
        $report->forceFill(['staff_note' => 'Korunacak not'])->save();

        $this->withDemoPasswords(null, null, function (): void {
            $password = $this->generateSharedPassword();
            $this->assertDemoAccounts($password, $password);
        }, rotate: true);

        $this->assertSame('Korunacak not', $report->refresh()->staff_note);
    }

    public function test_explicit_local_password_option_restores_both_demo_logins_on_a_hosted_site(): void
    {
        $this->app->instance('env', 'production');

        $this->withDemoPasswords('a-student-testing-password', 'a-staff-testing-password', function (): void {
            $this->seedProductionDemo();
        });

        $this->withDemoPasswords(null, null, function (): void {
            $this->seedProductionDemo();
        }, useLocalPassword: true);

        $this->assertDemoAccounts('KampusDemo24!', 'KampusDemo24!');
        foreach (['ogrenci@kampus.test', 'gorevli@kampus.test'] as $email) {
            $token = 'demo-login-test-token';
            $this->withSession(['_token' => $token])->post(route('login.store'), [
                '_token' => $token, 'email' => $email, 'password' => 'KampusDemo24!',
            ])
                ->assertRedirect(route('reports.index'));
            $this->assertAuthenticatedAs(User::query()->where('email', $email)->sole());
            $this->withSession(['_token' => $token])->post(route('logout'), ['_token' => $token])
                ->assertRedirect(route('login'));
        }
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
        }, rotate: true);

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

    private function generateSharedPassword(): string
    {
        $exitCode = Artisan::call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        $this->assertSame(0, $exitCode);

        $output = Artisan::output();
        $this->assertSame(1, preg_match('/ogrenci@kampus\.test \/ ([A-Za-z0-9]{24})/', $output, $student));
        $this->assertSame(1, preg_match('/gorevli@kampus\.test \/ ([A-Za-z0-9]{24})/', $output, $staff));
        $this->assertSame($student[1], $staff[1]);

        return $student[1];
    }

    private function withDemoPasswords(
        ?string $student,
        ?string $staff,
        callable $test,
        bool $rotate = false,
        bool $useLocalPassword = false,
    ): void {
        $previous = [];
        foreach ([
            'DEMO_STUDENT_PASSWORD' => $student,
            'DEMO_STAFF_PASSWORD' => $staff,
            'DEMO_ROTATE_PASSWORD' => $rotate ? '1' : null,
            'DEMO_USE_LOCAL_PASSWORD' => $useLocalPassword ? '1' : null,
        ] as $name => $value) {
            $previous[$name] = getenv($name);
            putenv($value === null ? $name : "{$name}={$value}");
        }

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
