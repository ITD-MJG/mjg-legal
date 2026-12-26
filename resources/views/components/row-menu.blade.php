@props(['id'])

{{-- Native popover: renders in the top layer, so scrolling table wrappers cannot clip it. --}}
<div x-data {{ $attributes }}>
    <button type="button" class="btn" data-variant="outline" data-size="icon-sm" popovertarget="{{ $id }}" aria-label="Aksi lainnya">⋯</button>
    <div
        id="{{ $id }}"
        popover
        class="fixed m-0 min-w-40 flex-col gap-1 rounded-lg border border-border bg-popover p-1 text-popover-foreground shadow-md [&:popover-open]:flex [&>.btn]:justify-start"
        x-on:toggle="
            if ($event.newState !== 'open') return;
            const at = $el.previousElementSibling.getBoundingClientRect();
            $el.style.left = `${Math.max(8, at.right - $el.offsetWidth)}px`;
            $el.style.top = `${at.bottom + $el.offsetHeight + 4 > innerHeight ? at.top - $el.offsetHeight - 4 : at.bottom + 4}px`;
        "
        x-on:click="if ($event.target.closest('button')) $el.hidePopover()"
        x-on:scroll.window.capture="$el.matches(':popover-open') && $el.hidePopover()"
    >
        {{ $slot }}
    </div>
</div>
