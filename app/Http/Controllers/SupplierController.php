<?php

namespace App\Http\Controllers;

use App\Exports\ImportTemplateExport;
use App\Exports\SupplierFlatExport;
use App\Exports\SupplierFullExport;
use App\Exports\SuppliersExport;
use App\Exports\SuppliersFullExport;
use App\Http\Controllers\Concerns\BuildsImportMessage;
use App\Models\Supplier;
use App\Services\CltImportService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class SupplierController extends Controller
{
    use BuildsImportMessage;

    public function index(Request $request)
    {
        $suppliers = Supplier::withCount('layups')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->sort === 'layups_asc', fn ($q) => $q->orderBy('layups_count', 'asc'))
            ->when($request->sort === 'layups_desc', fn ($q) => $q->orderBy('layups_count', 'desc'))
            ->when(! $request->sort, fn ($q) => $q->latest())
            ->paginate(7)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'certification' => 'nullable|string|max:255',
        ]);

        try {
            $supplier = Supplier::create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create supplier. Please try again.');
        }

        return redirect()->route('suppliers.index')
            ->with('success', "Supplier \"{$supplier->name}\" has been created.");
    }

    public function show(Supplier $supplier)
    {
        $layups = $supplier->layups()
            ->withCount('layers')
            ->withSum('layers', 'thickness')
            ->latest()
            ->paginate(4);

        return view('suppliers.show', compact('supplier', 'layups'));
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'contact' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'certification' => 'nullable|string|max:255',
        ]);

        try {
            $supplier->update($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to update supplier. Please try again.');
        }

        $message = "Supplier \"{$supplier->name}\" has been updated.";

        return $request->redirect_back === 'index'
            ? redirect()->route('suppliers.index')->with('success', $message)
            : redirect()->route('suppliers.show', $supplier)->with('success', $message);
    }

    public function destroy(Supplier $supplier)
    {
        $name = $supplier->name;

        try {
            $supplier->delete();
        } catch (\Exception) {
            return redirect()->route('suppliers.index')
                ->with('error', "Failed to delete supplier \"{$name}\". Please try again.");
        }

        return redirect()->route('suppliers.index')
            ->with('success', "Supplier \"{$name}\" has been deleted.");
    }

    public function export(Request $request)
    {
        $format    = $request->format ?? 'json';
        $suppliers = Supplier::with(['layups.layers' => fn ($q) => $q->orderBy('layer_order')])->latest()->get();

        return match ($format) {
            'csv'       => $this->exportCsv($suppliers),
            'xlsx'      => Excel::download(new SuppliersFullExport, 'suppliers.xlsx'),
            'xlsx_flat' => Excel::download(new SuppliersExport, 'suppliers-flat.xlsx'),
            default     => $this->exportJson($suppliers),
        };
    }

    private function exportJson($suppliers)
    {
        $data = $suppliers->map(fn ($s) => [
            'supplier_name' => $s->name,
            'contact'       => $s->contact,
            'address'       => $s->address,
            'certification' => $s->certification,
            'layups_count'  => $s->layups->count(),
            'layups'        => $s->layups->map(fn ($l) => [
                'layup_name'   => $l->name,
                'species'      => $l->species,
                'status'       => $l->status,
                'layers_count' => $l->layers->count(),
                'layers'       => $l->layers->map(fn ($r) => [
                    'layer_order' => $r->layer_order,
                    'thickness'   => $r->thickness,
                    'width'       => $r->width,
                    'angle'       => $r->angle,
                ]),
            ]),
        ]);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="suppliers.json"',
        ], JSON_PRETTY_PRINT);
    }

    private function exportCsv($suppliers)
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="suppliers.csv"',
        ];

        $callback = function () use ($suppliers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['supplier_name', 'contact', 'address', 'certification', 'layups_count', 'layup_name', 'species', 'status', 'layers_count', 'layer_order', 'thickness', 'width', 'angle']);

            foreach ($suppliers as $s) {
                $layupsCount = $s->layups->count();

                if ($s->layups->isEmpty()) {
                    fputcsv($handle, [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $layupsCount, '', '', '', '', '', '', '', '']);
                    continue;
                }

                foreach ($s->layups as $l) {
                    $layersCount = $l->layers->count();

                    if ($l->layers->isEmpty()) {
                        fputcsv($handle, [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $layupsCount, $l->name, $l->species ?? '', $l->status, $layersCount, '', '', '', '']);
                        continue;
                    }

                    foreach ($l->layers as $r) {
                        fputcsv($handle, [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $layupsCount, $l->name, $l->species ?? '', $l->status, $layersCount, $r->layer_order, $r->thickness, $r->width, $r->angle]);
                    }
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSingle(Request $request, Supplier $supplier)
    {
        $format   = $request->format ?? 'json';
        $filename = str($supplier->name)->slug()->toString();
        $supplier->load(['layups.layers']);

        return match ($format) {
            'csv'       => $this->exportSingleCsv($supplier, $filename),
            'xlsx'      => Excel::download(new SupplierFullExport($supplier), "{$filename}.xlsx"),
            'xlsx_flat' => Excel::download(new SupplierFlatExport($supplier), "{$filename}-flat.xlsx"),
            default     => $this->exportSingleJson($supplier, $filename),
        };
    }

    private function exportSingleJson(Supplier $supplier, string $filename)
    {
        $data = [
            [
                'supplier_name' => $supplier->name,
                'contact'       => $supplier->contact,
                'address'       => $supplier->address,
                'certification' => $supplier->certification,
                'layups_count'  => $supplier->layups->count(),
                'layups'        => $supplier->layups->map(fn ($l) => [
                    'layup_name'   => $l->name,
                    'species'      => $l->species,
                    'status'       => $l->status,
                    'layers_count' => $l->layers->count(),
                    'layers'       => $l->layers->map(fn ($r) => [
                        'layer_order' => $r->layer_order,
                        'thickness'   => $r->thickness,
                        'width'       => $r->width,
                        'angle'       => $r->angle,
                    ]),
                ]),
            ],
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => "attachment; filename=\"{$filename}.json\"",
        ], JSON_PRETTY_PRINT);
    }

    private function exportSingleCsv(Supplier $supplier, string $filename)
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function () use ($supplier) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'supplier_name', 'contact', 'address', 'certification', 'layups_count',
                'layup_name', 'species', 'status', 'layers_count',
                'layer_order', 'thickness', 'width', 'angle',
            ]);
            $layupsCount = $supplier->layups->count();
            foreach ($supplier->layups as $layup) {
                $layersCount = $layup->layers->count();
                if ($layup->layers->isEmpty()) {
                    fputcsv($handle, [
                        $supplier->name, $supplier->contact ?? '', $supplier->address ?? '', $supplier->certification ?? '', $layupsCount,
                        $layup->name, $layup->species ?? '', $layup->status, $layersCount,
                        '', '', '', '',
                    ]);
                    continue;
                }
                foreach ($layup->layers->sortBy('layer_order') as $layer) {
                    fputcsv($handle, [
                        $supplier->name, $supplier->contact ?? '', $supplier->address ?? '', $supplier->certification ?? '', $layupsCount,
                        $layup->name, $layup->species ?? '', $layup->status, $layersCount,
                        $layer->layer_order, $layer->thickness, $layer->width, $layer->angle,
                    ]);
                }
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'              => 'required|file|mimes:json,csv,xlsx,xls|max:10240',
            'conflict_strategy' => 'required|in:duplicate,overwrite,resolve',
        ]);

        $service = new CltImportService();

        try {
            $data = $service->parse($request->file('file'));

            if (empty($data)) {
                return redirect()->back()->with('error', 'The file contains no supplier data. Please check the file format and content.');
            }

            $conflicts         = $service->analyze($data);
            $layerConflicts    = collect($conflicts)->where('type', 'layer_order')->values();
            $alreadyDuplicated = in_array($request->conflict_strategy, ['overwrite', 'resolve'])
                ? collect()
                : collect($conflicts)->where('type', 'layup_already_duplicated')->values();
            $duplicateInFile   = collect($conflicts)->where('type', 'duplicate_layer_order_in_file')->values();
            $noLayupConflicts  = collect($conflicts)->where('type', 'supplier_no_layup')->values();

            if ($duplicateInFile->isNotEmpty()) {
                session(['import_conflicts' => $conflicts]);

                return redirect()->route('suppliers.index')
                    ->with('show_layer_conflict_modal', true)
                    ->with('layer_conflict_count', 0)
                    ->with('already_duplicated_count', 0)
                    ->with('duplicate_in_file_count', $duplicateInFile->count())
                    ->with('no_layup_count', $noLayupConflicts->count());
            }

            $hasDbConflict = $layerConflicts->isNotEmpty() || $alreadyDuplicated->isNotEmpty();

            if ($hasDbConflict && $request->conflict_strategy !== 'overwrite') {
                session([
                    'import_data'      => $data,
                    'import_strategy'  => $request->conflict_strategy,
                    'import_conflicts' => $conflicts,
                    'import_file_name' => $request->file('file')->getClientOriginalName(),
                ]);

                if ($request->conflict_strategy === 'resolve') {
                    return redirect()->route('suppliers.index')
                        ->with('show_conflict_resolver', true)
                        ->with('layer_conflict_count', $layerConflicts->count())
                        ->with('no_layup_count', $noLayupConflicts->count());
                }

                return redirect()->route('suppliers.index')
                    ->with('show_layer_conflict_modal', true)
                    ->with('layer_conflict_count', $layerConflicts->count())
                    ->with('already_duplicated_count', $alreadyDuplicated->count())
                    ->with('duplicate_in_file_count', 0)
                    ->with('no_layup_count', $noLayupConflicts->count());
            }

            $effectiveStrategy = $request->conflict_strategy === 'resolve' ? 'duplicate' : $request->conflict_strategy;
            $result = $service->execute($data, $effectiveStrategy);

            if ($result['created'] === 0 && $result['duplicated'] === 0 && $result['updated'] === 0 && $result['rejected'] === 0) {
                return redirect()->route('suppliers.index')
                    ->with('info', 'Import skipped. All data in the file is perfectly identical to existing records.');
            }

            $message = $this->buildImportMessage($result);

            return redirect()->route('suppliers.index')->with('success', $message);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importTemplate(string $format)
    {
        return match ($format) {
            'csv'  => $this->templateCsv(),
            'xlsx' => Excel::download(new ImportTemplateExport, 'import-template.xlsx'),
            default => $this->templateJson(),
        };
    }

    private function templateJson()
    {
        $data = [
            [
                'supplier_name' => 'PT Supplier Contoh',
                'contact'       => '021-123456',
                'address'       => 'Jakarta, Indonesia',
                'certification' => 'FSC',
                'layups'        => [
                    [
                        'layup_name' => 'Layup A',
                        'species'    => 'Pine',
                        'status'     => 'active',
                        'layers'     => [
                            ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                            ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="import-template.json"',
        ], JSON_PRETTY_PRINT);
    }

    private function templateCsv()
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="import-template.csv"',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['supplier_name', 'contact', 'address', 'certification', 'layup_name', 'species', 'status', 'layer_order', 'thickness', 'width', 'angle']);
            fputcsv($handle, ['PT Supplier Contoh', '021-123456', 'Jakarta, Indonesia', 'FSC', 'Layup A', 'Pine', 'active', 1, 40, 1200, 0]);
            fputcsv($handle, ['PT Supplier Contoh', '021-123456', 'Jakarta, Indonesia', 'FSC', 'Layup A', 'Pine', 'active', 2, 35, 1200, 90]);
            fputcsv($handle, ['PT Supplier Contoh', '021-123456', 'Jakarta, Indonesia', 'FSC', 'Layup B', 'Oak',  'draft',  1, 50, 1000, 0]);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importExecute(Request $request)
    {
        $request->validate(['action' => 'required|in:proceed,cancel']);

        if ($request->action === 'cancel') {
            session()->forget(['import_data', 'import_strategy', 'import_conflicts', 'import_file_name']);
            return redirect()->route('suppliers.index')->with('info', 'Import cancelled.');
        }

        $strategy = session('import_strategy', 'duplicate');
        $data     = session('import_data');
        session()->forget(['import_data', 'import_strategy', 'import_conflicts', 'import_file_name']);

        if (! $data) {
            return redirect()->route('suppliers.index')->with('error', 'Import session expired. Please try again.');
        }

        $service = new CltImportService();
        $result  = $service->execute($data, $strategy);

        if ($result['created'] === 0 && $result['duplicated'] === 0 && $result['updated'] === 0 && $result['rejected'] === 0) {
            return redirect()->route('suppliers.index')
                ->with('info', 'Import skipped. All data in the file is perfectly identical to existing records.');
        }

        return redirect()->route('suppliers.index')
            ->with('success', $this->buildImportMessage($result));
    }

    public function importResolve(Request $request)
    {
        $request->validate([
            'resolutions'              => 'required|array|min:1',
            'resolutions.*.supplier'   => 'required|string',
            'resolutions.*.layup'      => 'required|string',
            'resolutions.*.decision'   => 'required|in:keep,accept',
        ]);
    
        $data = session('import_data');
    
        if (! $data) {
            return redirect()->route('suppliers.index')
                ->with('error', 'Import session expired. Please upload the file again.');
        }
    
        $decisionMap = collect($request->resolutions)
            ->mapWithKeys(fn ($r) => ["{$r['supplier']}||{$r['layup']}" => $r['decision']])
            ->all();
    
        session()->forget(['import_data', 'import_strategy', 'import_conflicts', 'import_file_name']);
    
        $service = new CltImportService();
        $result  = $service->executeWithResolutions($data, $decisionMap);
    
        if ($result['created'] === 0 && $result['updated'] === 0 && $result['skipped'] === 0) {
            return redirect()->route('suppliers.index')
                ->with('info', 'Import skipped. All resolved data matches existing records.');
        }
    
        $parts = [];
        if ($result['created']  > 0) $parts[] = "{$result['created']} created";
        if ($result['updated']  > 0) $parts[] = "{$result['updated']} updated (incoming accepted)";
        if ($result['skipped']  > 0) $parts[] = "{$result['skipped']} kept existing";
        if ($result['rejected'] > 0) $parts[] = "{$result['rejected']} rejected";
    
        return redirect()->route('suppliers.index')
            ->with('success', 'Import complete. ' . implode(', ', $parts) . '.');
    }
}
