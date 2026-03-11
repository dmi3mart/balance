<?php

namespace ValueObjects;

use App\Modules\Balance\Domain\Enums\Currency;
use Exceptions\CurrencyMismatchException;
use Exceptions\InvalidAmountException;
use InvalidArgumentException;

final class Amount
{
    /**
     * @param string $amount
     * @param Currency $currency
     * @throws InvalidAmountException
     */
    public function __construct(
        public string $amount,
        public Currency $currency
    ){
        $this->validateAmount($amount);
        $this->amount = $this->normalizeAmount($amount);
    }

    /**
     * @param string $amount
     * @param Currency $currency
     * @return self
     * @throws InvalidAmountException
     */
    public static function fromString(string $amount, Currency $currency): self
    {
        return new self($amount, $currency);
    }

    /**
     * @param string $baseUnits
     * @param Currency $currency
     * @return self
     * @throws InvalidAmountException
     */
    public static function fromBaseUnits(string $baseUnits, Currency $currency): self
    {
        $decimals = $currency->decimals();
        $amount = bcdiv($baseUnits, bcpow('10', (string) $decimals), $decimals);
        return new self($amount, $currency);
    }

    /**
     * @return string
     */
    public function toBaseUnits(): string
    {
        return bcmul($this->amount, bcpow('10', (string) $this->currency->decimals()), 0);
    }

    /**
     * @return string
     */
    public function toString(): string
    {
        return $this->amount;
    }

    /**
     * @param string $amount
     * @return string
     */
    private function normalizeAmount(string $amount): string
    {
        $decimals = $this->currency->decimals();
        return bcadd($amount, '0', $decimals);
    }

    /**
     * @param Amount $new
     * @return self
     * @throws CurrencyMismatchException
     */
    public function add(self $new): self
    {
        $this->ensureSameCurrency($new);
        $result = bcadd($this->amount, $new->amount, $this->currency->decimals());
        return new self($result, $this->currency);
    }

    /**
     * @param Amount $other
     * @return self
     * @throws CurrencyMismatchException
     * @throws InvalidAmountException
     */
    public function subtract(self $other): self
    {
        $this->ensureSameCurrency($other);
        $result = bcsub($this->amount, $other->amount, $this->currency->decimals());

        if (bccomp($result, '0', $this->currency->decimals()) < 0) {
            throw new InvalidAmountException("Результат не может быть отрицательным");
        }

        return new self($result, $this->currency);
    }

    /**
     * @param string $multiplier
     * @param int $rounding
     * @return self
     */
    public function multiply(string $multiplier, int $rounding = PHP_ROUND_HALF_UP): self
    {
        if (!preg_match('/^-?\d+(\.\d+)?$/', $multiplier)) {
            throw new InvalidArgumentException("Неверный множитель: {$multiplier}");
        }

        $result = bcmul($this->amount, $multiplier, $this->currency->decimals());
        return new self($result, $this->currency);
    }

    /**
     *  Комплексная валидация суммы
     *
     * @param string $amount
     * @return void
     * @throws InvalidAmountException
     */
    private function validateAmount(string $amount): void
    {
        $this->validateNegative($amount);
        $this->validateFormat($amount);
        $this->validatePrecision($amount);
    }

    /**
     * Проверка на отрицательное значение
     *
     * @param string $amount
     * @return void
     * @throws InvalidAmountException
     */
    private function validateNegative(string $amount): void
    {
        if (bccomp($amount, '0', $this->currency->decimals()) < 0) {
            throw new InvalidAmountException("Число не может быть отрицательным: {$amount}");
        }
    }


    /**
     * Проверка формата
     *
     * @param string $amount
     * @return void
     * @throws InvalidAmountException
     */
    private function validateFormat(string $amount): void
    {
        if (!preg_match('/^\d+(\.\d+)?$/', trim($amount))) {
            throw new InvalidAmountException("Неверный формат числа: {$amount}");
        }
    }


    /**
     * Проверка точности
     *
     * @param string $amount
     * @return void
     * @throws InvalidAmountException
     */
    private function validatePrecision(string $amount): void
    {
        $parts = explode('.', $amount);
        if (isset($parts[1]) && strlen($parts[1]) > $this->currency->decimals()) {
            throw new InvalidAmountException(
                "Число знаков после запятой ({$parts[1]}) превышает установленное для {$this->currency->value} значение ({$this->currency->decimals()})"
            );
        }
    }

    /**
     * @throws CurrencyMismatchException
     */
    private function ensureSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new CurrencyMismatchException(
                "Валюты не совпадают: {$this->currency->value} / {$other->currency->value}"
            );
        }
    }

    /**
     * @param Amount $other
     * @return bool
     */
    public function equals(self $other): bool
    {
        return $this->currency === $other->currency
            && bccomp($this->amount, $other->amount, $this->currency->decimals()) === 0;
    }

    /**
     * @param Amount $other
     * @return bool
     * @throws CurrencyMismatchException
     */
    public function isGreaterThan(self $other): bool
    {
        $this->ensureSameCurrency($other);
        return bccomp($this->amount, $other->amount, $this->currency->decimals()) > 0;
    }

    /**
     * @param Amount $other
     * @return bool
     * @throws CurrencyMismatchException
     */
    public function isGreaterOrEqual(self $other): bool
    {
        $this->ensureSameCurrency($other);
        return bccomp($this->amount, $other->amount, $this->currency->decimals()) >= 0;
    }

    /**
     * @param Amount $other
     * @return bool
     * @throws CurrencyMismatchException
     */
    public function isLessThan(self $other): bool
    {
        $this->ensureSameCurrency($other);
        return bccomp($this->amount, $other->amount, $this->currency->decimals()) < 0;
    }

    /**
     * @return bool
     */
    public function isZero(): bool
    {
        return bccomp($this->amount, '0', $this->currency->decimals()) === 0;
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->amount;
    }
}
