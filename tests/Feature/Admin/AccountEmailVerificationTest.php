<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\UsersIndex;
use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AccountEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_request_verification_and_only_the_signed_in_recipient_can_confirm(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('admin');
        $recipient = User::factory()->unverified()->create(['is_active' => true]);
        Notification::fake();

        Livewire::actingAs($admin)->test(UsersIndex::class)
            ->assertSee('Correo sin verificar')
            ->call('sendVerification', $recipient->id)->assertHasNoErrors()->assertSee('Correo de verificación enviado')
            ->call('sendVerification', $recipient->id)->assertHasErrors('verification');
        Notification::assertSentToTimes($recipient, VerifyAccountEmail::class, 1);
        $this->assertFalse($recipient->hasVerifiedEmail());

        $mail = Notification::sent($recipient, VerifyAccountEmail::class)->sole()->toMail($recipient);
        $this->assertStringContainsString('Verificar mi correo', (string) $mail->render());
        $url = $mail->viewData['url'];

        $this->actingAs($admin)->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->actingAs($recipient)->get($url)->assertOk()->assertSee('Confirmar mi correo');
        $this->assertFalse($recipient->fresh()->hasVerifiedEmail());
        $this->post($url)->assertOk()->assertSee('Correo verificado');
        $verifiedAt = $recipient->fresh()->email_verified_at;
        $this->assertNotNull($verifiedAt);
        $this->travel(1)->minutes();
        $this->post($url)->assertOk();
        $this->assertTrue($verifiedAt->equalTo($recipient->fresh()->email_verified_at));

        Livewire::actingAs($recipient)->test(UsersIndex::class)->call('sendVerification', $recipient->id)->assertForbidden();
        Livewire::actingAs($admin)->test(UsersIndex::class)->assertSee('Correo verificado')->assertDontSee('Correo sin verificar');
    }

    public function test_expired_modified_and_previous_email_links_cannot_be_used(): void
    {
        $recipient = User::factory()->unverified()->create(['is_active' => true, 'email' => 'original@example.com']);
        $url = (new VerifyAccountEmail)->toMail($recipient)->viewData['url'];

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($recipient)->post($url.'&extra=1')->assertForbidden();
        $recipient->markEmailAsVerified();
        $recipient->update(['email' => 'nuevo@example.com']);
        $this->assertFalse($recipient->fresh()->hasVerifiedEmail());
        $recipient->update(['email' => 'original@example.com']);
        $this->actingAs($recipient->fresh())->post($url)->assertForbidden();

        $newUrl = (new VerifyAccountEmail)->toMail($recipient)->viewData['url'];
        $this->travel(61)->minutes();
        $this->post($newUrl)->assertForbidden();
        $this->assertFalse($recipient->fresh()->hasVerifiedEmail());
    }
}
