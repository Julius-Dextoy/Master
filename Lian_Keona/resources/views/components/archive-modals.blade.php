@props(['noun'])
<x-modal id="archive-modal" style="--lk-modal-top: 11.5rem" :title="'Archive '.$noun" form>
    <div class="lk-message">
        <x-icon name="archive" class="lk-icon-archive" />
        <div>
            Archive {{ strtolower($noun) }} <strong data-value="name"></strong> (ID <span data-value="id"></span>)?
            <small>The record will be moved to the Archive and hidden from the active list. You can restore it anytime.</small>
        </div>
    </div>
    <label class="lk-field"><span class="lk-label">Reason *</span>
        <select class="lk-input" name="reason" required>
            @foreach (['Loan fully paid', 'Moved out of area', 'Duplicate record', 'Inactive for 1 year', 'Entered by mistake'] as $reason)
                <option>{{ $reason }}</option>
            @endforeach
        </select>
    </label>
    <label class="lk-field"><span class="lk-label">Remarks (optional)</span><textarea class="lk-input" name="remarks" rows="3"></textarea></label>
    <x-slot:footer>
        <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Cancel</button>
        <button class="lk-btn lk-btn-brown" type="submit">Archive</button>
    </x-slot:footer>
</x-modal>
<x-access-denied-modal />
