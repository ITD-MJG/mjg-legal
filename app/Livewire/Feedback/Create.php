<?php

namespace App\Livewire\Feedback;

use App\Actions\Feedback\SendFeedback;
use App\Mail\FeedbackSubmitted;
use App\Support\Toast;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Masukan')]
class Create extends Component
{
    use WithFileUploads;

    public const FITUR = ['Dasbor', 'Dokumen', 'Status proses', 'Masa berlaku & notifikasi', 'Impor/Ekspor', 'Lainnya'];

    public const JENIS = ['Galat', 'Saran perbaikan', 'Permintaan fitur'];

    public const GANGGUAN = ['Tidak bisa lanjut', 'Mengganggu', 'Ringan'];

    public string $fitur = '';

    public string $jenis = '';

    public string $penjelasan = '';

    public string $gangguan = '';

    public $screenshot = null;

    public function send(SendFeedback $action): void
    {
        $data = $this->validate([
            'fitur' => ['required', Rule::in(self::FITUR)],
            'jenis' => ['required', Rule::in(self::JENIS)],
            'penjelasan' => ['required', 'string', 'max:5000'],
            'gangguan' => ['required', Rule::in(self::GANGGUAN)],
            'screenshot' => ['nullable', 'image', 'max:5120'],
        ]);
        unset($data['screenshot']);

        // No redirect on failure, so the typed input survives.
        if (! $action->execute(new FeedbackSubmitted(auth()->user(), $data, $this->screenshot))) {
            $this->addError('send', 'Masukan gagal dikirim. Silakan coba lagi atau hubungi tim IT.');

            return;
        }

        Toast::success('Masukan berhasil dikirim. Terima kasih.');
        $this->reset();
        $this->redirectRoute('feedback.create');
    }

    public function render()
    {
        return view('livewire.feedback.create');
    }
}
