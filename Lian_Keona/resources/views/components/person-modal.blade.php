@props(['id', 'noun', 'action'])
<x-record-modal :$id :$noun :$action :fields="[
    'firstname' => ['label' => 'Firstname'],
    'middlename' => ['label' => 'Middlename', 'required' => false],
    'lastname' => ['label' => 'Lastname'],
    'gender' => ['label' => 'Gender', 'options' => ['Male', 'Female']],
    'birthdate' => ['label' => 'Birthdate', 'type' => 'date'],
    'contact_no' => ['label' => 'Contact Number', 'type' => 'tel'],
    'municipality' => ['label' => 'Municipality'],
    'barangay' => ['label' => 'Barangay'],
    'purok' => ['label' => 'Purok'],
]" />
