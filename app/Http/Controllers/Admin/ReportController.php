<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(public ReportService $reports) {}

    /**
     * Report 1: Revenue and order counts by period and category.
     */
    public function revenueByCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'category_id' => ['nullable', 'integer', 'exists:category,CategoryID'],
            'status' => ['nullable', 'string', 'in:new,paid,fulfilled,cancelled,refunded'],
        ]);

        $data = $this->reports->revenueByCategory(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            $validated['status'] ?? null
        );

        return response()->json(['data' => $data]);
    }

    /**
     * Report 2: Top-selling products.
     */
    public function topProducts(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->topProducts((int) $request->integer('limit', 10)),
        ]);
    }

    /**
     * Report 3: Top customers by spend and order count.
     */
    public function topCustomers(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->topCustomers((int) $request->integer('limit', 10)),
        ]);
    }

    /**
     * Report 4: Discount codes usage and impact summary.
     */
    public function discountUsage(): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->discountUsageSummary(),
        ]);
    }

    /**
     * Report 5: Cancelled and refunded orders summary.
     */
    public function cancelledAndRefunded(): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->cancelledAndRefundedSummary(),
        ]);
    }

    /**
     * Report 6: Order value statistics (AOV, min, max).
     */
    public function orderValueStats(): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->orderValueStatistics(),
        ]);
    }

    /**
     * Report 7: Detailed low-stock inventory report.
     */
    public function lowStock(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->lowStockProducts((int) $request->integer('threshold', 15)),
        ]);
    }

    /**
     * Report 8: Detailed order status transition audit log.
     */
    public function statusAudit(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->statusAuditLog((int) $request->integer('limit', 50)),
        ]);
    }

    /**
     * Report 9: Detailed orders with items and applied discounts.
     */
    public function orderDetails(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->detailedOrderLines((int) $request->integer('limit', 50)),
        ]);
    }

    /**
     * Report 10: Detailed active carts and potential revenue.
     */
    public function activeCarts(): JsonResponse
    {
        return response()->json([
            'data' => $this->reports->activeCartsSummary(),
        ]);
    }

    /**
     * Export filtered orders as a streamed CSV download.
     */
    public function exportOrdersCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'customer_id' => ['nullable', 'integer', 'exists:user,UserID'],
            'category_id' => ['nullable', 'integer', 'exists:category,CategoryID'],
        ]);

        $query = $this->reports->filteredOrdersForExport(
            $validated['from'] ?? null,
            $validated['to'] ?? null,
            isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
            isset($validated['category_id']) ? (int) $validated['category_id'] : null
        );

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'order_id',
                'order_date',
                'customer_name',
                'customer_email',
                'status',
                'is_delivery',
                'subtotal',
                'discount_total',
                'total',
                'currency',
            ]);

            foreach ($query->cursor() as $row) {
                fputcsv($handle, [
                    $row->order_id,
                    $row->order_date,
                    trim($row->first_name.' '.$row->last_name),
                    $row->customer_email,
                    $row->status,
                    (int) $row->is_delivery,
                    number_format((float) $row->subtotal, 2, '.', ''),
                    number_format((float) $row->discount_total, 2, '.', ''),
                    number_format((float) $row->total, 2, '.', ''),
                    $row->currency,
                ]);
            }

            fclose($handle);
        }, 'orders-export.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
