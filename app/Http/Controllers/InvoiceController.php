<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(50);

        $rows = $invoices->getCollection()->map(fn (Invoice $invoice) => [
            'id' => $invoice->id,
            'customer' => $invoice->customer->name,
            'item_count' => $invoice->items()->count(),
            'total' => $invoice->total,
            'due_date' => $invoice->due_date->format('Y-m-d'),
        ]);

        return response()->json($invoices->setCollection($rows));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'due_date' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ]);

        $invoice = DB::transaction(function () use ($data, $request) {
            $subtotal = collect($data['items'])->sum(fn (array $item) => $item['qty'] * $item['price']);
            $tax = (int) round($subtotal * 11 / 100);

            $invoice = Invoice::create([
                'user_id' => $request->user()->id,
                'customer_id' => $data['customer_id'],
                'due_date' => $data['due_date'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
            ]);

            $invoice->items()->createMany($data['items']);

            return $invoice;
        });

        $this->syncToAccounting($invoice);

        return response()->json($invoice->load('items'), 201);
    }

    public function show(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);

        return response()->json($invoice->load('customer', 'items'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'customer_id' => ['sometimes', 'integer', 'exists:customers,id'],
            'due_date' => ['sometimes', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice->update($data);

        return response()->json($invoice);
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();

        return response()->noContent();
    }

    public function dailySummary(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $date = $request->input('date') ?? now()->toDateString();

        $query = Invoice::where('user_id', $request->user()->id)
            ->whereDate('created_at', $date);

        return response()->json([
            'date' => $date,
            'count' => $query->count(),
            'total' => (int) $query->sum('total'),
        ]);
    }

    private function syncToAccounting(Invoice $invoice): void
    {
        try {
            Http::timeout(5)->post(config('services.accounting.url'), $invoice->toArray());

            $invoice->update(['synced_at' => now()]);
        } catch (\Exception $e) {
        }
    }
}
