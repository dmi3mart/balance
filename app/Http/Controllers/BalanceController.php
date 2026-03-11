<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepositRequest;
use App\Http\Requests\WithdrawalRequest;
use App\Http\Resources\ErrorResponseResource;
use App\Http\Resources\SuccessResponseResource;
use App\Modules\Balance\Application\Services\BalanceService;
use App\Modules\Balance\Domain\Enums\Currency;
use Illuminate\Routing\Controller;
use InvalidArgumentException;

class BalanceController extends Controller
{
    public function __construct(protected BalanceService $service){}

    /**
     * @param DepositRequest $request
     * @return SuccessResponseResource|\Illuminate\Http\JsonResponse
     * @throws \Exceptions\InvalidAmountException
     */
    public function deposit(DepositRequest $request): SuccessResponseResource|\Illuminate\Http\JsonResponse
    {
        try {
            $tx = $this->service->credit(
                userId: $request->user()->id,
                currency: Currency::from($request->input('currency')),
                amount: $request->input('amount'),
                idempotencyKey: $request->header('Idempotency-Key', 'uuid')
            );

            return SuccessResponseResource::make([
                'success' => true,
                'transaction' => [
                    'id' => $tx->id,
                    'type' => $tx->type,
                    'amount' => $tx->amount->toString(),
                    'currency' => $tx->amount->currency->value,
                    'status' => $tx->status,
                ]
            ]);

        } catch (InvalidArgumentException $e) {
            return new ErrorResponseResource(['success' => false, 'error' => $e->getMessage()])
                ->response()
                ->setStatusCode(400);
        }
    }

    /**
     * @param WithdrawalRequest $request
     * @return SuccessResponseResource|\Illuminate\Http\JsonResponse
     * @throws \Exceptions\InvalidAmountException
     */
    public function withdraw(WithdrawalRequest $request): SuccessResponseResource|\Illuminate\Http\JsonResponse
    {
        try {
            $tx = $this->service->debit(
                userId: $request->user()->id,
                currency: Currency::from($request->input('currency')),
                amount: $request->input('amount'),
                idempotencyKey: $request->header('Idempotency-Key', 'uuid')
            );

            return SuccessResponseResource::make([
                'success' => true,
                'transaction' => [
                    'id' => $tx->id,
                    'type' => $tx->type,
                    'amount' => $tx->amount->toString(),
                    'currency' => $tx->amount->currency->value,
                    'status' => $tx->status,
                ]
            ]);
        } catch (InvalidArgumentException $e) {
            return new ErrorResponseResource(['success' => false, 'error' => $e->getMessage()])
                ->response()
                ->setStatusCode(400);
        }
    }
}
