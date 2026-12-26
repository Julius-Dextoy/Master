@props(['summary', 'period'])
<x-modal id="report-modal" title="Report Preview" class="lk-modal-wide">
    <div class="lk-paper-stage">
        <div class="lk-paper">
            <h3 class="lk-title">LIKRONA LENDING SYSTEM</h3>
            <strong data-value="report">Lending Report</strong>
            <p class="lk-subtitle">Period: {{ $period }} &nbsp;|&nbsp; Generated: {{ now()->format('m/d/Y') }} by {{ auth()->user()->role->name }}</p>
            <table class="lk-table">
                <thead><tr><th scope="col">Summary</th><th scope="col">Value</th></tr></thead>
                <tbody>
                    @foreach ($summary as $label => $value)
                        <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <x-slot:footer>
        <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button>
        <button class="lk-btn lk-btn-outline" type="button" data-print>Print</button>
        <button class="lk-btn" type="button" data-preview>Download PDF</button>
    </x-slot:footer>
</x-modal>
