<p><strong>Nama:</strong> {{ $sender->nama_lengkap }} ({{ $sender->email }})</p>
<p><strong>Fitur/halaman:</strong> {{ $feedback['fitur'] }}</p>
<p><strong>Jenis temuan:</strong> {{ $feedback['jenis'] }}</p>
<p><strong>Tingkat gangguan:</strong> {{ $feedback['gangguan'] }}</p>
<p><strong>Penjelasan:</strong></p>
<p style="white-space: pre-wrap;">{{ $feedback['penjelasan'] }}</p>
