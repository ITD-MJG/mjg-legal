@if ($doc_type === 'DRAFTING_REVIEW')
    <section class="card">
        <header class="border-b pb-4">
            <h2>Log penyusunan / review</h2>
        </header>
        <section class="grid gap-4 md:grid-cols-2">
            <div class="space-y-1" role="group">
                <label for="parent_agreement_id">Perjanjian induk</label>
                <select id="parent_agreement_id" wire:model="parent_agreement_id" class="select w-full">
                    <option value="">-- Tanpa induk --</option>
                    @foreach ($draftingParents as $parent)
                        <option value="{{ $parent['id'] ?? '' }}" @selected((string) $parent_agreement_id === (string) ($parent['id'] ?? ''))>{{ ($parent['document_number'] ?? '') !== '' ? $parent['document_number'] : '(tanpa nomor)' }} - {{ ($parent['customer'] ?? '') !== '' ? $parent['customer'] : ($parent['product_description'] ?? '') }}</option>
                    @endforeach
                </select>
                @error('parent_agreement_id') <p role="alert" class="text-xs text-destructive">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-1" role="group">
                <label for="form_of_agreement">Bentuk perjanjian</label>
                <input id="form_of_agreement" type="text" wire:model="form_of_agreement" class="input w-full" list="formOfAgreementList">
                <datalist id="formOfAgreementList">
                    <option value="Perjanjian Kerjasama"></option>
                    <option value="Addendum"></option>
                    <option value="Perjanjian Sewa"></option>
                    <option value="MoU"></option>
                    <option value="NDA"></option>
                    <option value="N/A"></option>
                </datalist>
            </div>
            @foreach ($draftingFields as $field)
                @php
                    $naValue = ! empty($this->{$field.'_na'});
                    $isReview = \App\Enums\DraftingField::isReview($field);
                @endphp
                @if ($isReview)
                    <div class="space-y-1" role="group" wire:key="drafting-field-{{ $field }}">
                        <div class="flex items-center justify-between gap-2">
                            <label for="{{ $field }}_0">{{ \App\Enums\DraftingField::from($field)->label() }}</label>
                            <div class="flex shrink-0 items-center gap-1 text-xs">
                                <input id="{{ $field }}_na" type="checkbox" wire:model.live="{{ $field }}_na" @checked($naValue)>
                                <label for="{{ $field }}_na" class="text-xs font-normal">N/A</label>
                            </div>
                        </div>
                        <div class="space-y-2">
                            @foreach ((array) $this->{$field} as $i => $date)
                                <div class="flex items-center gap-2" wire:key="drafting-row-{{ $field }}-{{ $i }}">
                                    <input id="{{ $field }}_{{ $i }}" type="text" wire:model="{{ $field }}.{{ $i }}" class="input w-full" placeholder="dd/mm/yyyy" @disabled($naValue)>
                                    <button type="button" class="btn px-2" data-variant="outline" data-size="sm" wire:click="removeReviewDate('{{ $field }}', {{ $i }})" title="Hapus tanggal" aria-label="Hapus tanggal"><x-heroicon name="trash" class="size-4" /></button>
                                </div>
                            @endforeach
                            <button type="button" class="btn" data-variant="outline" data-size="sm" wire:click="addReviewDate('{{ $field }}')" @disabled($naValue)>+ Tambah tanggal</button>
                        </div>
                    </div>
                @else
                    <div class="space-y-1" role="group">
                        <label for="{{ $field }}">{{ \App\Enums\DraftingField::from($field)->label() }}</label>
                        <div class="flex items-center gap-2">
                            @if (in_array($field, ['requested_date', 'archived_lac_date'], true))
                                <textarea id="{{ $field }}" wire:model="{{ $field }}" class="textarea w-full" rows="2" placeholder="dd/mm/yyyy" @disabled($naValue)></textarea>
                            @else
                                <input id="{{ $field }}" type="text" wire:model="{{ $field }}" class="input w-full" placeholder="dd/mm/yyyy" @disabled($naValue)>
                            @endif
                            <div class="flex shrink-0 items-center gap-1 text-xs">
                                <input id="{{ $field }}_na" type="checkbox" wire:model.live="{{ $field }}_na" @checked($naValue)>
                                <label for="{{ $field }}_na" class="text-xs font-normal">N/A</label>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </section>
    </section>
@endif
