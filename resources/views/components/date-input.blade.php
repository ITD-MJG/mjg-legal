@props(['id', 'model', 'disabled' => false, 'longMonth' => false])

{{-- Native date inputs follow the browser locale, so a text field shows dd/mm/yyyy under a transparent picker. --}}
<div class="relative w-full" x-data="{
    date: $wire.entangle('{{ $model }}'),
    longMonth: @js($longMonth),
    months: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
    get displayDate() {
        if (! this.date) return '';
        if (! this.longMonth) return this.date;
        const [day, month, year] = this.date.split('/');
        return `${day} ${this.months[Number(month) - 1] ?? month} ${year}`;
    },
}">
    <input id="{{ $id }}" type="date" {{ $attributes->class(['peer absolute inset-0 z-10 size-full cursor-pointer opacity-0 disabled:cursor-not-allowed'])}}
        x-bind:value="date ? date.split('/').reverse().join('-') : ''"
        x-on:change="date = $event.target.value.split('-').reverse().join('/')"
        x-on:click="$el.showPicker?.()" @disabled($disabled)>
    <input type="text" x-bind:value="displayDate" class="input w-full pr-9 peer-focus-visible:border-ring peer-focus-visible:ring-3 peer-focus-visible:ring-ring/50"
        placeholder="dd/mm/yyyy" readonly tabindex="-1" aria-hidden="true" @disabled($disabled)>
    <x-heroicon name="calendar-days" class="pointer-events-none absolute right-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
</div>
