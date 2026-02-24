<?php

namespace App\Services;

use App\Models\CryptoTransaction;
use App\Models\CryptoWallet;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CryptoBalanceService
{
    /**
     * Зачисление подтверждённого депозита.
     * (Вызывается после достаточного количества подтверждений в блокчейне).
     */
    public function creditConfirmedDeposit(
        CryptoWallet $wallet,
        string $amount,
        ?string $externalId = null,
        array $meta = []
    ): CryptoTransaction {
        return DB::transaction(function () use ($wallet, $amount, $externalId, $meta): CryptoTransaction {
            $wallet = CryptoWallet::query()
                ->whereKey($wallet->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // защита от повторной обработки одного и того же депозита
            if ($externalId !== null) {
                $exists = CryptoTransaction::query()
                    ->where('type', 'deposit')
                    ->where('external_id', $externalId)
                    ->exists();

                if ($exists) {
                    throw new RuntimeException('Депозит уже обработан.');
                }
            }

            $wallet->available_balance = bcadd($wallet->available_balance, $amount, 18);
            $wallet->save();

            return CryptoTransaction::query()->create([
                'crypto_wallet_id' => $wallet->id,
                'direction' => 'credit',
                'type' => 'deposit',
                'amount' => $amount,
                'status' => 'confirmed',
                'risk_flag' => null,
                'external_id' => $externalId,
                'meta' => $meta,
            ]);
        });
    }

    /**
     * Бронирование средств под вывод (списание с available, перевод в locked).
     * Вывод ещё не отправлен в блокчейн.
     */
    public function holdForWithdrawal(
        CryptoWallet $wallet,
        string $amount,
        array $meta = []
    ): CryptoTransaction {
        return DB::transaction(function () use ($wallet, $amount, $meta): CryptoTransaction {
            $wallet = CryptoWallet::query()
                ->whereKey($wallet->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (bccomp($wallet->available_balance, $amount, 18) < 0) {
                throw new RuntimeException('Недостаточно средств на балансе.');
            }

            $wallet->available_balance = bcsub($wallet->available_balance, $amount, 18);
            $wallet->locked_balance = bcadd($wallet->locked_balance, $amount, 18);
            $wallet->save();

            return CryptoTransaction::query()->create([
                'crypto_wallet_id' => $wallet->id,
                'direction' => 'debit',
                'type' => 'withdrawal',
                'amount' => $amount,
                'status' => 'pending', 
                'risk_flag' => $meta['risk_flag'] ?? null,
                'external_id' => null,
                'meta' => $meta,
            ]);
        });
    }

    /**
     * Подтверждение вывода: транзакция отправлена в блокчейн, средства окончательно списаны.
     */
    public function markWithdrawalAsBroadcasted(
        CryptoTransaction $withdrawalTransaction,
        string $onchainTxId
    ): CryptoTransaction {
        if ($withdrawalTransaction->type !== 'withdrawal' || $withdrawalTransaction->status !== 'pending') {
            throw new RuntimeException('Недействительное состояние вывода средств');
        }

        return DB::transaction(function () use ($withdrawalTransaction, $onchainTxId): CryptoTransaction {
            $withdrawalTransaction->refresh();

            $wallet = CryptoWallet::query()
                ->whereKey($withdrawalTransaction->crypto_wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            
            $withdrawalTransaction->status = 'confirming';
            $withdrawalTransaction->external_id = $onchainTxId;
            $withdrawalTransaction->save();

            return $withdrawalTransaction;
        });
    }

    /**
     * Финальное подтверждение вывода из блокчейна (достаточно подтверждений) —
     * теперь можно фактически вывести сумму из locked
     */
    public function confirmWithdrawalOnchain(CryptoTransaction $withdrawalTransaction): void
    {
        if ($withdrawalTransaction->type !== 'withdrawal' || $withdrawalTransaction->status !== 'confirming') {
            throw new RuntimeException('Неверный статус вывода средств для подтверждения.');
        }

        DB::transaction(function () use ($withdrawalTransaction): void {
            $withdrawalTransaction->refresh();

            $wallet = CryptoWallet::query()
                ->whereKey($withdrawalTransaction->crypto_wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            // списываем из locked окончательно
            if (bccomp($wallet->locked_balance, $withdrawalTransaction->amount, 18) < 0) {
                throw new RuntimeException('Несоответствие заблокированного баланса.');
            }

            $wallet->locked_balance = bcsub($wallet->locked_balance, $withdrawalTransaction->amount, 18);
            $wallet->save();

            $withdrawalTransaction->status = 'confirmed';
            $withdrawalTransaction->save();
        });
    }

    /**
     * Отмена вывода (отказ по рискам, ошибочный запрос, скам и т.д.).
     * Средства возвращаются из locked в available.
     */
    public function cancelWithdrawal(
        CryptoTransaction $withdrawalTransaction,
        ?string $riskFlag = 'manual_review',
        ?string $reason = null
    ): void {
        if ($withdrawalTransaction->type !== 'withdrawal' || $withdrawalTransaction->status !== 'pending') {
            throw new RuntimeException('Отменить можно только ожидающие вывода средств.');
        }

        DB::transaction(function () use ($withdrawalTransaction, $riskFlag, $reason): void {
            $withdrawalTransaction->refresh();

            $wallet = CryptoWallet::query()
                ->whereKey($withdrawalTransaction->crypto_wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            $wallet->locked_balance = bcsub($wallet->locked_balance, $withdrawalTransaction->amount, 18);
            $wallet->available_balance = bcadd($wallet->available_balance, $withdrawalTransaction->amount, 18);
            $wallet->save();

            $meta = $withdrawalTransaction->meta ?? [];
            if ($reason !== null) {
                $meta['cancel_reason'] = $reason;
            }

            $withdrawalTransaction->status = 'cancelled';
            $withdrawalTransaction->risk_flag = $riskFlag;
            $withdrawalTransaction->meta = $meta;
            $withdrawalTransaction->save();
        });
    }
}