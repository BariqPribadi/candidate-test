@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Layups</h1>
                <p class="text-sm text-gray-500 mt-1">All CLT layup configurations across suppliers.</p>
            </div>
            <a href="{{ route('layups.create') }}"
                class="flex items-center justify-center gap-2 bg-green-800 hover:bg-green-900 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors shrink-0">
                <x-heroicon-o-plus class="w-4 h-4" />
                Add Layup
            </a>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <form method="GET" action="{{ route('layups.index') }}" class="w-full sm:w-56">
                    <div class="relative">
                        <x-heroicon-o-magnifying-glass
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Search by layup name..."
                            class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                        @foreach (request()->except('search', 'page') as $key => $val)
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endforeach
                    </div>
                </form>
                <form method="GET" action="{{ route('layups.index') }}" class="w-full sm:w-56">
                    <div class="relative">
                        <x-heroicon-o-building-office-2
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                        <input type="text" name="supplier" value="{{ request('supplier') }}"
                            placeholder="Search by supplier..."
                            class="w-full pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent">
                        @foreach (request()->except('supplier', 'page') as $key => $val)
                            <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                        @endforeach
                    </div>
                </form>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @php $hasFilter = request()->hasAny(['sort', 'species', 'status']); @endphp
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" @click.outside="open = false" type="button"
                        class="flex items-center gap-2 text-sm font-medium border px-4 py-2 rounded-lg transition-colors
                            {{ $hasFilter ? 'border-green-700 text-green-700 bg-green-50' : 'border-gray-200 text-gray-600 bg-white hover:bg-gray-50' }}">
                        <x-heroicon-o-funnel class="w-4 h-4" />
                        Filter
                        @if ($hasFilter)
                            <span class="w-1.5 h-1.5 rounded-full bg-green-600"></span>
                        @endif
                    </button>
                    <div x-show="open" x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-100"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute right-0 top-full mt-2 w-56 bg-white border border-gray-200 rounded-xl shadow-lg p-3 z-20"
                        style="display: none;">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">Ply Count</p>
                        <a href="{{ route('layups.index', array_merge(request()->query(), ['sort' => 'layers_asc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layers_asc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-up class="w-4 h-4" /> Ascending
                        </a>
                        <a href="{{ route('layups.index', array_merge(request()->query(), ['sort' => 'layers_desc', 'page' => 1])) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                {{ request('sort') === 'layers_desc' ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                            <x-heroicon-o-arrow-down class="w-4 h-4" /> Descending
                        </a>
                        <div class="border-t border-gray-100 mt-2 pt-2">
                            <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">Status</p>
                            @foreach (['active' => 'Active', 'draft' => 'Draft', 'archived' => 'Archived'] as $val => $label)
                                <a href="{{ route('layups.index', array_merge(request()->query(), ['status' => $val, 'page' => 1])) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                        {{ request('status') === $val ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                        @if ($allSpecies->isNotEmpty())
                            <div class="border-t border-gray-100 mt-2 pt-2">
                                <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 mb-1">Species
                                </p>
                                @foreach ($allSpecies as $species)
                                    <a href="{{ route('layups.index', array_merge(request()->query(), ['species' => $species, 'page' => 1])) }}"
                                        class="flex items-center gap-2.5 px-3 py-2 text-sm rounded-lg transition-colors
                                            {{ request('species') === $species ? 'bg-green-50 text-green-700 font-medium' : 'text-gray-600 hover:bg-gray-50' }}">
                                        {{ $species }}
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($hasFilter)
                            <div class="border-t border-gray-100 mt-2 pt-2">
                                <a href="{{ route('layups.index', array_filter(request()->query(), fn($k) => !in_array($k, ['sort', 'species', 'status']), ARRAY_FILTER_USE_KEY)) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 text-xs text-gray-400 hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                    <x-heroicon-o-x-mark class="w-3.5 h-3.5" /> Clear filters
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
                        <a href="{{ route('layups.export', ['format' => 'json']) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span> JSON
                        </a>
                        <a href="{{ route('layups.export', ['format' => 'csv']) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span> CSV
                        </a>
                        <a href="{{ route('layups.export', ['format' => 'xlsx']) }}"
                            class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span> Excel (xlsx)
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[800px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                ID</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Name</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Supplier</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Thickness</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Ply Count</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Species</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Status</th>
                            <th
                                class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($layups as $layup)
                            @php
                                $statusConfig = match ($layup->status) {
                                    'active' => [
                                        'dot' => 'bg-green-500',
                                        'text' => 'text-green-700',
                                        'bg' => 'bg-green-50',
                                        'label' => 'Active',
                                    ],
                                    'draft' => [
                                        'dot' => 'bg-yellow-500',
                                        'text' => 'text-yellow-700',
                                        'bg' => 'bg-yellow-50',
                                        'label' => 'Draft',
                                    ],
                                    'archived' => [
                                        'dot' => 'bg-gray-400',
                                        'text' => 'text-gray-600',
                                        'bg' => 'bg-gray-100',
                                        'label' => 'Archived',
                                    ],
                                    default => [
                                        'dot' => 'bg-gray-400',
                                        'text' => 'text-gray-600',
                                        'bg' => 'bg-gray-100',
                                        'label' => ucfirst($layup->status),
                                    ],
                                };
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors" x-data>
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm font-mono text-gray-500">L-{{ str_pad($layup->id, 3, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-gray-900">{{ $layup->name }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('suppliers.show', $layup->supplier) }}"
                                        class="text-sm text-gray-600 hover:text-green-700 transition-colors">
                                        {{ $layup->supplier->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">
                                        {{ $layup->layers_sum_thickness ? number_format($layup->layers_sum_thickness, 0) . 'mm' : '—' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 text-xs font-semibold text-gray-700">
                                        {{ $layup->layers_count }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ $layup->species ?? '—' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium {{ $statusConfig['bg'] }} {{ $statusConfig['text'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusConfig['dot'] }}"></span>
                                        {{ $statusConfig['label'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('suppliers.layups.show', [$layup->supplier, $layup]) }}"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            View
                                        </a>
                                        <a href="{{ route('suppliers.layups.edit', [$layup->supplier, $layup]) }}?from=index"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            Edit
                                        </a>
                                        <button type="button"
                                            @click="$dispatch('delete-layup', { action: '{{ route('suppliers.layups.destroy', [$layup->supplier, $layup]) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center text-sm text-gray-400">No layups found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($layups->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $layups->firstItem() }}–{{ $layups->lastItem() }} of {{ $layups->total() }} results
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($layups->onFirstPage())
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </span>
                        @else
                            <a href="{{ $layups->previousPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </a>
                        @endif
                        @if ($layups->hasMorePages())
                            <a href="{{ $layups->nextPageUrl() }}"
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

    <div x-data="{ open: false, action: '' }" x-on:delete-layup.window="open = true; action = $event.detail.action" x-show="open"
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
            <h3 class="text-base font-semibold text-gray-900 text-center">Delete Layup?</h3>
            <p class="text-sm text-gray-500 text-center mt-1">This will also delete all associated layers. This action
                cannot be undone.</p>
            <div class="flex gap-3 mt-6">
                <button @click="open = false"
                    class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <form :action="action" method="POST" class="flex-1">
                    @csrf @method('DELETE')
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
