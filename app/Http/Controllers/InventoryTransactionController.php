<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryTransactionRequest;
use App\Http\Requests\UpdateInventoryTransactionRequest;
use App\Models\InventoryTransaction;
use App\Services\Inventory\InventoryTransactionDraftService;
use App\Services\Inventory\InventoryTransactionPostingService;
use App\Http\Requests\Inventory\ReverseInventoryTransactionRequest;
use App\Services\Inventory\InventoryTransactionReversalService;
use App\Models\InventoryTransactionItem;
use App\Models\Part;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryTransactionController extends Controller
{
    public function __construct(
        protected InventoryTransactionDraftService $draftService,
        protected InventoryTransactionPostingService $postingService,
    ) {
    }

    public function index(Request $request): View|\Illuminate\Http\Response
    {
        $search = trim((string) $request->query('search', ''));
        $type = $request->query('type', '');
        $status = $request->query('status', '');

        $transactions = InventoryTransaction::query()
            ->with([
                'warehouse',
                'relatedWarehouse',
                'createdBy',
                'postedBy',
                'reversalOf',
                'reversedBy',
            ])
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($type, [
                    InventoryTransaction::TYPE_RECEIPT,
                    InventoryTransaction::TYPE_ISSUE,
                    InventoryTransaction::TYPE_RETURN,
                    InventoryTransaction::TYPE_TRANSFER,
                    InventoryTransaction::TYPE_ADJUSTMENT,
                ], true),
                fn(Builder $query) => $query->where('transaction_type', $type)
            )
            ->when(
                in_array($status, [
                    InventoryTransaction::STATUS_DRAFT,
                    InventoryTransaction::STATUS_POSTED,
                    InventoryTransaction::STATUS_CANCELLED,
                ], true),
                fn(Builder $query) => $query->where('status', $status)
            )
            ->latest('transaction_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->view(
                'inventory.transactions.partials.table',
                compact('transactions')
            );
        }

        return view('inventory.transactions.index', compact(
            'transactions',
            'search',
            'type',
            'status'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', InventoryTransaction::class);

        return view(
            'inventory.transactions.create',
            $this->transactionFormData()
        );
    }

    public function store(
        StoreInventoryTransactionRequest $request
    ): RedirectResponse {
        $transaction = $this->draftService->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('inventory.transactions.show', $transaction)
            ->with('success', 'Inventory transaction draft created successfully.');
    }

    public function show(InventoryTransaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load([
            'warehouse',
            'relatedWarehouse',
            'createdBy',
            'postedBy',
            'reversalOf',
            'reversedBy',

            'items.part',

            'items.fifoLayers.sourceFifoLayer',

            'items.fifoAllocations.fifoLayer',

            'items.returnAllocations.originalFifoAllocation.fifoLayer',
        ]);

        return view('inventory.transactions.show', compact('transaction'));
    }

    public function edit(InventoryTransaction $transaction): View
    {
        Gate::authorize('update', $transaction);

        $transaction->load('items.part', 'warehouse', 'relatedWarehouse');

        return view('inventory.transactions.edit', [
            ...$this->transactionFormData(),
            'transaction' => $transaction,
        ]);
    }

    public function update(
        UpdateInventoryTransactionRequest $request,
        InventoryTransaction $transaction
    ): RedirectResponse {
        $updated = $this->draftService->update(
            $transaction->id,
            $request->validated()
        );

        return redirect()
            ->route('inventory.transactions.show', $updated)
            ->with('success', 'Inventory transaction draft updated successfully.');
    }

    public function post(
        InventoryTransaction $transaction,
        Request $request
    ): RedirectResponse {
        Gate::authorize('post', $transaction);

        $posted = $this->postingService->post(
            $transaction->id,
            (int) $request->user()->id
        );

        return redirect()
            ->route('inventory.transactions.show', $posted)
            ->with('success', 'Inventory transaction posted successfully.');
    }

    public function cancel(
        InventoryTransaction $transaction
    ): RedirectResponse {
        Gate::authorize('cancel', $transaction);

        $cancelled = $this->draftService->cancel(
            $transaction->id
        );

        return redirect()
            ->route('inventory.transactions.show', $cancelled)
            ->with('success', 'Inventory transaction cancelled successfully.');
    }

    public function reverse(
        ReverseInventoryTransactionRequest $request,
        InventoryTransaction $transaction,
        InventoryTransactionReversalService $reversalService
    ) {
        $reversal = $reversalService->reverse(
            transactionId: $transaction->id,
            userId: $request->user()->id,
            reason: $request->validated('reason'),
        );

        return redirect()
            ->route('inventory.transactions.show', $reversal)
            ->with('success', 'Inventory transaction reversed successfully.');
    }

    private function transactionFormData(): array
    {
        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $parts = Part::query()
            ->where('is_active', true)
            ->where('is_stock_tracked', true)
            ->with('partUnit')
            ->orderBy('name')
            ->get();

        $returnableIssueItems = InventoryTransactionItem::query()
            ->with(['part', 'transaction'])
            ->whereHas('transaction', function (Builder $query) {
                $query->where('transaction_type', InventoryTransaction::TYPE_ISSUE)
                    ->where('status', InventoryTransaction::STATUS_POSTED)
                    ->whereDoesntHave('reversedBy');
            })
            ->whereHas('part', function (Builder $query) {
                $query->where('is_active', true)
                    ->where('is_stock_tracked', true);
            })
            ->latest('id')
            ->get();

        return compact('warehouses', 'parts', 'returnableIssueItems');
    }
}
