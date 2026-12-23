{{-- Opened by dispatching "confirm-delete" with { message, action, title?, label? }. --}}
<dialog id="confirm-delete-modal" class="dialog" aria-labelledby="confirm-delete-title" aria-describedby="confirm-delete-message"
    x-data="{ title: '', label: '', message: '', action: null }"
    x-on:confirm-delete.window="title = $event.detail.title || 'Confirm Deletion'; label = $event.detail.label || 'Delete'; message = $event.detail.message; action = $event.detail.action; $el.showModal()"
    wire:ignore>
    <div class="sm:max-w-md">
        <header>
            <h2 id="confirm-delete-title" x-text="title">Confirm Deletion</h2>
            <p id="confirm-delete-message" x-text="message"></p>
        </header>
        <footer>
            <button type="button" class="btn" data-variant="outline" x-on:click="$root.close()" autofocus>Cancel</button>
            <button type="button" class="btn" data-variant="destructive" x-on:click="$root.close(); action()" x-text="label">Delete</button>
        </footer>
    </div>
</dialog>
