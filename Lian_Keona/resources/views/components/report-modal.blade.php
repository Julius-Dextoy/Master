@props(['summary', 'period', 'name' => 'Lending Report', 'filters' => '', 'columns' => [], 'rows' => [], 'downloadUrl' => null, 'format' => 'PDF', 'open' => false])
@php($show = fn (int|float|string $value): string => is_float($value) ? number_format($value, 2) : (is_int($value) ? number_format($value) : $value))
<x-modal id="report-modal" title="Report Preview" class="lk-modal-wide" :data-open="$open">
    <div class="lk-paper-stage">
        <div class="lk-paper">
            <h3 class="lk-title">{{ Str::upper(App\Models\Setting::read('system_name')) }}</h3>
            <strong>{{ $name }}</strong>
            <p class="lk-subtitle">Period: {{ $period }} &nbsp;|&nbsp; Generated: {{ now()->format('m/d/Y') }} by {{ auth()->user()->role->name }}</p>
            @if ($filters !== '')
                <p class="lk-subtitle">{{ $filters }}</p>
            @endif
            <table class="lk-table">
                <thead><tr><th scope="col">Summary</th><th scope="col">Value</th></tr></thead>
                <tbody>
                    @foreach ($summary as $label => $value)
                        <tr><td>{{ $label }}</td><td>{{ $show($value) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            @if ($columns !== [])
                <div class="table-responsive">
                    <table class="lk-table">
                        <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>@foreach ($row as $value)<td>{{ $show($value) }}</td>@endforeach</tr>
                            @empty
                                <tr><td colspan="{{ count($columns) }}">No records for this report.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    <x-slot:footer>
        <button class="lk-btn lk-btn-outline" type="button" data-bs-dismiss="modal">Close</button>
        <button class="lk-btn lk-btn-outline" type="button" data-print>Print</button>
        @if ($downloadUrl)
            <a class="lk-btn" href="{{ $downloadUrl }}">Download {{ $format }}</a>
        @endif
    </x-slot:footer>
</x-modal>
