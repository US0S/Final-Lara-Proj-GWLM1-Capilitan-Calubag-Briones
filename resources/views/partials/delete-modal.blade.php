@can('admin-only')
    <dialog class="global-delete-dialog" data-delete-dialog aria-labelledby="global-delete-title" aria-describedby="global-delete-description">
        <form method="POST" action="" data-delete-modal-form>
            @csrf
            @method('DELETE')
            <p class="global-delete-eyebrow">Record management</p>
            <h2 id="global-delete-title">Confirm deletion</h2>
            <p id="global-delete-description">
                You are about to permanently delete <strong data-delete-label>this record</strong>. This action cannot be undone.
            </p>
            <div class="global-delete-actions">
                <button class="global-delete-button global-delete-button-secondary" type="button" data-delete-cancel>Cancel</button>
                <button class="global-delete-button global-delete-button-danger" type="submit">Delete record</button>
            </div>
        </form>
    </dialog>
@endcan
