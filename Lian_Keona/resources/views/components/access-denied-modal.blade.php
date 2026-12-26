<x-modal id="access-denied-modal" title="Access Denied" class="lk-modal-danger" style="--lk-modal-top: 16.3rem; --lk-modal-width: 48.6rem">
    <div class="lk-message mb-0">
        <x-icon name="x" class="lk-icon-x" />
        <div>
            <strong>You are not authorized to archive or restore records.</strong>
            <small>Only authorized Admin/Staff can manage the Archive. Please contact the owner or Super Admin to request access.</small>
        </div>
    </div>
    <x-slot:footer><button class="lk-btn" type="button" data-bs-dismiss="modal">OK</button></x-slot:footer>
</x-modal>
