<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    /**
     * Display suppliers with search, status filtering and pagination.
     */
    public function index(Request $request)
    {
        $search = trim($request->input('search', ''));
        $status = $request->input('status', '');

        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('supplier_code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('tax_identification_number', 'like', "%{$search}%");
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                $query->where(
                    'is_active',
                    $status === 'active'
                );
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // Return only the table when the request is AJAX.
        if ($request->ajax()) {
            return view(
                'suppliers.partials.table',
                compact('suppliers')
            );
        }

        return view('suppliers.index', compact(
            'suppliers',
            'search',
            'status'
        ));
    }

    /**
     * Show the supplier creation form.
     */
    public function create()
    {
        return view('suppliers.create');
    }

    /**
     * Store a new supplier.
     */
    public function store(Request $request)
    {
        $data = $this->validateSupplier($request);

        // An empty supplier code means automatic generation.
        $supplierCode = $data['supplier_code'] ?: null;

        unset($data['supplier_code']);

        $supplier = DB::transaction(function () use (
            $data,
            $supplierCode
        ) {
            /*
             * The database column is NOT NULL.
             * Create using a temporary unique code, then replace it
             * with the generated code after the ID is available.
             */
            $supplier = Supplier::create([
                ...$data,
                'supplier_code' => $supplierCode
                    ?? 'TMP-' . Str::random(20),
                'is_active' => true,
            ]);

            if ($supplierCode === null) {
                $supplier->update([
                    'supplier_code' => $this->generateSupplierCode(
                        $supplier->id
                    ),
                ]);
            }

            return $supplier;
        });

        return redirect()
            ->route('suppliers.index')
            ->with(
                'success',
                "Supplier {$supplier->name} was created successfully."
            );
    }

    /**
     * Show the supplier editing form.
     */
    public function edit(Supplier $supplier)
    {
        return view('suppliers.edit', compact('supplier'));
    }

    /**
     * Update an existing supplier.
     */
    public function update(Request $request, Supplier $supplier)
    {
        $data = $this->validateSupplier($request, $supplier);

        // Empty code on edit means keep the existing code.
        if (empty($data['supplier_code'])) {
            unset($data['supplier_code']);
        }

        $supplier->update($data);

        return redirect()
            ->route('suppliers.index')
            ->with(
                'success',
                "Supplier {$supplier->name} was updated successfully."
            );
    }

    /**
     * Activate or deactivate a supplier.
     */
    public function toggleActive(Supplier $supplier)
    {
        $supplier->update([
            'is_active' => !$supplier->is_active,
        ]);

        return redirect()
            ->route('suppliers.index')
            ->with(
                'success',
                $supplier->is_active
                    ? 'Supplier activated successfully.'
                    : 'Supplier deactivated successfully.'
            );
    }

    /**
     * Validate supplier information.
     */
    private function validateSupplier(
        Request $request,
        ?Supplier $supplier = null
    ): array {
        // Normalize optional supplier code.
        $request->merge([
            'supplier_code' => trim(
                (string) $request->input('supplier_code')
            ) ?: null,
        ]);

        return $request->validate([
            'supplier_code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('suppliers', 'supplier_code')
                    ->ignore($supplier?->id),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'contact_person' => [
                'nullable',
                'string',
                'max:150',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
            ],

            'tax_identification_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);
    }

    /**
     * Generate a unique supplier code.
     *
     * Uses the supplier ID as the starting number.
     * Checks soft-deleted suppliers too because the database
     * unique index still applies to their supplier codes.
     */
    private function generateSupplierCode(int $supplierId): string
    {
        $number = $supplierId;

        do {
            $code = 'SUP-' . str_pad(
                (string) $number,
                6,
                '0',
                STR_PAD_LEFT
            );

            $exists = Supplier::withTrashed()
                ->where('supplier_code', $code)
                ->exists();

            $number++;
        } while ($exists);

        return $code;
    }
}
