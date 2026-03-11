<?php

namespace App\Modules\Balance\Infrastructure\Persistence\Repositories;

use App\Modules\Balance\Domain\Entities\Transaction as TransactionEntity;
use App\Modules\Balance\Infrastructure\Persistence\Models\Transaction as TransactionModel;
use App\Modules\Balance\Domain\Enums\Currency;
use App\Modules\Balance\Infrastructure\Persistence\Models\Wallet;
use Exceptions\InvalidAmountException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use ValueObjects\Amount;

class WalletRepository
{
    /**
     * @param int $userId
     * @param Currency $currency
     * @return Wallet
     */
    public function getOrCreate(int $userId, Currency $currency): Wallet
    {
        return Wallet::firstOrCreate(
            [
                'user_id' => $userId,
                'currency' => $currency->value
            ],
            [
                'balance' => $this->getInitialBalance($currency->decimals())
            ]
        );
    }

    /**
     * @param int $walletId
     * @param Amount $amount
     * @param string $idempotencyKey
     * @return TransactionEntity
     */
    public function credit(int $walletId, Amount $amount, string $idempotencyKey): TransactionEntity
    {
        return DB::transaction(function () use ($walletId, $amount, $idempotencyKey) {
            $existing = TransactionModel::where('uuid', $idempotencyKey)->first();
            if ($existing) {
                return $this->toDomain($existing);
            }

            $wallet = Wallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

            $transactionModel = new TransactionModel([
                'uuid' => $idempotencyKey,
                'wallet_id' => $walletId,
                'type' => 'credit',
                'status' => 'confirmed',
                'amount' => $amount->toString(),
            ]);
            $transactionModel->save();

            $newBalance = bcadd($wallet->balance, $amount->toString(), $amount->currency->decimals());
            $wallet->balance = $newBalance;
            $wallet->save();

            return $this->toDomain($transactionModel);
        });
    }

    /**
     * @param int $walletId
     * @param Amount $amount
     * @param string $idempotencyKey
     * @return TransactionEntity
     */
    public function debit(int $walletId, Amount $amount, string $idempotencyKey): TransactionEntity
    {
        return DB::transaction(function () use ($walletId, $amount, $idempotencyKey) {
            $existing = TransactionModel::where('uuid', $idempotencyKey)->first();
            if ($existing) {
                return $this->toDomain($existing);
            }

            $wallet = Wallet::where('id', $walletId)->lockForUpdate()->firstOrFail();

            $currentBalance = Amount::fromString($wallet->balance, $amount->currency);
            if (!$currentBalance->isGreaterOrEqual($amount)) {
                throw new InvalidArgumentException('Недостаточно средств!');
            }

            $transactionModel = new TransactionModel([
                'uuid' => $idempotencyKey,
                'wallet_id' => $walletId,
                'type' => 'debit',
                'status' => 'confirmed',
                'amount' => $amount->toString(),
            ]);
            $transactionModel->save();

            $newBalance = bcsub($wallet->balance, $amount->toString(), $amount->currency->decimals());
            $wallet->balance = $newBalance;
            $wallet->save();

            return $this->toDomain($transactionModel);
        });
    }

    /**
     * @param int $walletId
     * @param Currency $currency
     * @return Amount
     * @throws InvalidAmountException
     */
    public function getBalance(int $walletId, Currency $currency): Amount
    {
        $wallet = Wallet::where('id', $walletId)->firstOrFail();
        return Amount::fromString($wallet->balance, $currency);
    }

    /**
     * @param int $decimals
     * @return string
     */
    private function getInitialBalance(int $decimals): string
    {
        return bcadd('0', '0', $decimals);
    }

    /**
     * @param TransactionModel $model
     * @return TransactionEntity
     * @throws InvalidAmountException
     */
    private function toDomain(TransactionModel $model): TransactionEntity
    {
        $currency = Currency::from($model->wallet->currency);

        return new TransactionEntity(
            $model->id,
            $model->uuid,
            $model->wallet_id,
            $model->type,
            $model->status,
            Amount::fromString($model->amount, $currency),
        );
    }
}
