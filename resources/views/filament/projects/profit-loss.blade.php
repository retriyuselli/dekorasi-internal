<x-filament-panels::page>
    @php
        $rows = [
            ['Penawaran disetujui', $pl['revenue_quotation'], 'Nilai penawaran disetujui, sebelum PPN dan setelah diskon.'],
            ['Penambahan (harga jual)', $pl['revenue_additions'], 'Barang atau jasa tambahan dari vendor.'],
            ['Pengurangan', -$pl['reductions'], 'Potongan yang dicatat manual.'],
        ];
        $percent = $pl['revenue'] > 0 ? min(100, max(0, $pl['paid'] / $pl['revenue'] * 100)) : 0;
        $costRows = [
            ['Modal penawaran', $pl['cost_quotation']],
            ['Modal penambahan', $pl['cost_additions']],
        ];
    @endphp

    <div class="flex flex-col gap-4">
    <div class="grid gap-4 md:grid-cols-2">
        <x-filament::section heading="Penjualan">
            <table class="w-full text-sm">
                @foreach ($rows as [$label, $value, $hint])
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <td class="py-2">
                            {{ $label }}
                            <div class="text-xs text-gray-500">{{ $hint }}</div>
                        </td>
                        <td class="py-2 text-right tabular-nums">{{ \App\Support\Money::rupiah($value) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="py-2" style="font-weight: 700;">Total penjualan</td>
                    <td class="py-2 text-right tabular-nums" style="font-weight: 700;">{{ \App\Support\Money::rupiah($pl['revenue']) }}</td>
                </tr>
            </table>
        </x-filament::section>

        <x-filament::section heading="Modal">
            <table class="w-full text-sm">
                @foreach ($costRows as [$label, $value])
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <td class="py-2">{{ $label }}</td>
                        <td class="py-2 text-right tabular-nums">{{ \App\Support\Money::rupiah($value) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="py-2" style="font-weight: 700;">Total modal</td>
                    <td class="py-2 text-right tabular-nums" style="font-weight: 700;">{{ \App\Support\Money::rupiah($pl['cost']) }}</td>
                </tr>
            </table>
        </x-filament::section>
    </div>

    <style>
        @keyframes progress-fill {
            from { width: 0; }
            to { width: var(--target); }
        }
    </style>

    <x-filament::section heading="Progres pembayaran">
        <div class="flex items-center justify-between text-sm">
            <span>{{ \App\Support\Money::rupiah($pl['paid']) }} dari {{ \App\Support\Money::rupiah($pl['revenue']) }}</span>
            <span class="font-semibold tabular-nums">{{ number_format($percent, 1, ',', '.') }}%</span>
        </div>
        <div style="margin-top: 10px; height: 12px; width: 100%; overflow: hidden; border-radius: 9999px; background: rgba(120, 113, 108, 0.2);">
            <div style="--target: {{ number_format($percent, 2, '.', '') }}%; height: 100%; width: var(--target); border-radius: 9999px; background: #16a34a; animation: progress-fill 900ms ease-out;"></div>
        </div>
    </x-filament::section>

    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section heading="Laba kotor">
            <div class="text-2xl tabular-nums {{ $pl['gross_profit'] >= 0 ? 'text-success-600' : 'text-danger-600' }}" style="font-weight: 700;">
                {{ \App\Support\Money::rupiah($pl['gross_profit']) }}
            </div>
            <div class="mt-2 text-xs text-gray-500">
                Total penjualan {{ \App\Support\Money::rupiah($pl['revenue']) }} − total modal {{ \App\Support\Money::rupiah($pl['cost']) }}
            </div>
            <div class="mt-3 border-t border-gray-200 pt-3 text-sm dark:border-white/10">
                <div class="flex justify-between"><span>Biaya aktual (pengeluaran)</span><span class="tabular-nums">{{ \App\Support\Money::rupiah($pl['actual_cost']) }}</span></div>
                <div class="flex justify-between" style="font-weight: 700;"><span>Laba aktual</span><span class="tabular-nums {{ $pl['actual_profit'] >= 0 ? 'text-success-600' : 'text-danger-600' }}">{{ \App\Support\Money::rupiah($pl['actual_profit']) }}</span></div>
                @if ($pl['actual_cost'] > $pl['cost'] + 0.005)
                    <div class="mt-1 text-xs text-danger-600">Biaya aktual melebihi modal rencana {{ \App\Support\Money::rupiah($pl['actual_cost'] - $pl['cost']) }}.</div>
                @endif
            </div>
        </x-filament::section>
        <x-filament::section heading="Sudah dibayar">
            <div class="text-2xl tabular-nums" style="font-weight: 700;">{{ \App\Support\Money::rupiah($pl['paid']) }}</div>
            <table class="mt-3 w-full text-sm">
                @forelse ($payments as $index => $payment)
                    <tr class="border-b border-gray-200 dark:border-white/10">
                        <td class="py-1">Pembayaran {{ $index + 1 }}</td>
                        <td class="py-1 text-right tabular-nums">{{ \App\Support\Money::rupiah($payment->amount) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="py-1 text-gray-500">Belum ada pembayaran.</td>
                    </tr>
                @endforelse
            </table>
        </x-filament::section>
        <x-filament::section heading="Sisa tagihan">
            <div class="text-2xl tabular-nums" style="font-weight: 700;">{{ \App\Support\Money::rupiah($pl['outstanding']) }}</div>
            <div class="mt-2 text-xs text-gray-500">
                Total penjualan {{ \App\Support\Money::rupiah($pl['revenue']) }} − sudah dibayar {{ \App\Support\Money::rupiah($pl['paid']) }}
            </div>
        </x-filament::section>
    </div>
    </div>
</x-filament-panels::page>
