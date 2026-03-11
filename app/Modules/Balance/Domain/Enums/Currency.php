<?php

namespace App\Modules\Balance\Domain\Enums;

enum Currency: string
{
    case BTC = 'btc';
    case ETH = 'eth';
    case TON = 'ton';

    /**
     * @return string
     */
    public function label(): string
    {
        return match ($this){
            self::BTC => "Bitcoin",
            self::ETH => "Ethereum",
            self::TON => 'TON'
        };
    }

    /**
     * @return int
     */
    public function decimals(): int
    {
        return match ($this){
            self::BTC => 8,
            self::ETH => 18,
            self::TON => 9
        };
    }
}
