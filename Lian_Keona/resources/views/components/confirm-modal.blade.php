<x-modal id="confirm-modal" title="Confirm" form>
    <p class="mb-0" data-value="message"></p>
    <x-slot:footer>
        <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
        <button class="lk-btn" type="submit"><span data-value="action">Confirm</span></button>
    </x-slot:footer>
</x-modal>
