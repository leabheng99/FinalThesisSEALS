<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Invoices are read-only: they are created by PaymentService and only ever voided with their payment.
 */
class InvoiceController extends Controller
{
    public function getInvoices(Request $request)
    {
        $request->validate([
            'keyword' => 'nullable|string|max:100',
            'branch_id' => 'nullable|integer',
            'status' => 'nullable|in:issued,void',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ]);
        $keyword = $request->input('keyword');

        $invoices = Invoice::query()
            ->with(['issuer:id,name', 'branch:id,branch_code,branch_name'])
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('branch_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('issue_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('issue_date', '<=', $v))
            ->when($keyword, fn ($q) => $q->where(fn ($w) => $w->where('invoice_number', 'like', "%{$keyword}%")
                ->orWhere('snapshot->student->name', 'like', "%{$keyword}%")
                ->orWhere('snapshot->student->code', 'like', "%{$keyword}%")))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'invoices' => InvoiceResource::collection($invoices),
            'meta' => $this->paginationMeta($invoices),
        ], 200);
    }

    /**
     * Everything the print page needs: the invoice, its lines, its payment, and the school logo.
     */
    public function readInvoice(Request $request, int $id)
    {
        $invoice = Invoice::with(['items', 'payment.receiver:id,name', 'payment.voider:id,name', 'issuer:id,name'])
            ->visibleTo($request->user())
            ->findOrFail($id);

        return response([
            'invoice' => new InvoiceResource($invoice),
            'is_consistent' => $invoice->isConsistent(),
            'school_logo' => Setting::value('school_logo'),
        ], 200);
    }
}
