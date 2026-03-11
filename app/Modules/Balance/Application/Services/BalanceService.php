<?php

namespace App\Modules\Balance\Application\Services;

use App\Modules\Balance\Domain\Entities\Transaction;
use App\Modules\Balance\Domain\Enums\Currency;
use App\Modules\Balance\Infrastructure\Persistence\Repositories\WalletRepository;
use Exceptions\InvalidAmountException;
use Illuminate\Support\Str;
use ValueObjects\Amount;

final readonly class BalanceService
{
    /**
     * @param WalletRepository $walletRepository
     */
    public function __construct(
        private WalletRepository $walletRepository
    ) {}

    /**
     * @param int $userId
     * @param Currency $currency
     * @param string $amount
     * @param string|null $txHash
     * @param string|null $idempotencyKey
     * @return Transaction
     * @throws InvalidAmountException
     */
    public function credit(
        int $userId,
        Currency $currency,
        string $amount,
        ?string $txHash = null,
        ?string $idempotencyKey = null
    ): Transaction {
        $idempotencyKey = $idempotencyKey ?? Str::uuid()->toString();
        $wallet = $this->walletRepository->getOrCreate($userId, $currency);
        $cryptoAmount = Amount::fromString($amount, $currency);

        return $this->walletRepository->credit($wallet->id, $cryptoAmount, $idempotencyKey, $txHash);
    }

    /**
     * @param int $userId
     * @param Currency $currency
     * @param string $amount
     * @param string|null $idempotencyKey
     * @return Transaction
     * @throws InvalidAmountException
     */
    public function debit(
        int $userId,
        Currency $currency,
        string $amount,
        ?string $idempotencyKey = null
    ): Transaction {
        $idempotencyKey = $idempotencyKey ?? Str::uuid()->toString();
        $wallet = $this->walletRepository->getOrCreate($userId, $currency);
        $cryptoAmount = Amount::fromString($amount, $currency);

        return $this->walletRepository->debit($wallet->id, $cryptoAmount, $idempotencyKey);
    }

    /**
     * @param int $userId
     * @param Currency $currency
     * @return Amount
     * @throws InvalidAmountException
     */
    public function getBalance(int $userId, Currency $currency): Amount
    {
        $wallet = $this->walletRepository->getOrCreate($userId, $currency);
        return $this->walletRepository->getBalance($wallet->id, $currency);
    }
}
