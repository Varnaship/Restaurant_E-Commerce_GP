<?php

namespace App\Services;

use App\Models\Purchase;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(public StoredProcedureService $storedProcedures) {}

    /**
     * Report 1: Revenue and order counts grouped by category for a period (via SP).
     *
     * @return list<array<string, mixed>>
     */
    public function revenueByCategory(?string $from, ?string $to, ?int $categoryId, ?string $status): array
    {
        return $this->storedProcedures->reportSalesByCategoryPeriod($from, $to, $categoryId, $status);
    }

    /**
     * Report 2: Top-selling products using JOIN + aggregates + GROUP BY.
     *
     * @return list<array<string, mixed>>
     */
    public function topProducts(int $limit = 10): array
    {
        $rows = DB::table('product_purchase as pp')
            ->join('product as p', 'p.ProductID', '=', 'pp.Product_ProductID')
            ->join('purchase as o', 'o.PurchaseID', '=', 'pp.Purchase_PurchaseID')
            ->whereNotIn('o.status', [Purchase::STATUS_CANCELLED, Purchase::STATUS_REFUNDED])
            ->groupBy('p.ProductID', 'p.ProductName', 'p.ProductPrice')
            ->select([
                'p.ProductID as product_id',
                'p.ProductName as product_name',
                'p.ProductPrice as current_price',
                DB::raw('COUNT(DISTINCT o.PurchaseID) as order_count'),
                DB::raw('SUM(pp.quantity) as total_units_sold'),
                DB::raw('SUM(pp.line_total) as total_revenue'),
            ])
            ->orderByDesc('total_units_sold')
            ->limit(max(1, min(50, $limit)))
            ->get();

        return $rows->map(static fn (object $row): array => [
            'product_id' => (int) $row->product_id,
            'product_name' => $row->product_name,
            'current_price' => (float) $row->current_price,
            'order_count' => (int) $row->order_count,
            'total_units_sold' => (int) $row->total_units_sold,
            'total_revenue' => round((float) $row->total_revenue, 2),
        ])->all();
    }

    /**
     * Report 3: Top customers by total spend and order frequency (JOIN + GROUP BY).
     *
     * @return list<array<string, mixed>>
     */
    public function topCustomers(int $limit = 10): array
    {
        $rows = DB::table('user as u')
            ->join('purchase as o', 'o.User_UserID', '=', 'u.UserID')
            ->whereNotIn('o.status', [Purchase::STATUS_CANCELLED, Purchase::STATUS_REFUNDED])
            ->groupBy('u.UserID', 'u.UserFirstName', 'u.UserLastName', 'u.email')
            ->select([
                'u.UserID as user_id',
                'u.UserFirstName as first_name',
                'u.UserLastName as last_name',
                'u.email',
                DB::raw('COUNT(o.PurchaseID) as order_count'),
                DB::raw('SUM(o.PurchaseTotalPrice) as total_spent'),
                DB::raw('ROUND(AVG(o.PurchaseTotalPrice), 2) as avg_order_value'),
                DB::raw('MAX(o.PurchaseDate) as last_order_date'),
            ])
            ->orderByDesc('total_spent')
            ->limit(max(1, min(50, $limit)))
            ->get();

        return $rows->map(static fn (object $row): array => [
            'user_id' => (int) $row->user_id,
            'customer_name' => trim($row->first_name.' '.$row->last_name),
            'email' => $row->email,
            'order_count' => (int) $row->order_count,
            'total_spent' => round((float) $row->total_spent, 2),
            'avg_order_value' => round((float) $row->avg_order_value, 2),
            'last_order_date' => $row->last_order_date,
        ])->all();
    }

    /**
     * Report 4: Discount codes usage and financial impact (JOIN + aggregates + GROUP BY).
     *
     * @return list<array<string, mixed>>
     */
    public function discountUsageSummary(): array
    {
        $rows = DB::table('promocodes as pc')
            ->leftJoin('applied_discounts as ad', 'ad.promocode_id', '=', 'pc.PromoCodeID')
            ->groupBy('pc.PromoCodeID', 'pc.PromoCodeName', 'pc.discount_type', 'pc.discount_value', 'pc.used_count', 'pc.usage_limit')
            ->select([
                'pc.PromoCodeID as promo_code_id',
                'pc.PromoCodeName as code',
                'pc.discount_type',
                'pc.discount_value',
                'pc.used_count',
                'pc.usage_limit',
                DB::raw('COUNT(ad.id) as times_applied'),
                DB::raw('COALESCE(SUM(ad.discount_amount), 0.00) as total_discount_given'),
                DB::raw('COALESCE(MIN(ad.discount_amount), 0.00) as min_discount'),
                DB::raw('COALESCE(MAX(ad.discount_amount), 0.00) as max_discount'),
            ])
            ->orderByDesc('total_discount_given')
            ->orderBy('pc.PromoCodeID')
            ->get();

        return $rows->map(static fn (object $row): array => [
            'promo_code_id' => (int) $row->promo_code_id,
            'code' => $row->code,
            'discount_type' => $row->discount_type,
            'discount_value' => (float) $row->discount_value,
            'used_count' => (int) $row->used_count,
            'usage_limit' => $row->usage_limit !== null ? (int) $row->usage_limit : null,
            'times_applied' => (int) $row->times_applied,
            'total_discount_given' => round((float) $row->total_discount_given, 2),
            'min_discount' => round((float) $row->min_discount, 2),
            'max_discount' => round((float) $row->max_discount, 2),
        ])->all();
    }

    /**
     * Report 5: Cancelled & refunded orders summary grouped by status (JOIN + GROUP BY).
     *
     * @return list<array<string, mixed>>
     */
    public function cancelledAndRefundedSummary(): array
    {
        $rows = DB::table('purchase as o')
            ->leftJoin('order_status_histories as h', function ($join): void {
                $join->on('h.purchase_id', '=', 'o.PurchaseID')
                    ->whereRaw('h.to_status COLLATE utf8mb4_unicode_ci = o.status COLLATE utf8mb4_unicode_ci');
            })
            ->whereIn('o.status', [Purchase::STATUS_CANCELLED, Purchase::STATUS_REFUNDED])
            ->groupBy('o.status')
            ->select([
                'o.status',
                DB::raw('COUNT(DISTINCT o.PurchaseID) as order_count'),
                DB::raw('COALESCE(SUM(o.PurchaseTotalPrice), 0.00) as total_amount'),
                DB::raw('COUNT(h.id) as history_entries'),
            ])
            ->orderBy('o.status')
            ->get();

        return $rows->map(static fn (object $row): array => [
            'status' => $row->status,
            'order_count' => (int) $row->order_count,
            'total_amount' => round((float) $row->total_amount, 2),
            'history_entries' => (int) $row->history_entries,
        ])->all();
    }

    /**
     * Report 6: Overall order value statistics (COUNT, SUM, AVG, MIN, MAX).
     *
     * @return array<string, float|int>
     */
    public function orderValueStatistics(): array
    {
        $row = DB::table('purchase')
            ->whereNotIn('status', [Purchase::STATUS_CANCELLED, Purchase::STATUS_REFUNDED])
            ->selectRaw('COUNT(*) as order_count, COALESCE(SUM(PurchaseTotalPrice), 0.00) as total_revenue, COALESCE(ROUND(AVG(PurchaseTotalPrice), 2), 0.00) as average_order_value, COALESCE(MIN(PurchaseTotalPrice), 0.00) as min_order_value, COALESCE(MAX(PurchaseTotalPrice), 0.00) as max_order_value')
            ->first();

        return [
            'order_count' => (int) ($row->order_count ?? 0),
            'total_revenue' => round((float) ($row->total_revenue ?? 0), 2),
            'average_order_value' => round((float) ($row->average_order_value ?? 0), 2),
            'min_order_value' => round((float) ($row->min_order_value ?? 0), 2),
            'max_order_value' => round((float) ($row->max_order_value ?? 0), 2),
        ];
    }

    /**
     * Report 7: Detailed low-stock and out-of-stock inventory report.
     *
     * @return list<array<string, mixed>>
     */
    public function lowStockProducts(int $threshold = 15): array
    {
        $rows = DB::table('product as p')
            ->leftJoin('product_category as pc', 'pc.Product_ProductID', '=', 'p.ProductID')
            ->leftJoin('category as c', 'c.CategoryID', '=', 'pc.Category_CategoryID')
            ->where('p.is_archived', false)
            ->where('p.stock_qty', '<=', max(0, $threshold))
            ->groupBy('p.ProductID', 'p.ProductName', 'p.stock_qty', 'p.ProductPrice', 'p.currency', 'p.is_active')
            ->select([
                'p.ProductID as product_id',
                'p.ProductName as product_name',
                'p.stock_qty',
                'p.ProductPrice as price',
                'p.currency',
                'p.is_active',
                DB::raw("GROUP_CONCAT(DISTINCT c.CategoryName ORDER BY c.CategoryName SEPARATOR ', ') as categories"),
            ])
            ->orderBy('p.stock_qty')
            ->orderBy('p.ProductName')
            ->get();

        return $rows->map(static fn (object $row): array => [
            'product_id' => (int) $row->product_id,
            'product_name' => $row->product_name,
            'stock_qty' => (int) $row->stock_qty,
            'price' => (float) $row->price,
            'currency' => $row->currency,
            'is_active' => (bool) $row->is_active,
            'categories' => $row->categories,
        ])->all();
    }

    /**
     * Report 8: Detailed order status transition audit log.
     *
     * @return list<array<string, mixed>>
     */
    public function statusAuditLog(int $limit = 50): array
    {
        $rows = DB::table('order_status_histories as h')
            ->join('purchase as o', 'o.PurchaseID', '=', 'h.purchase_id')
            ->leftJoin('user as u', 'u.UserID', '=', 'h.changed_by')
            ->select([
                'h.id as history_id',
                'h.purchase_id as order_id',
                'o.PurchaseDate as order_date',
                'h.from_status',
                'h.to_status',
                'h.stock_effect',
                'h.note',
                'u.email as actor_email',
                'h.created_at',
            ])
            ->orderByDesc('h.id')
            ->limit(max(1, min(100, $limit)))
            ->get();

        return $rows->map(static fn (object $row): array => (array) $row)->all();
    }

    /**
     * Report 9: Detailed orders with customer, line items, and applied discount info.
     *
     * @return list<array<string, mixed>>
     */
    public function detailedOrderLines(int $limit = 50): array
    {
        $rows = DB::table('purchase as o')
            ->join('user as u', 'u.UserID', '=', 'o.User_UserID')
            ->join('product_purchase as pp', 'pp.Purchase_PurchaseID', '=', 'o.PurchaseID')
            ->join('product as p', 'p.ProductID', '=', 'pp.Product_ProductID')
            ->leftJoin('applied_discounts as ad', 'ad.purchase_id', '=', 'o.PurchaseID')
            ->select([
                'o.PurchaseID as order_id',
                'o.PurchaseDate as order_date',
                'o.status',
                'u.email as customer_email',
                'p.ProductName as product_name',
                'pp.quantity',
                'pp.unit_price',
                'pp.line_total',
                'ad.code_snapshot as discount_code',
                'o.PurchaseTotalPrice as order_total',
                'o.currency',
            ])
            ->orderByDesc('o.PurchaseID')
            ->orderBy('p.ProductName')
            ->limit(max(1, min(200, $limit)))
            ->get();

        return $rows->map(static fn (object $row): array => [
            'order_id' => (int) $row->order_id,
            'order_date' => $row->order_date,
            'status' => $row->status,
            'customer_email' => $row->customer_email,
            'product_name' => $row->product_name,
            'quantity' => (int) $row->quantity,
            'unit_price' => (float) $row->unit_price,
            'line_total' => (float) $row->line_total,
            'discount_code' => $row->discount_code,
            'order_total' => (float) $row->order_total,
            'currency' => $row->currency,
        ])->all();
    }

    /**
     * Report 10: Detailed active shopping carts and potential revenue.
     *
     * @return list<array<string, mixed>>
     */
    public function activeCartsSummary(): array
    {
        $rows = DB::table('carts as c')
            ->join('user as u', 'u.UserID', '=', 'c.user_id')
            ->join('cart_items as ci', 'ci.cart_id', '=', 'c.id')
            ->join('product as p', 'p.ProductID', '=', 'ci.product_id')
            ->where('c.status', 'active')
            ->groupBy('c.id', 'u.UserID', 'u.email', 'c.currency', 'c.updated_at')
            ->select([
                'c.id as cart_id',
                'u.UserID as user_id',
                'u.email as customer_email',
                'c.currency',
                DB::raw('COUNT(ci.id) as distinct_items'),
                DB::raw('SUM(ci.quantity) as total_units'),
                DB::raw('SUM(ci.quantity * p.ProductPrice) as potential_revenue'),
                'c.updated_at',
            ])
            ->orderByDesc('potential_revenue')
            ->get();

        return $rows->map(static fn (object $row): array => [
            'cart_id' => (int) $row->cart_id,
            'user_id' => (int) $row->user_id,
            'customer_email' => $row->customer_email,
            'currency' => $row->currency,
            'distinct_items' => (int) $row->distinct_items,
            'total_units' => (int) $row->total_units,
            'potential_revenue' => round((float) $row->potential_revenue, 2),
            'updated_at' => $row->updated_at,
        ])->all();
    }

    /**
     * Build the filtered query for orders CSV export by period, customer, and category.
     */
    public function filteredOrdersForExport(?string $from, ?string $to, ?int $customerId, ?int $categoryId): Builder
    {
        $query = DB::table('purchase as o')
            ->join('user as u', 'u.UserID', '=', 'o.User_UserID')
            ->select([
                'o.PurchaseID as order_id',
                'o.PurchaseDate as order_date',
                'u.UserFirstName as first_name',
                'u.UserLastName as last_name',
                'u.email as customer_email',
                'o.status',
                'o.PurchaseIsDelivery as is_delivery',
                'o.subtotal',
                'o.discount_total',
                'o.PurchaseTotalPrice as total',
                'o.currency',
            ])
            ->orderBy('o.PurchaseDate')
            ->orderBy('o.PurchaseID');

        if ($from !== null) {
            $query->where('o.PurchaseDate', '>=', $from);
        }

        if ($to !== null) {
            $query->where('o.PurchaseDate', '<=', $to);
        }

        if ($customerId !== null) {
            $query->where('o.User_UserID', $customerId);
        }

        if ($categoryId !== null) {
            $query->whereExists(function (Builder $sub) use ($categoryId): void {
                $sub->select(DB::raw(1))
                    ->from('product_purchase as pp')
                    ->join('product_category as pc', 'pc.Product_ProductID', '=', 'pp.Product_ProductID')
                    ->whereColumn('pp.Purchase_PurchaseID', 'o.PurchaseID')
                    ->where('pc.Category_CategoryID', $categoryId);
            });
        }

        return $query;
    }
}
