<?php

namespace Tests\Unit;

use App\Enums\LedgerType;
use App\Models\PointLedger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class PointLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ledger_entries_cannot_be_updated(): void
    {
        $ledger = PointLedger::factory()->create();

        $this->expectException(LogicException::class);

        $ledger->update(['amount' => 999]);
    }

    public function test_ledger_entries_cannot_be_deleted(): void
    {
        $ledger = PointLedger::factory()->create();

        $this->expectException(LogicException::class);

        $ledger->delete();
    }

    public function test_ledger_entries_are_created_without_an_updated_at_timestamp(): void
    {
        $user = User::factory()->create();

        $ledger = PointLedger::factory()->create([
            'user_id' => $user->id,
            'type' => LedgerType::Credit,
            'amount' => 250,
            'balance_after' => 250,
        ]);

        $this->assertNull($ledger->updated_at);
        $this->assertSame(250, $ledger->amount);
    }
}
