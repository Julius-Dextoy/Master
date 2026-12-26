<?php

namespace Tests\Feature;

use App\Enums\Module;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Loan;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2026-12-16 10:00:00');
    }

    public function test_archived_borrower_leaves_the_list_and_can_be_restored(): void
    {
        $borrower = Borrower::factory()->create();
        $staff = $this->userWith(Module::Borrowers, Module::Archive, Module::Restore);

        $this->actingAs($staff)->post("/borrowers/{$borrower->id}/archive", ['reason' => 'Duplicate record'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_borrower', ['id' => $borrower->id, 'archived_by' => $staff->id, 'archive_reason' => 'Duplicate record']);
        $this->assertSame(0, $this->get('/borrowers')->viewData('borrowers')->total());
        $this->get("/borrowers/{$borrower->id}")->assertNotFound();
        $this->get('/archive')->assertSee('Duplicate record');

        $this->post("/archive/borrowers/{$borrower->id}/restore")->assertSessionHasNoErrors();
        $this->assertSame(1, $this->get('/borrowers')->viewData('borrowers')->total());
        $this->assertSame(['record archived', 'record restored'], $this->app['db']->table('tbl_logs')->orderBy('id')->pluck('action')->all());
    }

    public function test_archive_and_restore_need_their_own_permissions(): void
    {
        $borrower = Borrower::factory()->create();
        $this->actingAs($this->userWith(Module::Borrowers))->post("/borrowers/{$borrower->id}/archive", ['reason' => 'Duplicate record'])->assertForbidden();

        $borrower->archive(User::factory()->create(), 'Duplicate record');
        $this->actingAs($this->userWith(Module::Archive))->post("/archive/borrowers/{$borrower->id}/restore")->assertForbidden();
        $this->assertTrue($borrower->refresh()->isArchived());
    }

    public function test_people_with_open_loans_cannot_be_archived(): void
    {
        $loan = Loan::factory()->for(Collector::factory())->create();
        $this->actingAs($this->userWith(Module::Archive));

        $this->post("/borrowers/{$loan->borrower_id}/archive", ['reason' => 'Moved out of area'])->assertSessionHasErrors('archive');
        $this->post("/collectors/{$loan->collector_id}/archive", ['reason' => 'Moved out of area'])->assertSessionHasErrors('archive');
        $this->post("/loans/{$loan->id}/archive", ['reason' => 'Moved out of area'])->assertSessionHasNoErrors();
        $this->post("/borrowers/{$loan->borrower_id}/archive", ['reason' => 'Moved out of area'])->assertSessionHasNoErrors();
    }

    public function test_loan_is_restored_only_after_its_borrower(): void
    {
        $user = $this->userWith(Module::Archive, Module::Restore);
        $loan = Loan::factory()->create();
        $loan->archive($user, 'Entered by mistake');
        $loan->borrower->archive($user, 'Entered by mistake');
        $this->actingAs($user);

        $this->get('/archive/loans')->assertSee($loan->number());
        $this->post("/archive/loans/{$loan->id}/restore")->assertSessionHasErrors('archive');
        $this->post("/archive/borrowers/{$loan->borrower_id}/restore")->assertSessionHasNoErrors();
        $this->post("/archive/loans/{$loan->id}/restore")->assertSessionHasNoErrors();
        $this->assertFalse($loan->refresh()->isArchived());
    }

    public function test_archived_loan_keeps_its_payments(): void
    {
        $loan = Loan::factory()->create();
        Transaction::factory()->for($loan)->create();

        $this->actingAs($this->userWith(Module::Archive))->post("/loans/{$loan->id}/archive", ['reason' => 'Loan fully paid'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('tbl_transactions', 1);
    }

    private function userWith(Module ...$modules): User
    {
        return User::factory()->for(Role::factory()->create(['views' => array_column($modules, 'value')]))->create();
    }
}
