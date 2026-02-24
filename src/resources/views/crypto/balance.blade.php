<x-app-layout> <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight"> Крипто-баланс </h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6"> @if (session('status')) <div class="bg-green-100 text-green-800 px-4 py-2 rounded"> {{ session('status') }} </div> @endif @if ($errors->any()) <div class="bg-red-100 text-red-800 px-4 py-2 rounded">
                <ul class="list-disc list-inside text-sm"> @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach </ul>
            </div> @endif @forelse ($wallets as $wallet) <div class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold"> {{ $wallet->asset }} </h3>
                        <p class="text-sm text-gray-500"> Доступно: <span class="font-mono">{{ $wallet->available_balance }}</span><br> Заморожено: <span class="font-mono">{{ $wallet->locked_balance }}</span><br> Всего: <span class="font-mono">{{ $wallet->total_balance }}</span> </p>
                    </div>
                </div> 
                <div class="border-t pt-4 mt-4">
                    <h4 class="font-medium mb-2">Запрос на вывод</h4>
                    <form method="POST" action="{{ route('crypto.withdraw', $wallet->asset) }}" class="space-y-3"> @csrf <div> <label class="block text-sm font-medium text-gray-700">Сумма</label> <input type="number" step="0.00000001" min="0" name="amount" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required> </div>
                        <div> <label class="block text-sm font-medium text-gray-700">Адрес для вывода</label> <input type="text" name="address" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required> </div>
                        <p class="text-xs text-gray-500"> Фактическое списание происходит после проверки заявки и подтверждения транзакции в блокчейне. На время обработки средства блокируются (переводятся в «Заморожено»). </p> <x-primary-button> Создать заявку на вывод </x-primary-button>
                    </form>
                </div> 
                <div class="border-t pt-4 mt-4">
                    <h4 class="font-medium mb-2">Последние операции</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500">
                                    <th class="py-1 pr-4">Дата</th>
                                    <th class="py-1 pr-4">Тип</th>
                                    <th class="py-1 pr-4">Направление</th>
                                    <th class="py-1 pr-4">Сумма</th>
                                    <th class="py-1 pr-4">Статус</th>
                                    <th class="py-1 pr-4">Риск</th>
                                </tr>
                            </thead>
                            <tbody> @foreach ($wallet->transactions as $tx) <tr class="border-t">
                                    <td class="py-1 pr-4"> {{ $tx->created_at->format('d.m.Y H:i') }} </td>
                                    <td class="py-1 pr-4"> {{ __($tx->type) }} </td>
                                    <td class="py-1 pr-4"> {{ $tx->direction === 'credit' ? 'Зачисление' : 'Списание' }} </td>
                                    <td class="py-1 pr-4 font-mono"> {{ $tx->amount }} </td>
                                    <td class="py-1 pr-4"> @php $statusColors = [ 'pending' => 'bg-yellow-100 text-yellow-800', 'confirming' => 'bg-blue-100 text-blue-800', 'confirmed' => 'bg-green-100 text-green-800', 'failed' => 'bg-red-100 text-red-800', 'cancelled' => 'bg-gray-100 text-gray-800', ]; @endphp <span class="px-2 py-0.5 rounded text-xs {{ $statusColors[$tx->status] ?? 'bg-gray-100 text-gray-800' }}"> {{ $tx->status }} </span> </td>
                                    <td class="py-1 pr-4"> @if ($tx->risk_flag) <span class="px-2 py-0.5 rounded text-xs bg-red-100 text-red-800"> {{ $tx->risk_flag }} </span> @else <span class="text-xs text-gray-400">нет</span> @endif </td>
                                </tr> @endforeach </tbody>
                        </table>
                    </div>
                </div>
            </div> @empty <div class="bg-white shadow sm:rounded-lg p-6">
                <p class="text-gray-500"> У вас пока нет крипто-кошельков. Депозиты будут созданы автоматически при первом зачислении. </p>
            </div> @endforelse </div>
    </div>
</x-app-layout>