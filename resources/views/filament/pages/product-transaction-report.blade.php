<x-filament-panels::page>

    <div class="space-y-6">

        {{-- INFO CARD --}}
        <x-filament::section>
            <div class="text-sm text-gray-600 space-y-2">
                <p>
                    This page is used to generate <strong>Product Transaction Reports</strong>
                    in PDF format based on a selected date range.
                </p>

                <ul class="list-disc list-inside">
                    <li>Filter transactions by date</li>
                    <li>Includes proof image, payment status, and totals</li>
                    <li>Exported as downloadable PDF</li>
                </ul>
            </div>
        </x-filament::section>

        {{-- QUICK STATS --}}
        <x-filament::section>
            <div class="grid grid-cols-3 gap-4">
                <div class="p-4 rounded-lg bg-gray-50 border">
                    <p class="text-xs text-gray-500">Total Transactions</p>
                    <p class="text-xl font-bold">
                        {{ \App\Models\ProductTransaction::count() }}
                    </p>
                </div>

                <div class="p-4 rounded-lg bg-green-50 border border-green-200">
                    <p class="text-xs text-green-700">Paid</p>
                    <p class="text-xl font-bold text-green-700">
                        {{ \App\Models\ProductTransaction::where('is_paid', true)->count() }}
                    </p>
                </div>

                <div class="p-4 rounded-lg bg-red-50 border border-red-200">
                    <p class="text-xs text-red-700">Pending</p>
                    <p class="text-xl font-bold text-red-700">
                        {{ \App\Models\ProductTransaction::where('is_paid', false)->count() }}
                    </p>
                </div>
            </div>
        </x-filament::section>

    </div>


</x-filament-panels::page>
