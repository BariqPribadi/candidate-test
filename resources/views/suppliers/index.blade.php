@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Suppliers</h1>
                <p class="text-sm text-gray-500 mt-1">Manage timber suppliers and material sourcing.</p>
            </div>
            <a href="{{ route('suppliers.create') }}"
                class="flex items-center justify-center gap-2 bg-green-800 hover:bg-green-900 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors shrink-0">
                <x-heroicon-o-plus class="w-4 h-4" />
                Add Supplier
            </a>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <form method="GET" action="{{ route('suppliers.index') }}" class="w-full sm:w-72">
                <div class="relative">
                    <x-heroicon-o-magnifying-glass class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Search suppliers by name..."
                        class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                </div>
            </form>
            <div class="flex items-center gap-2 shrink-0">
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="flex items-center gap-2 text-sm font-medium border px-4 py-2 rounded-lg transition-colors
                            {{ request('sort') ? 'border-green-700 text-green-700 bg-green-50' : 'border-gray-200 text-gray-600 bg-white hover:bg-gray-50' }}">
                        <x-heroicon-o-funnel class="w-4 h-4" />
                        Filter
                        @if (request('sort'))
                            <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span>
                        @endif
                    </button>
                    <div x-show="open" x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 top-full mt-2 w-52 bg-white border border-gray-200 rounded-xl shadow-lg p-3 z-20"
                        style="display: none;">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">Total Layups</p>
                        <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_asc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_asc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-up class="w-4 h-4" />
                            Ascending
                        </a>
                        <a href="{{ route('suppliers.index', array_merge(request()->query(), ['sort' => 'layups_desc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layups_desc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-down class="w-4 h-4" />
                            Descending
                        </a>
                        @if (request('sort'))
                            <div class="border-t border-gray-100 mt-2 pt-2">
                                <a href="{{ route('suppliers.index', array_filter(request()->query(), fn($k) => $k !== 'sort', ARRAY_FILTER_USE_KEY)) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-xs text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
                                    Clear filter
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2 rounded-lg transition-colors">
                        <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                        Export
                        <x-heroicon-o-chevron-down class="w-3.5 h-3.5 text-gray-400" />
                    </button>
                    <div x-show="open" x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 top-full mt-2 w-44 bg-white border border-gray-200 rounded-xl shadow-lg p-2 z-20"
                        style="display: none;">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Format</p>
                        <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'json'])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span>
                            JSON
                        </a>
                        <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span>
                            CSV
                        </a>
                        <a href="{{ route('suppliers.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                            Excel (xlsx)
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th
                                class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5 w-1/2">
                                Name</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Total
                                Layups</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Created At</th>
                            <th class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($suppliers as $supplier)
                            @php
                                $words = explode(' ', trim($supplier->name));
                                $initials = collect($words)->take(2)->map(fn($w) => strtoupper($w[0]))->join('');
                                $palettes = [
                                    ['bg' => 'bg-blue-100', 'text' => 'text-blue-700'],
                                    ['bg' => 'bg-teal-100', 'text' => 'text-teal-700'],
                                    ['bg' => 'bg-orange-100', 'text' => 'text-orange-700'],
                                    ['bg' => 'bg-purple-100', 'text' => 'text-purple-700'],
                                    ['bg' => 'bg-green-100', 'text' => 'text-green-700'],
                                ];
                                $palette = $palettes[$supplier->id % count($palettes)];
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors" x-data="{ exportOpen: false }">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-semibold shrink-0 {{ $palette['bg'] }} {{ $palette['text'] }}">
                                            {{ $initials }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">{{ $supplier->name }}</div>
                                            <div class="text-xs text-gray-400">
                                                ID:
                                                SUP-{{ $supplier->created_at->format('Y') }}-{{ str_pad($supplier->id, 3, '0', STR_PAD_LEFT) }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ $supplier->layups_count }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm text-gray-700">{{ $supplier->created_at->format('M d, Y') }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('suppliers.show', $supplier) }}"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ route('suppliers.edit', $supplier) }}?from=index"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            Edit
                                        </a>
                                        <div class="relative">
                                            <button @click="exportOpen = !exportOpen" @click.outside="exportOpen = false"
                                                type="button"
                                                class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-1">
                                                Export
                                                <x-heroicon-o-chevron-down class="w-3 h-3 text-gray-400" />
                                            </button>
                                            <div x-show="exportOpen" x-transition
                                                class="absolute right-0 top-full mt-1 w-48 bg-white border border-gray-200 rounded-xl shadow-lg z-30 py-1"
                                                style="display: none;">
                                                <p
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">
                                                    Format</p>
                                                <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'json']) }}"
                                                    class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                    <span class="w-5 text-center text-xs font-bold text-blue-600">{
                                                        }</span>
                                                    JSON
                                                </a>
                                                <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'csv']) }}"
                                                    class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                    <span
                                                        class="w-5 text-center text-xs font-bold text-green-600">CSV</span>
                                                    CSV
                                                </a>
                                                <div class="border-t border-gray-100 mt-1 pt-1">
                                                    <p
                                                        class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">
                                                        Excel</p>
                                                    <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'xlsx']) }}"
                                                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                        <span
                                                            class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                                        Multi-Sheet
                                                    </a>
                                                    <a href="{{ route('suppliers.export.single', [$supplier, 'format' => 'xlsx_flat']) }}"
                                                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50">
                                                        <span
                                                            class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span>
                                                        Single Table
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button"
                                            @click="$dispatch('delete-supplier', { action: '{{ route('suppliers.destroy', $supplier) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-16 text-center text-sm text-gray-400">
                                    No suppliers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($suppliers->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $suppliers->firstItem() }} to {{ $suppliers->lastItem() }} of
                        {{ $suppliers->total() }} results
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($suppliers->onFirstPage())
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </span>
                        @else
                            <a href="{{ $suppliers->previousPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </a>
                        @endif

                        @if ($suppliers->hasMorePages())
                            <a href="{{ $suppliers->nextPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-right class="w-4 h-4" />
                            </a>
                        @else
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-right class="w-4 h-4" />
                            </span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div x-data="{ open: false, action: '' }" x-on:delete-supplier.window="open = true; action = $event.detail.action" x-show="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150 pointer-events-none"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="open = false"></div>
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative bg-white rounded-2xl shadow-xl p-6 w-full max-w-sm">
            <div class="w-12 h-12 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <x-heroicon-o-trash class="w-6 h-6 text-red-600" />
            </div>
            <h3 class="text-base font-semibold text-gray-900 text-center">Delete Supplier?</h3>
            <p class="text-sm text-gray-500 text-center mt-1">
                This will also delete all associated layups and layers. This action cannot be undone.
            </p>
            <div class="flex gap-3 mt-6">
                <button @click="open = false"
                    class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <form :action="action" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
