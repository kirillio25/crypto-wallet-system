<?php

namespace App\Http\Controllers;

use App\Models\CryptoWallet;
use App\Services\CryptoBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CryptoBalanceController extends Controller
{
    public function __construct(
        private readonly CryptoBalanceService $balanceService,
    ) {
    }

    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $wallets = CryptoWallet::query()
            ->where('user_id', $user->id)
            ->with(['transactions' => function ($query): void {
                $query->latest()->limit(20);
            }])
            ->get();

        return view('crypto.balance', [
            'wallets' => $wallets,
        ]);
    }

    public function requestWithdrawal(Request $request, string $asset): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'address' => ['required', 'string', 'max:255'],
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();

        $wallet = CryptoWallet::query()
            ->firstOrCreate([
                'user_id' => $user->id,
                'asset' => $asset,
            ]);

        try {
            $this->balanceService->holdForWithdrawal($wallet, $validated['amount'], [
                'address' => $validated['address'],
                'risk_flag' => null, 
            ]);
        } catch (\Throwable $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return back()->with('status', 'Заявка на вывод создана и отправлена на обработку.');
    }
}