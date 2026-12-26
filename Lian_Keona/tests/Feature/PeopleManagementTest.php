<?php

namespace Tests\Feature;

use App\Enums\Module;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PeopleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
    }

    #[TestWith(['borrowers', 'tbl_borrower', Module::Borrowers])]
    #[TestWith(['collectors', 'tbl_collector', Module::Collectors])]
    public function test_staff_can_add_and_update_a_record(string $url, string $table, Module $module): void
    {
        $staff = $this->userWith($module);

        $this->actingAs($staff)->post("/{$url}", $this->details())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas($table, ['id' => 1, 'lastname' => 'Pedra', 'contact_no' => '09123456789', 'status' => 'Active']);

        $this->put("/{$url}/1", $this->details(['lastname' => 'Franco', 'status' => 'Hacked']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas($table, ['id' => 1, 'lastname' => 'Franco', 'status' => 'Active']);
        $this->assertDatabaseCount('tbl_logs', 2);
    }

    #[TestWith(['firstname', ''])]
    #[TestWith(['gender', 'Unknown'])]
    #[TestWith(['birthdate', '2027-01-01'])]
    #[TestWith(['contact_no', '12345'])]
    public function test_invalid_details_are_rejected(string $field, string $value): void
    {
        $this->actingAs($this->userWith(Module::Borrowers))
            ->post('/borrowers', $this->details([$field => $value]))->assertSessionHasErrors($field);
        $this->assertDatabaseEmpty('tbl_borrower');
    }

    public function test_user_without_the_module_cannot_save_records(): void
    {
        $this->actingAs($this->userWith(Module::Dashboard));

        $this->post('/borrowers', $this->details())->assertForbidden();
        $this->post('/collectors', $this->details())->assertForbidden();
        $this->assertDatabaseEmpty('tbl_borrower');
    }

    public function test_list_is_searched_filtered_and_limited_to_25_per_page(): void
    {
        Borrower::factory()->count(26)->create(['municipality' => 'Talibon', 'firstname' => 'Ana', 'middlename' => null, 'lastname' => 'Lopez', 'barangay' => 'San Jose']);
        Borrower::factory()->create(['municipality' => 'Trinidad', 'firstname' => 'Randolf', 'lastname' => 'Pedra']);
        $this->actingAs($this->userWith(Module::Borrowers));

        $this->assertCount(25, $this->get('/borrowers')->viewData('borrowers')->items());
        $this->assertSame(1, $this->get('/borrowers?area=Trinidad')->viewData('borrowers')->total());
        $this->assertSame(1, $this->get('/borrowers?search=Pedra, Randolf')->viewData('borrowers')->total());
        $this->get('/borrowers?search[]=x')->assertSessionHasErrors('search');
    }

    public function test_change_collector_moves_only_open_loans(): void
    {
        [$from, $to] = Collector::factory()->count(2)->create();
        $open = Loan::factory()->for($from)->create();
        $paid = Loan::factory()->for($from)->create(['status' => 'Fully Paid', 'balance' => 0]);

        $this->actingAs($this->userWith(Module::Loans))
            ->put("/collectors/{$from->id}/assign", ['collector_id' => $to->id])->assertRedirect("/loans/collector/{$to->id}");

        $this->assertSame($to->id, $open->refresh()->collector_id);
        $this->assertSame($from->id, $paid->refresh()->collector_id);
        $this->put("/collectors/{$to->id}/assign", ['collector_id' => $to->id])->assertSessionHasErrors('collector_id');
    }

    /**
     * @param  array<string, string>  $changes
     * @return array<string, string>
     */
    private function details(array $changes = []): array
    {
        return [
            'firstname' => 'Randolf', 'middlename' => '', 'lastname' => 'Pedra', 'gender' => 'Male', 'birthdate' => '1999-01-02',
            'contact_no' => '0912 345 6789', 'municipality' => 'San Miguel', 'barangay' => 'Poblacion', 'purok' => '7', ...$changes,
        ];
    }

    private function userWith(Module ...$modules): User
    {
        return User::factory()->for(Role::factory()->create(['views' => array_column($modules, 'value')]))->create();
    }
}
