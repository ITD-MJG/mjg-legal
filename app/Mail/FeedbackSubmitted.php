<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class FeedbackSubmitted extends Mailable
{
    public function __construct(
        public User $sender,
        public array $feedback,
        private ?TemporaryUploadedFile $screenshot = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: $this->sender->email ? [new Address($this->sender->email, $this->sender->nama_lengkap)] : [],
            subject: "[Masukan Uji Coba Legal] {$this->feedback['jenis']}: {$this->feedback['fitur']}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.feedback');
    }

    public function attachments(): array
    {
        if (! $this->screenshot) {
            return [];
        }

        return [
            Attachment::fromData(fn () => $this->screenshot->get(), 'screenshot.'.$this->screenshot->guessExtension())
                ->withMime($this->screenshot->getMimeType()),
        ];
    }
}
