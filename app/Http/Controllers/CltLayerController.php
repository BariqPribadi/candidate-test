<?php

namespace App\Http\Controllers;

use App\Exports\CltLayersExport;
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

        return view('layers.index', compact('layers'));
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

        $layup->layers()->create($validated);

        return redirect()->route('suppliers.layups.show', [$supplier, $layup]);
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

        CltLayer::create($validated);

        return redirect()->route('layers.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier, CltLayup $layup, CltLayer $layer) {}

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

        $layer->update($validated);

        return $request->redirect_back === 'index'
            ? redirect()->route('layers.index')
            : redirect()->route('suppliers.layups.show', [$supplier, $layup]);

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier, CltLayup $layup, CltLayer $layer)
    {
        $layer->delete();

        return $request->redirect_back === 'index'
            ? redirect()->route('layers.index')
            : redirect()->route('suppliers.layups.show', [$supplier, $layup]);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'json';
        $layers = CltLayer::with(['layup.supplier'])
            ->orderBy('layer_order')
            ->get();

        return match ($format) {
            'csv' => $this->exportCsv($layers),
            'xlsx' => Excel::download(new CltLayersExport, 'layers.xlsx'),
            default => $this->exportJson($layers),
        };
    }

    private function exportJson($layers)
    {
        $data = $layers->map(fn ($l) => [
            'id' => $l->id,
            'layup' => $l->layup->name,
            'supplier' => $l->layup->supplier->name,
            'layer_order' => $l->layer_order,
            'thickness' => $l->thickness,
            'width' => $l->width,
            'angle' => $l->angle,
            'created_at' => $l->created_at->toDateString(),
        ]);

        return response()->json($data)
            ->header('Content-Disposition', 'attachment; filename="layers.json"');
    }

    private function exportCsv($layers)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="layers.csv"',
        ];

        $callback = function () use ($layers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Layup', 'Supplier', 'Layer Order', 'Thickness', 'Width', 'Angle', 'Created At']);

            foreach ($layers as $l) {
                fputcsv($handle, [
                    $l->id,
                    $l->layup->name,
                    $l->layup->supplier->name,
                    $l->layer_order,
                    $l->thickness,
                    $l->width,
                    $l->angle,
                    $l->created_at->toDateString(),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
