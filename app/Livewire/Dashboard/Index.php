<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\InteractsWithDocumentListing;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dashboard')]
class Index extends Component
{
    use InteractsWithDocumentListing;

    private const ENCOURAGEMENTS = [
        'Dokumen yang tertata rapi adalah fondasi kepatuhan yang kuat.',
        'Pantau masa berlaku hari ini, hindari kejutan esok hari.',
        'Setiap perjanjian yang terpantau adalah risiko yang terkendali.',
        'Teliti hari ini, tenang di kemudian hari.',
        'Arsip yang rapi membuat setiap keputusan lebih cepat dan tepat.',
        'Tidak ada dokumen yang terlewat, tidak ada tenggat yang terlambat.',
        'Terus semangat menjaga legalitas bisnis tetap aman!',
        'Satu langkah kecil hari ini, satu kepastian hukum untuk besok.',
    ];

    public string $greetingEmoji = '☀️';

    public string $encouragement = '';

    public function mount(): void
    {
        $this->mountListing();

        $this->encouragement = self::ENCOURAGEMENTS[array_rand(self::ENCOURAGEMENTS)];

        $hour = (int) now('Asia/Jakarta')->format('G');
        $this->greetingEmoji = match (true) {
            $hour >= 5 && $hour <= 11 => '🌅',
            $hour >= 12 && $hour <= 17 => '☀️',
            default => '🌙',
        };
    }

    protected function isDocumentsResource(): bool
    {
        return false;
    }

    protected function listingView(): string
    {
        return 'livewire.dashboard.index';
    }
}
