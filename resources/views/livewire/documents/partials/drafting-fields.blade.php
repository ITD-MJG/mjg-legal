<section class="card">
    <header class="border-b pb-4">
        <h2>Log penyusunan / review</h2>
    </header>
    <section class="grid gap-3 md:grid-cols-2">
        <div class="md:col-span-2">
            <div class="text-xs text-muted-foreground">Bentuk perjanjian</div>
            <div class="font-medium">{{ ($agr['form_of_agreement'] ?? '') !== '' ? $agr['form_of_agreement'] : '-' }}</div>
        </div>
        @foreach ($fields as $field)
            <div>
                <div class="text-xs text-muted-foreground">{{ \App\Enums\DraftingField::from($field)->label() }}</div>
                <div class="font-medium whitespace-pre-wrap">{{ ($agr[$field] ?? '') !== '' && ($agr[$field] ?? null) !== null ? $agr[$field] : '-' }}</div>
            </div>
        @endforeach
    </section>
</section>
