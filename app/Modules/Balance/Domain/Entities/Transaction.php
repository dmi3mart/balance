<?php

namespace App\Modules\Balance\Domain\Entities;

use ValueObjects\Amount;

class Transaction
{
    /**
     * @param int|null $id
     * @param string $idempotencyKey
     * @param int $walletId
     * @param string $type
     * @param string $status
     * @param Amount $amount
     */
    public function __construct(
        public ?int $id,
        public string $idempotencyKey,
        public int $walletId,
        public string $type,
        public string $status,
        public Amount $amount,
    ){}

    /**
     * @param string $idempotencyKey
     * @param int $walletId
     * @param Amount $amount
     * @param string|null $txHash
     * @return self
     */
    public static function createCredit(
        string $idempotencyKey,
        int $walletId,
        Amount $amount,
        ?string $txHash = null
    ): self {
        return new self(
            null,
            $idempotencyKey,
            $walletId,
            'credit',
            'confirmed',
            $amount
        );
    }

    /**
     * @param string $idempotencyKey
     * @param int $walletId
     * @param Amount $amount
     * @return self
     */
    public static function createDebit(
        string $idempotencyKey,
        int $walletId,
        Amount $amount
    ): self {
        return new self(
            null,
            $idempotencyKey,
            $walletId,
            'debit',
            'confirmed',
            $amount
        );
    }
}
