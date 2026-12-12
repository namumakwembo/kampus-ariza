<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_signed_in_user_can_open_settings_and_update_their_name(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->get(route('account.edit'))->assertRedirect(route('login'));

        $this->actingAs($user)->get(route('reports.index'))
            ->assertOk()->assertSee(route('account.edit'));

        $this->get(route('account.edit'))->assertOk()->assertSee('Hesap bilgileri');

        $this->patch(route('account.update'), [
            'name' => 'Ada Deniz',
            'email' => $user->email,
            'id' => $other->id,
            'is_staff' => true,
        ])->assertRedirect(route('account.edit'));

        $this->assertSame('Ada Deniz', $user->fresh()->name);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($user->fresh()->isStaff());
        $this->assertSame($other->name, $other->fresh()->name);
    }

    public function test_email_change_requires_the_current_password_and_resets_verification(): void
    {
        $user = User::factory()->create();
        $details = ['name' => $user->name, 'email' => 'yeni@kampus.test'];

        $this->actingAs($user)->from(route('account.edit'))->patch(route('account.update'), $details)
            ->assertSessionHasErrors('current_password');

        $this->patch(route('account.update'), $details + ['current_password' => 'yanlis-parola'])
            ->assertSessionHasErrors('current_password');

        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->patch(route('account.update'), $details + ['current_password' => 'password'])
            ->assertRedirect(route('account.edit'))->assertSessionDoesntHaveErrors();

        $this->assertSame('yeni@kampus.test', $user->fresh()->email);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_link_is_optional_and_bound_to_the_signed_in_account(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()->assertSee('Doğrulama isteğe bağlıdır.');
        Notification::assertNothingSent();

        $this->post(route('verification.send'))->assertRedirect(route('account.edit'));

        $notification = Notification::sent($user, VerifyEmail::class)->sole();
        $link = $notification->toMail($user)->actionUrl;

        $this->actingAs($other)->get($link)->assertForbidden();

        $this->actingAs($user)->get($link)->assertRedirect(route('account.edit'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());

        $this->get(route('account.edit'))
            ->assertOk()->assertSee('E-posta adresiniz doğrulandı.')->assertDontSee('Doğrulama bağlantısı gönder');
    }
}
