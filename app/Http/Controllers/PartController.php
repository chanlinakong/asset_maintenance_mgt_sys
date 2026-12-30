<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\PartCategory;
use App\Models\PartType;
use App\Models\PartUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->input('search', ''));
        $status = $request->input('status', '');

        $parts = Part::query()
            ->with([
                'category:id,name,is_active',
                'partUnit:id,name,abbreviation,is_active',
                'partType:id,name,is_active',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('part_code', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('category', function ($categoryQuery) use ($search) {
                            $categoryQuery->where(
                                'name',
                                'like',
                                "%{$search}%"
                            );
                        })
                        ->orWhereHas('partType', function ($typeQuery) use ($search) {
                            $typeQuery->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('partUnit', function ($unitQuery) use ($search) {
                            $unitQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('abbreviation', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status === 'active', function ($query) {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', function ($query) {
                $query->where('is_active', false);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        if ($request->ajax()) {
            return view('parts.partials.table', compact('parts'));
        }

        return view('parts.index', compact(
            'parts',
            'search',
            'status'
        ));
    }

    public function create()
    {
        $returnTo = $this->safeReturnTo(
            request('return_to')
        );

        return view('parts.create', [
            ...$this->getPartFormOptions(),
            'returnTo' => $returnTo,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'return_to' => ['nullable', 'string', 'max:2048'],
        ]);

        $data = $this->validatePart($request);

        $part = Part::create([
            ...$data,
            'is_active' => true,
        ]);

        $returnTo = $this->safeReturnTo(
            $request->input('return_to')
        );

        $separator = str_contains($returnTo, '?') ? '&' : '?';

        return redirect()->to(
            $returnTo . $separator . 'new_part_id=' . $part->id
        )->with('success', 'Spare part created successfully.');
    }

    public function edit(Part $part)
    {
        $part->load('attachments');
        return view('parts.edit', [
            'part' => $part,
            ...$this->getPartFormOptions($part),
        ]);
    }

    public function update(Request $request, Part $part)
    {
        $data = $this->validatePart($request, $part);

        // is_active is managed separately through toggleActive().
        // stock_quantity is managed by inventory transactions.
        $part->update($data);

        return redirect()
            ->route('parts.index')
            ->with('success', 'Spare part updated successfully.');
    }

    public function show(Part $part): View
    {
        $part->load([
            'category:id,name',
            'partUnit:id,name,abbreviation',
            'partType:id,name',
            'attachments',
            'maintenanceParts.maintenanceRecord.vehicle:id,vehicle_code',
        ]);

        $stock = DB::table('inventory_fifo_layers')
            ->where('part_id', $part->id)
            ->where('remaining_quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(remaining_quantity), 0) AS total_quantity')
            ->selectRaw(
                'COALESCE(SUM(remaining_quantity * unit_cost), 0) AS stock_value'
            )
            ->first();

        $part->setAttribute(
            'total_quantity',
            (float) ($stock->total_quantity ?? 0)
        );

        $part->setAttribute(
            'stock_value',
            (float) ($stock->stock_value ?? 0)
        );

        return view('parts.show', compact('part'));
    }

    public function toggleActive(Part $part)
    {
        $part->update([
            'is_active' => !$part->is_active,
        ]);

        return back()->with(
            'success',
            $part->is_active
                ? 'Spare part activated successfully.'
                : 'Spare part deactivated successfully.'
        );
    }

    private function validatePart(
        Request $request,
        ?Part $part = null
    ): array {
        $activeOrCurrent = function (string $table, ?int $currentId = null) {
            return Rule::exists($table, 'id')
                ->where(function ($query) use ($currentId) {
                    $query->where('is_active', true);

                    if ($currentId !== null) {
                        $query->orWhere('id', $currentId);
                    }
                });
        };

        $partCodeUnique = Rule::unique('parts', 'part_code');

        $barcodeUnique = Rule::unique('parts', 'barcode');

        if ($part) {
            $partCodeUnique->ignore($part->id);
            $barcodeUnique->ignore($part->id);
        }

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'part_code' => [
                'required',
                'string',
                'max:50',
                $partCodeUnique,
            ],

            'barcode' => [
                'nullable',
                'string',
                'max:100',
                $barcodeUnique,
            ],

            'category_id' => [
                'nullable',
                'integer',
                $activeOrCurrent(
                    'part_categories',
                    $part?->category_id
                ),
            ],

            'unit_id' => [
                'required',
                'integer',
                $activeOrCurrent(
                    'part_units',
                    $part?->unit_id
                ),
            ],

            'part_type_id' => [
                'required',
                'integer',
                $activeOrCurrent(
                    'part_types',
                    $part?->part_type_id
                ),
            ],

            'default_unit_cost' => [
                'required',
                'numeric',
                'min:0',
            ],

            'default_sale_price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'is_stock_tracked' => [
                'required',
                'boolean',
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ], [
            'part_code.unique' => 'This part code is already in use.',
            'barcode.unique' => 'This barcode is already assigned to another part.',
            'category_id.exists' => 'The selected category is unavailable.',
            'unit_id.exists' => 'The selected unit is unavailable.',
            'part_type_id.exists' => 'The selected part type is unavailable.',
        ]);
    }

    private function safeReturnTo(?string $url): string
    {
        if (
            $url &&
            str_starts_with($url, '/') &&
            !str_starts_with($url, '//') &&
            !str_contains($url, '\\')
        ) {
            return $url;
        }

        return route('parts.index');
    }

    private function getPartFormOptions(?Part $part = null): array
    {
        $categories = PartCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $units = PartUnit::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'abbreviation']);

        $partTypes = PartType::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        // Retain the currently assigned master records when inactive.
        if ($part) {
            if (
                $part->category_id &&
                !$categories->contains('id', $part->category_id)
            ) {
                $currentCategory = PartCategory::find($part->category_id);

                if ($currentCategory) {
                    $categories->push($currentCategory);
                }
            }

            if (
                $part->unit_id &&
                !$units->contains('id', $part->unit_id)
            ) {
                $currentUnit = PartUnit::find($part->unit_id);

                if ($currentUnit) {
                    $units->push($currentUnit);
                }
            }

            if (
                $part->part_type_id &&
                !$partTypes->contains('id', $part->part_type_id)
            ) {
                $currentPartType = PartType::find($part->part_type_id);

                if ($currentPartType) {
                    $partTypes->push($currentPartType);
                }
            }
        }

        return compact(
            'categories',
            'units',
            'partTypes'
        );
    }
}
