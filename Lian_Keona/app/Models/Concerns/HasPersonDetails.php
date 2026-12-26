<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

trait HasPersonDetails
{
    public function fullName(): string
    {
        return implode(' ', array_filter([$this->firstname, $this->middlename, $this->lastname]));
    }

    public function listName(): string
    {
        $initial = $this->middlename ? ' '.mb_substr($this->middlename, 0, 1).'.' : '';

        return "{$this->lastname}, {$this->firstname}{$initial}";
    }

    public function address(): string
    {
        return "{$this->barangay}, {$this->municipality}, Bohol";
    }

    /**
     * Values that fill the edit and view form of the record.
     *
     * @return array<string, int|string|null>
     */
    public function formValues(): array
    {
        return [
            'id' => $this->id,
            ...$this->only(['firstname', 'middlename', 'lastname', 'gender', 'contact_no', 'municipality', 'barangay', 'purok', 'status']),
            'birthdate' => $this->birthdate->toDateString(),
        ];
    }

    /**
     * Names keyed by ID for a dropdown.
     *
     * @return array<int, string>
     */
    #[Scope]
    protected function options(Builder $query): array
    {
        return $query->orderBy('lastname')->orderBy('firstname')
            ->get(['id', 'firstname', 'middlename', 'lastname'])
            ->mapWithKeys(fn (self $person): array => [$person->id => "{$person->listName()} ({$person->id})"])->all();
    }

    /**
     * Every word must match the ID, a name, or the address.
     */
    #[Scope]
    protected function search(Builder $query, ?string $search): void
    {
        foreach (preg_split('/[\s,]+/', trim((string) $search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $pattern = '%'.addcslashes($word, '%_\\').'%';
            $query->where(function (Builder $query) use ($word, $pattern): void {
                $query->whereAny(['firstname', 'middlename', 'lastname', 'municipality', 'barangay'], 'like', $pattern);

                if (ctype_digit($word)) {
                    $query->orWhere($this->qualifyColumn('id'), $word);
                }
            });
        }
    }
}
