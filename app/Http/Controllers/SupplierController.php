<?php

namespace App\Http\Controllers;

use App\Exports\SuppliersExport;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class SupplierController extends Controller
{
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

        Supplier::create($validated);

        return redirect()->route('suppliers.index');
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

        $supplier->update($validated);

        return $request->redirect_back === 'index'
            ? redirect()->route('suppliers.index')
            : redirect()->route('suppliers.show', $supplier);
    }

    public function destroy(Supplier $supplier)
    {
        $supplier->delete();

        return redirect()->route('suppliers.index');
    }

    public function export(Request $request)
    {
        $format = $request->format ?? 'json';
        $suppliers = Supplier::withCount('layups')
            ->latest()
            ->get();

        return match ($format) {
            'csv' => $this->exportCsv($suppliers),
            'xlsx' => Excel::download(new SuppliersExport, 'suppliers.xlsx'),
            default => $this->exportJson($suppliers),
        };
    }

    private function exportJson($suppliers)
    {
        $data = $suppliers->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'contact' => $s->contact,
            'address' => $s->address,
            'certification' => $s->certification,
            'layups_count' => $s->layups_count,
            'created_at' => $s->created_at->toDateString(),
        ]);

        return response()->json($data)
            ->header('Content-Disposition', 'attachment; filename="suppliers.json"');
    }

    private function exportCsv($suppliers)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="suppliers.csv"',
        ];

        $callback = function () use ($suppliers) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Name', 'Contact', 'Address', 'Certification', 'Total Layups', 'Created At']);
            foreach ($suppliers as $s) {
                fputcsv($handle, [
                    $s->id,
                    $s->name,
                    $s->contact ?? '',
                    $s->address ?? '',
                    $s->certification ?? '',
                    $s->layups_count,
                    $s->created_at->toDateString(),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
