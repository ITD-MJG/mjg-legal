<?php

namespace Tests\Feature;

use App\Livewire\Feedback\Create;
use App\Mail\FeedbackSubmitted;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['feedback.to' => 'owner@example.test', 'feedback.cc' => 'division@example.test']);
        Mail::fake();
    }

    private function form()
    {
        return Livewire::actingAs(User::create(['nama_lengkap' => 'Tester LAC', 'kode_singkatan' => 'TST', 'email' => 'tester@example.test', 'password' => 'secret123', 'role' => 'user', 'status' => 'approved']))->test(Create::class)
            ->set('fitur', 'Dashboard')
            ->set('jenis', 'Error')
            ->set('penjelasan', 'Grafik tidak muncul.')
            ->set('gangguan', 'Ringan');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/feedback')->assertRedirect(route('login'));
    }

    public function test_submission_is_emailed_with_cc_reply_to_and_screenshot(): void
    {
        $this->form()
            ->set('screenshot', UploadedFile::fake()->image('layar.png'))
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('penjelasan', '');

        Mail::assertSent(FeedbackSubmitted::class, fn (FeedbackSubmitted $mail) => $mail->hasTo('owner@example.test')
            && $mail->hasCc('division@example.test')
            && $mail->hasReplyTo(auth()->user()->email)
            && count($mail->attachments()) === 1
            && str_contains($mail->render(), 'Grafik tidak muncul.'));
    }

    public function test_invalid_input_sends_nothing(): void
    {
        $this->form()
            ->set('jenis', 'Lain')
            ->set('penjelasan', '')
            ->set('screenshot', UploadedFile::fake()->create('catatan.pdf', 10, 'application/pdf'))
            ->call('send')
            ->assertHasErrors(['jenis', 'penjelasan', 'screenshot']);

        Mail::assertNothingSent();
    }

    public function test_input_is_kept_when_no_recipient_is_configured(): void
    {
        config(['feedback.to' => null]);

        $this->form()->call('send')->assertSet('penjelasan', 'Grafik tidak muncul.');

        Mail::assertNothingSent();
    }
}
