<?php

namespace Tests\Feature;

use App\Models\Collector;
use App\Models\Loan;
use App\Models\Remittance;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RemittanceTest extends TestCase
{
    use RefreshDatabase;

    private Collector $collector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $role = Role::factory()->create(['views' => ['home', 'borrowers', 'loans', 'transactions']]);
        $this->collector = Collector::factory()->create();
        $this->collector->user()->associate(User::factory()->for($role)->create())->save();
        Transaction::factory()->for(Loan::factory()->for($this->collector))->create(['amount' => 1000])->forceFill(['collector_id' => $this->collector->id])->save();
        Transaction::factory()->create(['amount' => 5000]);
        Sanctum::actingAs($this->collector->user, ['*']);
    }

    public function test_collector_remits_only_what_was_collected_and_not_remitted(): void
    {
        $this->getJson('/api/collector/remittances')->assertOk()->assertJsonPath('unremitted', '1000.00');
        $this->remit('1000.01')->assertUnprocessable()->assertJsonValidationErrors('amount');

        $key = (string) Str::uuid();
        $this->remit('600', $key)->assertCreated();
        $this->remit('600', $key)->assertOk();

        $this->assertSame([$this->collector->id, 'Pending', '600.00'], array_values(Remittance::sole()->only(['collector_id', 'status', 'amount'])));
        $this->getJson('/api/collector/remittances')->assertJsonPath('unremitted', '400.00')->assertJsonPath('data.0.status', 'Pending');
        $this->remit('400.01')->assertUnprocessable();
    }

    public function test_staff_verify_a_remittance_once(): void
    {
        $this->remit('600')->assertCreated();
        $remittance = Remittance::sole();
        $staff = $this->actingAsStaff();

        $this->get('/remittances')->assertSee('600.00')->assertSee('1,000.00')->assertSee('400.00');
        $this->put("/remittances/{$remittance->id}/verify", ['status' => 'Verified'])->assertSessionHasNoErrors();
        $this->put("/remittances/{$remittance->id}/verify", ['status' => 'Rejected', 'remarks' => 'Late'])->assertSessionHasErrors('remittance');

        $this->assertSame(['Verified', $staff->id], [$remittance->refresh()->status, $remittance->verified_by]);
        $this->assertDatabaseHas('tbl_logs', ['user_id' => $staff->id, 'action' => 'remittance verified']);
    }

    public function test_rejected_amount_can_be_remitted_again(): void
    {
        $this->remit('1000')->assertCreated();
        $remittance = Remittance::sole();
        $this->actingAsStaff();
        $this->put("/remittances/{$remittance->id}/verify", ['status' => 'Rejected'])->assertSessionHasErrors('remarks');
        $this->put("/remittances/{$remittance->id}/verify", ['status' => 'Rejected', 'remarks' => 'Cash is short'])->assertSessionHasNoErrors();

        Sanctum::actingAs($this->collector->user, ['*']);
        $this->getJson('/api/collector/remittances')->assertJsonPath('unremitted', '1000.00')->assertJsonPath('data.0.remarks', 'Cash is short');
        $this->remit('1000')->assertCreated();
    }

    private function remit(string $amount, ?string $key = null)
    {
        return $this->postJson('/api/remittances', ['amount' => $amount, 'submission_key' => $key ?? (string) Str::uuid()]);
    }

    private function actingAsStaff(): User
    {
        $staff = User::factory()->for(Role::factory()->create(['views' => ['loans']]))->create();
        $this->actingAs($staff, 'web');

        return $staff;
    }
}
