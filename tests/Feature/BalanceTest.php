<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Balance\Application\Services\BalanceService;
use App\Modules\Balance\Domain\Enums\Currency;
use Exceptions\InvalidAmountException;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class BalanceTest extends TestCase
{
    public function test_deposit_endpoint(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/wallet/deposit', [
            'currency' => 'btc',
            'amount' => '0.001'
        ], [
            'Idempotency-Key' => Str::uuid(),
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('transactions', [
            'type' => 'credit',
            'amount' => '0.00100000',
        ]);
    }
}
