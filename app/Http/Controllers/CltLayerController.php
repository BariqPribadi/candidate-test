<?php

namespace App\Http\Controllers;

use App\Exports\LayersExport;
use App\Exports\LayerExport;
use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CltLayerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $layers = CltLayer::with(['layup.supplier'])
            ->when($request->supplier, fn ($q, $s) => $q->whereHas('layup.supplier', fn ($q) => $q->where('name', 'like', "%{$s}%")))
            ->when($request->search, fn ($q, $s) => $q->whereHas('layup', fn ($q) => $q->where('name', 'like', "%{$s}%")))
            ->latest()->paginate(8)->withQueryString();

        $allSuppliers = Supplier::orderBy('name')->get();
        $allLayups    = CltLayup::orderBy('name')->get()
            ->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'supplier_id' => $l->supplier_id]);

        return view('layers.index', compact('layers', 'allSuppliers', 'allLayups'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Supplier $supplier, CltLayup $layup)
    {
        return view('suppliers.layups.layers.create', compact('supplier', 'layup'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Supplier $supplier, CltLayup $layup)
    {
        $validated = $request->validate([
            'layer_order' => 'required|integer|min:1',
            'thickness' => 'required|numeric|min:0',
            'width' => 'required|numeric|min:0',
            'angle' => 'required|numeric|min:0|max:360',
        ]);

        try {
            $layer = $layup->layers()->create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create layer. Please try again.');
        }

        return redirect()->route('suppliers.layups.show', [$supplier, $layup])
            ->with('success', "Layer #{$layer->layer_order} has been created.");
    }

    public function createStandalone()
    {
        $suppliers = Supplier::orderBy('name')->get();
        $layups = CltLayup::with('supplier')->orderBy('name')->get();

        return view('layers.create', compact('suppliers', 'layups'));
    }

    public function storeStandalone(Request $request)
    {
        $validated = $request->validate([
            'layup_id' => 'required|exists:clt_layups,id',
            'layer_order' => 'required|integer|min:1',
            'thickness' => 'required|numeric|min:0',
            'width' => 'required|numeric|min:0',
            'angle' => 'required|numeric|min:0|max:360',
        ]);

        try {
            $layer = CltLayer::create($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to create layer. Please try again.');
        }

        return redirect()->route('layers.index')
            ->with('success', "Layer #{$layer->layer_order} has been created.");
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $_supplier, CltLayup $_layup, CltLayer $_layer) {}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        return view('suppliers.layups.layers.edit', compact('supplier', 'layup', 'layer'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        $validated = $request->validate([
            'layer_order' => 'required|integer|min:1',
            'thickness' => 'required|numeric|min:0',
            'width' => 'required|numeric|min:0',
            'angle' => 'required|numeric|min:0|max:360',
        ]);

        try {
            $layer->update($validated);
        } catch (\Exception) {
            return redirect()->back()->withInput()->with('error', 'Failed to update layer. Please try again.');
        }

        $message = "Layer #{$layer->layer_order} has been updated.";

        return $request->redirect_back === 'index'
            ? redirect()->route('layers.index')->with('success', $message)
            : redirect()->route('suppliers.layups.show', [$supplier, $layup])->with('success', $message);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        $order = $layer->layer_order;

        try {
            $layer->delete();
        } catch (\Exception) {
            $errorTarget = $request->redirect_back === 'index'
                ? redirect()->route('layers.index')
                : redirect()->route('suppliers.layups.show', [$supplier, $layup]);

            return $errorTarget->with('error', "Failed to delete Layer #{$order}. Please try again.");
        }

        $message = "Layer #{$order} has been deleted.";

        return $request->redirect_back === 'index'
            ? redirect()->route('layers.index')->with('success', $message)
            : redirect()->route('suppliers.layups.show', [$supplier, $layup])->with('success', $message);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'json';
        $layers = CltLayer::with(['layup.supplier'])
            ->orderBy('layer_order')
            ->get();

        return match ($format) {
            'csv' => $this->exportCsv($layers),
            'xlsx' => Excel::download(new LayersExport, 'layers.xlsx'),
            default => $this->exportJson($layers),
        };
    }

    private function exportJson($layers)
    {
        $data = $layers->map(fn ($l) => [
            'layup_name' => $l->layup->name,
            'supplier_name' => $l->layup->supplier->name,
            'layer_order' => $l->layer_order,
            'thickness'   => $l->thickness,
            'width'       => $l->width,
            'angle'       => $l->angle,
        ]);

        return response()->json($data, 200, [
            'Content-Disposition' => 'attachment; filename="layers.json"',
        ], JSON_PRETTY_PRINT);
    }

    private function exportCsv($layers)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="layers.csv"',
        ];

        $callback = function () use ($layers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle']);

            foreach ($layers as $l) {
                fputcsv($handle, [
                    $l->layup->name,
                    $l->layup->supplier->name,
                    $l->layer_order,
                    $l->thickness,
                    $l->width,
                    $l->angle,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSingle(Request $request, CltLayer $layer)
    {
        $layer->load('layup.supplier');
        $format = $request->format ?? 'json';
        $filename = 'layer-' . $layer->id;

        return match ($format) {
            'csv'  => $this->exportSingleCsv($layer, $filename),
            'xlsx' => Excel::download(new LayerExport($layer), "{$filename}.xlsx"),
            default => $this->exportSingleJson($layer, $filename),
        };
    }

    private function exportSingleJson(CltLayer $layer, string $filename)
    {
        $data = [
            [
                'layup_name' => $layer->layup->name,
                'supplier_name' => $layer->layup->supplier->name,
                'layer_order' => $layer->layer_order,
                'thickness'   => $layer->thickness,
                'width'       => $layer->width,
                'angle'       => $layer->angle,
            ],
        ];

        return response()->json($data, 200, [
            'Content-Disposition' => "attachment; filename=\"{$filename}.json\"",
        ], JSON_PRETTY_PRINT);
    }

    private function exportSingleCsv(CltLayer $layer, string $filename)
    {
        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}.csv\"",
        ];

        $callback = function () use ($layer) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle']);
            fputcsv($handle, [
                $layer->layup->name,
                $layer->layup->supplier->name,
                $layer->layer_order,
                $layer->thickness,
                $layer->width,
                $layer->angle,
            ]);
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file'              => 'required|file|mimes:json,csv,xlsx,xls|max:10240',
            'layup_id'          => 'required|exists:clt_layups,id',
            'conflict_strategy' => 'required|in:overwrite,skip',
        ]);

        $layup = CltLayup::findOrFail($request->layup_id);

        try {
            $layers = $this->parseLayerFile($request->file('file'));

            if (empty($layers)) {
                return redirect()->back()->with('error', 'The file contains no layer data.');
            }

            $orders     = array_column($layers, 'layer_order');
            $duplicates = array_keys(array_filter(array_count_values($orders), fn ($c) => $c > 1));
            if (! empty($duplicates)) {
                return redirect()->back()->with('error', 'File contains duplicate layer orders: ' . implode(', ', $duplicates) . '. Please fix the file before importing.');
            }

            $existingLayers = $layup->layers()->get()->keyBy('layer_order');
            $result         = ['created' => 0, 'updated' => 0, 'skipped' => 0];

            foreach ($layers as $layerData) {
                $existing = $existingLayers->get($layerData['layer_order']);

                if ($existing) {
                    if ($request->conflict_strategy === 'overwrite') {
                        $existing->update([
                            'thickness' => $layerData['thickness'],
                            'width'     => $layerData['width'],
                            'angle'     => $layerData['angle'],
                        ]);
                        $result['updated']++;
                    } else {
                        $result['skipped']++;
                    }
                } else {
                    $layup->layers()->create($layerData);
                    $result['created']++;
                }
            }

            if ($result['created'] === 0 && $result['updated'] === 0 && $result['skipped'] === 0) {
                return redirect()->route('layers.index')->with('info', 'Nothing to import — file is empty or all layers already exist.');
            }

            $parts = [];
            if ($result['created'] > 0) $parts[] = "{$result['created']} added";
            if ($result['updated'] > 0) $parts[] = "{$result['updated']} updated";
            if ($result['skipped'] > 0) $parts[] = "{$result['skipped']} skipped (conflict)";

            return redirect()->route('layers.index')->with('success', 'Import complete. ' . implode(', ', $parts) . '.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function importTemplate(string $format)
    {
        return match ($format) {
            'csv'  => response()->stream(function () {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['layer_order', 'thickness', 'width', 'angle']);
                fputcsv($handle, [1, 40, 1200, 0]);
                fputcsv($handle, [2, 35, 1200, 90]);
                fputcsv($handle, [3, 40, 1000, 0]);
                fclose($handle);
            }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="layer-import-template.csv"']),
            default => response()->json([
                ['layer_order' => 1, 'thickness' => 40, 'width' => 1200, 'angle' => 0],
                ['layer_order' => 2, 'thickness' => 35, 'width' => 1200, 'angle' => 90],
                ['layer_order' => 3, 'thickness' => 40, 'width' => 1000, 'angle' => 0],
            ], 200, ['Content-Disposition' => 'attachment; filename="layer-import-template.json"'], JSON_PRETTY_PRINT),
        };
    }

    private function parseLayerFile(\Illuminate\Http\UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'json') {
            $data = json_decode(file_get_contents($file->getRealPath()), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \InvalidArgumentException('Invalid JSON file.');
            }
            $data = array_is_list($data) ? $data : [$data];
            return array_map(fn ($row) => [
                'layer_order' => (int)   ($row['layer_order'] ?? 0),
                'thickness'   => (float) ($row['thickness']   ?? 0),
                'width'       => (float) ($row['width']       ?? 0),
                'angle'       => (float) ($row['angle']       ?? 0),
            ], $data);
        }

        if ($ext === 'csv') {
            $handle  = fopen($file->getRealPath(), 'r');
            $headers = array_map(fn ($h) => strtolower(trim($h)), fgetcsv($handle));
            $rows    = [];
            while (($row = fgetcsv($handle)) !== false) {
                $r = array_combine($headers, $row);
                if (! array_filter($r)) continue;
                $rows[] = [
                    'layer_order' => (int)   ($r['layer_order']        ?? 0),
                    'thickness'   => (float) ($r['thickness (mm)']     ?? $r['thickness'] ?? 0),
                    'width'       => (float) ($r['width (mm)']         ?? $r['width']     ?? 0),
                    'angle'       => (float) ($r['angle (°)']          ?? $r['angle']     ?? 0),
                ];
            }
            fclose($handle);
            return $rows;
        }

        if (in_array($ext, ['xlsx', 'xls'])) {
            $rows    = Excel::toArray([], $file)[0];
            $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
            $result  = [];
            foreach (array_slice($rows, 1) as $row) {
                if (! array_filter($row)) continue;
                $r        = array_combine($headers, $row);
                $result[] = [
                    'layer_order' => (int)   ($r['layer_order']    ?? 0),
                    'thickness'   => (float) ($r['thickness (mm)'] ?? $r['thickness'] ?? 0),
                    'width'       => (float) ($r['width (mm)']     ?? $r['width']     ?? 0),
                    'angle'       => (float) ($r['angle (°)']      ?? $r['angle']     ?? 0),
                ];
            }
            return $result;
        }

        throw new \InvalidArgumentException('Unsupported file format.');
    }
}
