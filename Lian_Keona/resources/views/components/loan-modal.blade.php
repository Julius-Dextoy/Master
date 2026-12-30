@props(['borrowers', 'collectors'])
<x-record-modal id="loan-modal" noun="Loan" :action="route('loan-requests.store')" :fields="[
    'borrower_id' => ['label' => 'Borrower', 'options' => $borrowers, 'createOnly' => true],
    'amount' => ['label' => 'Loan Amount', 'type' => 'number', 'min' => 100],
    'term_weeks' => ['label' => 'Term (weeks)', 'type' => 'number', 'min' => 1, 'step' => 1],
    'interest_rate' => ['label' => 'Interest Rate (%)', 'type' => 'number', 'min' => 0, 'value' => App\Models\Setting::read('interest_rate')],
    'start_date' => ['label' => 'Start Date', 'type' => 'date'],
    'collector_id' => ['label' => 'Collector', 'options' => $collectors, 'required' => false],
]" />
