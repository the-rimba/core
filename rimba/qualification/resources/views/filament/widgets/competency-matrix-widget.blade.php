<x-filament-widgets::widget>
    @php
        $matrix = $this->getMatrixData();
        $tests = $matrix['tests'];
        $rows = $matrix['rows'];
    @endphp

    <x-filament::section heading="Operations Competency Matrix">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="px-3 py-2 font-semibold">Personnel</th>
                        @foreach ($tests as $test)
                            <th class="px-3 py-2 text-center font-semibold" title="{{ $test->title }}">
                                {{ $test->code }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-3 py-2 font-medium whitespace-nowrap">
                                {{ $row['person_name'] }}
                            </td>
                            @foreach ($tests as $test)
                                @php
                                    $cell = $row['cells'][$test->id] ?? ['status' => 'not_qualified'];
                                    $badgeClasses = match ($cell['status']) {
                                        'valid' => 'bg-success-100 text-success-800 dark:bg-success-900 dark:text-success-200',
                                        'expiring_soon' => 'bg-warning-100 text-warning-800 dark:bg-warning-900 dark:text-warning-200',
                                        'expired', 'revoked' => 'bg-danger-100 text-danger-800 dark:bg-danger-900 dark:text-danger-200',
                                        default => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400',
                                    };
                                    $label = match ($cell['status']) {
                                        'valid' => 'Valid (' . ($cell['score'] ?? '-') . '%)',
                                        'expiring_soon' => 'Expiring (' . ($cell['expires_at'] ?? '') . ')',
                                        'expired' => 'Expired',
                                        'revoked' => 'Revoked',
                                        default => '—',
                                    };
                                @endphp
                                <td class="px-3 py-2 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium {{ $badgeClasses }}">
                                        {{ $label }}
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($tests) + 1 }}" class="px-3 py-4 text-center text-gray-500">
                                No personnel records available.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
