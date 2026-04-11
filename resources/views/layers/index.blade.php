@extends('layouts.app')

@section('content')
    <div class="max-w-screen-xl mx-auto px-6 py-8">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Layers</h1>
                <p class="text-sm text-gray-500 mt-1">All CLT layers across all layups.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <div x-data>
                    <button type="button" @click="$dispatch('open-layer-import-modal')"
                        class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2.5 rounded-lg transition-colors">
                        <x-heroicon-o-arrow-up-tray class="w-4 h-4" />
                        Import
                    </button>
                </div>
                <a href="{{ route('layers.create') }}"
                    class="flex items-center justify-center gap-2 bg-green-800 hover:bg-green-900 text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors">
                    <x-heroicon-o-plus class="w-4 h-4" />
                    Add Layer
                </a>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                <form method="GET" action="{{ route('layers.index') }}" class="w-full sm:w-56">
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
                <form method="GET" action="{{ route('layers.index') }}" class="w-full sm:w-56">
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
            <div class="relative shrink-0" x-data="{ open: false }">
                <button @click="open = !open" @click.outside="open = false" type="button"
                    class="flex items-center gap-2 text-sm font-medium text-gray-600 border border-gray-200 bg-white hover:bg-gray-50 px-4 py-2 rounded-lg transition-colors">
                    <x-heroicon-o-arrow-down-tray class="w-4 h-4" />
                    Export
                    <x-heroicon-o-chevron-down class="w-3.5 h-3.5 text-gray-400" />
                </button>
                <div x-show="open" x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="absolute right-0 top-full mt-2 w-44 bg-white border border-gray-200 rounded-xl shadow-lg p-2 z-20"
                    style="display: none;">
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1.5">Format</p>
                    <a href="{{ route('layers.export', ['format' => 'json']) }}"
                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                        <span class="w-5 text-center text-xs font-bold text-blue-600">{ }</span> JSON
                    </a>
                    <a href="{{ route('layers.export', ['format' => 'csv']) }}"
                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                        <span class="w-5 text-center text-xs font-bold text-green-600">CSV</span> CSV
                    </a>
                    <a href="{{ route('layers.export', ['format' => 'xlsx']) }}"
                        class="flex items-center gap-2.5 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                        <span class="w-5 text-center text-xs font-bold text-emerald-600">XLS</span> Excel
                    </a>
                </div>
            </div>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[750px]">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                ID</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Layup</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Supplier</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Order</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Thickness</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Width</th>
                            <th class="text-left text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Angle</th>
                            <th class="text-right text-xs font-semibold text-gray-400 tracking-wider uppercase px-6 py-3.5">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($layers as $layer)
                            <tr class="hover:bg-gray-50 transition-colors" x-data>
                                <td class="px-6 py-4">
                                    <span
                                        class="text-sm font-mono text-gray-500">#{{ str_pad($layer->id, 3, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-gray-900">{{ $layer->layup->name }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('suppliers.show', $layer->layup->supplier) }}"
                                        class="text-sm text-gray-600 hover:text-green-700 transition-colors">
                                        {{ $layer->layup->supplier->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-gray-100 text-xs font-semibold text-gray-700">
                                        {{ $layer->layer_order }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ number_format($layer->thickness, 0) }}mm</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ number_format($layer->width, 0) }}mm</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-gray-700">{{ number_format($layer->angle, 0) }}°</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('suppliers.layups.layers.edit', [$layer->layup->supplier, $layer->layup, $layer]) }}?from=index"
                                            class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors">
                                            Edit
                                        </a>
                                        <div class="relative" x-data="{ open: false }">
                                            <button @click="open = !open" @click.outside="open = false" type="button"
                                                class="text-xs text-gray-500 hover:text-gray-700 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-50 transition-colors flex items-center gap-1">
                                                Export
                                                <x-heroicon-o-chevron-down class="w-3 h-3 text-gray-400" />
                                            </button>
                                            <div x-show="open" x-transition:enter="transition ease-out duration-150"
                                                x-transition:enter-start="opacity-0 scale-95"
                                                x-transition:enter-end="opacity-100 scale-100"
                                                x-transition:leave="transition ease-in duration-100"
                                                x-transition:leave-start="opacity-100 scale-100"
                                                x-transition:leave-end="opacity-0 scale-95"
                                                class="absolute right-0 top-full mt-1 w-40 bg-white border border-gray-200 rounded-xl shadow-lg p-2 z-30"
                                                style="display: none;">
                                                <p
                                                    class="text-xs font-semibold text-gray-400 uppercase tracking-wider px-3 py-1">
                                                    Format</p>
                                                <a href="{{ route('layers.export.single', [$layer, 'format' => 'json']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-blue-600">{ }</span> JSON
                                                </a>
                                                <a href="{{ route('layers.export.single', [$layer, 'format' => 'csv']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-green-600">CSV</span> CSV
                                                </a>
                                                <a href="{{ route('layers.export.single', [$layer, 'format' => 'xlsx']) }}"
                                                    class="flex items-center gap-2 px-3 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                                                    <span class="font-bold text-emerald-600">XLS</span> Excel
                                                </a>
                                            </div>
                                        </div>
                                        <button type="button"
                                            @click="$dispatch('delete-layer', { action: '{{ route('suppliers.layups.layers.destroy', [$layer->layup->supplier, $layer->layup, $layer]) }}' })"
                                            class="text-xs text-red-500 hover:text-red-700 border border-red-100 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center text-sm text-gray-400">No layers found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($layers->hasPages())
                <div class="flex items-center justify-between px-6 py-4 border-t border-gray-100">
                    <p class="text-sm text-gray-500">
                        Showing {{ $layers->firstItem() }}–{{ $layers->lastItem() }} of {{ $layers->total() }} results
                    </p>
                    <div class="flex items-center gap-1">
                        @if ($layers->onFirstPage())
                            <span
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-300 cursor-not-allowed">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </span>
                        @else
                            <a href="{{ $layers->previousPageUrl() }}"
                                class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-600 hover:bg-gray-50 transition-colors">
                                <x-heroicon-o-chevron-left class="w-4 h-4" />
                            </a>
                        @endif
                        @if ($layers->hasMorePages())
                            <a href="{{ $layers->nextPageUrl() }}"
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

    <div x-data="{
        open: false,
        file: null,
        fileName: null,
        dragging: false,
        supplierId: '',
        layupId: '',
        strategy: 'overwrite',
        layups: {{ Js::from($allLayups) }},
        get filteredLayups() {
            if (!this.supplierId) return [];
            return this.layups.filter(l => String(l.supplier_id) === String(this.supplierId));
        },
        handleFile(f) { this.file = f;
            this.fileName = f.name; }
    }" x-on:open-layer-import-modal.window="open = true" x-show="open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150 pointer-events-none"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="open = false"></div>
        <div x-show="open" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95" class="relative bg-white rounded-2xl shadow-xl w-full max-w-md">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Import Layers</h3>
                    <p class="text-sm text-gray-400 mt-0.5">JSON, CSV, or Excel — up to 10MB</p>
                </div>
                <button @click="open = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>

            <form action="{{ route('layers.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="px-6 py-5 space-y-4">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Target Supplier <span
                                class="text-red-500">*</span></label>
                        <div class="relative">
                            <select x-model="supplierId" @change="layupId = ''" required
                                class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                                <option value="">-- Select Supplier --</option>
                                @foreach ($allSuppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                @endforeach
                            </select>
                            <x-heroicon-o-chevron-down
                                class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1.5">Target Layup <span
                                class="text-red-500">*</span></label>
                        <div class="relative">
                            <select name="layup_id" x-model="layupId" :disabled="!supplierId" required
                                class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none disabled:bg-gray-50 disabled:text-gray-400 disabled:cursor-not-allowed">
                                <option value=""
                                    x-text="supplierId ? '-- Select Layup --' : '-- Select a supplier first --'"></option>
                                <template x-for="layup in filteredLayups" :key="layup.id">
                                    <option :value="layup.id" x-text="layup.name"></option>
                                </template>
                            </select>
                            <x-heroicon-o-chevron-down
                                class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        </div>
                        <p class="text-xs text-gray-400 mt-1.5">Layers will be imported into this layup.</p>
                    </div>

                    <div class="relative border-2 border-dashed rounded-xl p-7 text-center transition-colors cursor-pointer"
                        :class="dragging ? 'border-green-500 bg-green-50' : 'border-gray-200 hover:border-gray-300 bg-gray-50'"
                        @dragover.prevent="dragging = true" @dragleave.prevent="dragging = false"
                        @drop.prevent="dragging = false; handleFile($event.dataTransfer.files[0])"
                        @click="$refs.layerFileInput.click()">
                        <input type="file" name="file" accept=".json,.csv,.xlsx,.xls" class="hidden"
                            x-ref="layerFileInput" @change="handleFile($event.target.files[0])">
                        <template x-if="!fileName">
                            <div>
                                <x-heroicon-o-arrow-up-tray class="w-8 h-8 text-gray-300 mx-auto mb-3" />
                                <p class="text-base font-medium text-gray-600">
                                    <span class="text-green-700">Click to upload</span> or drag and drop
                                </p>
                                <p class="text-sm text-gray-400 mt-1">JSON, CSV, or Excel (.xlsx)</p>
                            </div>
                        </template>
                        <template x-if="fileName">
                            <div>
                                <x-heroicon-o-document-check class="w-8 h-8 text-green-600 mx-auto mb-2" />
                                <p class="text-base font-medium text-gray-800" x-text="fileName"></p>
                                <p class="text-sm text-green-600 mt-1">File ready to import</p>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center gap-2 text-sm text-gray-400">
                        <x-heroicon-o-arrow-down-tray class="w-4 h-4 shrink-0" />
                        <span>Download template:</span>
                        <a href="{{ route('layers.import.template', 'json') }}"
                            class="text-green-700 hover:underline font-medium">JSON</a>
                        <span>·</span>
                        <a href="{{ route('layers.import.template', 'csv') }}"
                            class="text-green-700 hover:underline font-medium">CSV</a>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-sm font-medium text-gray-700">Conflict Strategy</label>
                            <template x-if="strategy === 'overwrite'">
                                <span
                                    class="text-xs font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full">Destructive</span>
                            </template>
                        </div>
                        <div class="relative">
                            <select name="conflict_strategy" x-model="strategy"
                                class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent appearance-none">
                                <option value="skip">Add New Only (skip conflicting orders)</option>
                                <option value="overwrite">Overwrite Conflicts</option>
                            </select>
                            <x-heroicon-o-chevron-down
                                class="w-4 h-4 text-gray-400 absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                        </div>
                        <p class="text-sm mt-1.5" :class="strategy === 'overwrite' ? 'text-red-500' : 'text-gray-400'">
                            <template x-if="strategy === 'skip'">
                                <span>Only new layer orders will be added. Existing orders are left untouched.</span>
                            </template>
                            <template x-if="strategy === 'overwrite'">
                                <span>Existing layers with the same order will have their values permanently
                                    replaced.</span>
                            </template>
                        </p>
                    </div>

                </div>
                <div class="flex items-center justify-end gap-3 px-6 py-4 border-t border-gray-100">
                    <button type="button" @click="open = false"
                        class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit" :disabled="!fileName || !layupId"
                        class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium text-white rounded-lg transition-colors"
                        :class="(fileName && layupId) ? 'bg-green-800 hover:bg-green-900' : 'bg-gray-300 cursor-not-allowed'">
                        <x-heroicon-o-document-arrow-up class="w-4 h-4" />
                        Confirm Import
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-data="{ open: false, action: '' }" x-on:delete-layer.window="open = true; action = $event.detail.action" x-show="open"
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
            <h3 class="text-base font-semibold text-gray-900 text-center">Delete Layer?</h3>
            <p class="text-sm text-gray-500 text-center mt-1">This action cannot be undone.</p>
            <div class="flex gap-3 mt-6">
                <button @click="open = false"
                    class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                    Cancel
                </button>
                <form :action="action" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_back" value="index">
                    <button type="submit"
                        class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                        Yes, delete
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
