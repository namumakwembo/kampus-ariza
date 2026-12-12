<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_can_register_as_a_student_and_report_without_verification(): void
    {
        Notification::fake();

        $this->get(route('login'))->assertOk()->assertSee(route('register'));
        $this->get(route('register'))->assertOk()->assertSee('Hesap oluştur');

        $this->post(route('register.store'), [
            'name' => 'Ada Deniz',
            'email' => 'ADA@kampus.test',
            'password' => 'kampus-demo-24',
            'password_confirmation' => 'kampus-demo-24',
            'is_staff' => true,
        ])->assertRedirect(route('reports.index'));

        $student = User::query()->where('email', 'ada@kampus.test')->sole();
        $this->assertAuthenticatedAs($student);
        $this->assertFalse($student->isStaff());
        $this->assertFalse($student->hasVerifiedEmail());
        $this->assertTrue(Hash::check('kampus-demo-24', $student->password));
        Notification::assertNothingSent();

        $this->get(route('reports.create'))->assertOk();
    }

    public function test_registration_rejects_a_duplicate_email_and_mismatched_passwords(): void
    {
        $existing = User::factory()->create();

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Ada Deniz',
            'email' => mb_strtoupper($existing->email),
            'password' => 'kampus-demo-24',
            'password_confirmation' => 'farkli-parola',
        ])->assertRedirect(route('register'))->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }
}
