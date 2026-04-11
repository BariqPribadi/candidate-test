<?php

namespace App\Http\Controllers;

use App\Exports\CltLayupsExport;
use App\Models\CltLayup;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class CltLayupController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $allSpecies = CltLayup::distinct()
            ->orderBy('species')
            ->pluck('species')
            ->filter()
            ->values();

        $layups = CltLayup::with('supplier')
            ->withCount('layers')
            ->withSum('layers', 'thickness')
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->supplier, fn ($q, $s) => $q->whereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$s}%")))
            ->when($request->sort === 'layers_asc', fn ($q) => $q->orderBy('layers_count', 'asc'))
            ->when($request->sort === 'layers_desc', fn ($q) => $q->orderBy('layers_count', 'desc'))
            ->when($request->species, fn ($q, $s) => $q->where('species', $s))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when(! $request->sort, fn ($q) => $q->latest())
            ->paginate(8)
            ->withQueryString();

        return view('layups.index', compact('layups', 'allSpecies'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Supplier $supplier)
    {
        return view('suppliers.layups.create', compact('supplier'));
    }

    public function createStandalone()
    {
        $suppliers = Supplier::orderBy('name')->get();

        return view('layups.create', compact('suppliers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'species' => 'nullable|string|max:255',
            'status' => 'required|in:active,draft,archived',
        ]);

        $supplier->layups()->create($validated);

        return redirect()->route('suppliers.show', $supplier);
    }

    public function storeStandalone(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'name' => 'required|string|max:255',
            'species' => 'nullable|string|max:255',
            'status' => 'required|in:active,draft,archived',
        ]);

        CltLayup::create($validated);

        return redirect()->route('layups.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Supplier $supplier, CltLayup $layup)
    {
        $layup->load(['layers' => fn ($q) => $q->orderBy('layer_order')]);

        return view('suppliers.layups.show', compact('supplier', 'layup'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Supplier $supplier, CltLayup $layup)
    {
        return view('suppliers.layups.edit', compact('supplier', 'layup'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Supplier $supplier, CltLayup $layup)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'species' => 'nullable|string|max:255',
            'status' => 'required|in:active,draft,archived',
        ]);

        $layup->update($validated);

        return match ($request->redirect_back) {
            'index' => redirect()->route('layups.index'),
            'layup_show' => redirect()->route('suppliers.layups.show', [$supplier, $layup]),
            default => redirect()->route('suppliers.show', $supplier),
        };
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Supplier $supplier, CltLayup $layup)
    {
        $layup->delete();

        return $request->redirect_back === 'layups_index'
            ? redirect()->route('layups.index')
            : redirect()->route('suppliers.show', $supplier);
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'json';
        $layups = CltLayup::with('supplier')
            ->withCount('layers')
            ->withSum('layers', 'thickness')
            ->when($request->supplier_id, fn ($q, $id) => $q->where('supplier_id', $id))
            ->latest()
            ->get();

        return match ($format) {
            'csv' => $this->exportCsv($layups),
            'xlsx' => Excel::download(new CltLayupsExport, 'layups.xlsx'),
            default => $this->exportJson($layups)
        };
    }

    private function exportJson($layups)
    {
        $data = $layups->map(fn ($l) => [
            'id' => $l->id,
            'name' => $l->name,
            'supplier' => $l->supplier->name,
            'species' => $l->species,
            'status' => $l->status,
            'layers_count' => $l->layers_count,
            'total_thickness' => $l->layers_sum_thickness,
            'created_at' => $l->created_at->toDateString(),
        ]);

        return response()->json($data)->header('Content-Disposition', 'attachment; filename="layups.json"');
    }

    private function exportCsv($layups)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="layups.csv"',
        ];

        $callback = function () use ($layups) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Name', 'Supplier', 'Species', 'Status', 'Layer Count', 'Total Thickness (mm)', 'Created At']);
            foreach ($layups as $l) {
                fputcsv($handle, [
                    $l->id,
                    $l->name,
                    $l->supplier->name,
                    $l->species ?? '',
                    $l->status,
                    $l->layers_count,
                    $l->layers_sum_thickness ?? 0,
                    $l->created_at->toDateString(),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
