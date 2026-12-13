<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

class StoredProcedureService
{
    /**
     * Insert or update a product via sp_upsert_product.
     *
     * @param  array{
     *     product_id?: int|null,
     *     category_id: int,
     *     name: string,
     *     description?: string|null,
     *     price: float|int|string,
     *     weight?: int|null,
     *     rating?: int|null,
     *     stock_qty: int,
     *     currency?: string,
     *     is_active?: bool,
     *     promo_code_id?: int|null
     * }  $data
     */
    public function upsertProduct(array $data): int
    {
        return $this->callWithErrorHandling(function () use ($data): int {
            DB::statement(
                'CALL sp_upsert_product(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @out_product_id)',
                [
                    $data['product_id'] ?? null,
                    $data['category_id'],
                    $data['name'],
                    $data['description'] ?? '',
                    $data['price'],
                    $data['weight'] ?? 0,
                    $data['rating'] ?? 5,
                    $data['stock_qty'],
                    $data['currency'] ?? 'BGN',
                    isset($data['is_active']) ? (int) $data['is_active'] : 1,
                    $data['promo_code_id'] ?? null,
                ]
            );

            $result = DB::selectOne('SELECT @out_product_id AS product_id');

            return (int) ($result->product_id ?? 0);
        });
    }

    /**
     * Create an order transactionally from an active cart via sp_checkout_create_order.
     *
     * @param  array{
     *     user_id: int,
     *     cart_id: int,
     *     discount_code?: string|null,
     *     is_delivery?: bool,
     *     delivery_address_id?: int|null,
     *     contact_email: string,
     *     contact_phone: string,
     *     shipping_address?: string|null,
     *     currency?: string,
     *     notes?: string|null
     * }  $data
     */
    public function checkoutCreateOrder(array $data): int
    {
        return $this->callWithErrorHandling(function () use ($data): int {
            DB::statement(
                'CALL sp_checkout_create_order(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @out_purchase_id)',
                [
                    $data['user_id'],
                    $data['cart_id'],
                    $data['discount_code'] ?? null,
                    isset($data['is_delivery']) ? (int) $data['is_delivery'] : 0,
                    $data['delivery_address_id'] ?? null,
                    $data['contact_email'],
                    $data['contact_phone'],
                    $data['shipping_address'] ?? null,
                    $data['currency'] ?? 'BGN',
                    $data['notes'] ?? null,
                ]
            );

            $result = DB::selectOne('SELECT @out_purchase_id AS purchase_id');

            return (int) ($result->purchase_id ?? 0);
        });
    }

    /**
     * Transition an order status via sp_transition_order_status.
     */
    public function transitionOrderStatus(int $purchaseId, string $newStatus, int $changedBy, ?string $note = null): void
    {
        $this->callWithErrorHandling(function () use ($purchaseId, $newStatus, $changedBy, $note): void {
            DB::statement(
                'CALL sp_transition_order_status(?, ?, ?, ?)',
                [$purchaseId, $newStatus, $changedBy, $note]
            );
        });
    }

    /**
     * Cancel and archive an order while preserving history via sp_cancel_and_archive_order.
     */
    public function cancelAndArchiveOrder(int $purchaseId, int $changedBy, ?string $reason = null): void
    {
        $this->callWithErrorHandling(function () use ($purchaseId, $changedBy, $reason): void {
            DB::statement(
                'CALL sp_cancel_and_archive_order(?, ?, ?)',
                [$purchaseId, $changedBy, $reason]
            );
        });
    }

    /**
     * Run parameterized sales report by category and period via sp_report_sales_by_category_period.
     *
     * @return list<array<string, mixed>>
     */
    public function reportSalesByCategoryPeriod(
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $categoryId = null,
        ?string $status = null,
    ): array {
        return $this->callWithErrorHandling(function () use ($dateFrom, $dateTo, $categoryId, $status): array {
            $rows = DB::select(
                'CALL sp_report_sales_by_category_period(?, ?, ?, ?)',
                [$dateFrom, $dateTo, $categoryId, $status]
            );

            return array_map(static fn (object $row): array => (array) $row, $rows);
        });
    }

    /**
     * Execute a stored-procedure callback and map SQLSTATE 45000 / constraint errors cleanly.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    private function callWithErrorHandling(callable $callback): mixed
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            if ($e->getCode() === '45000') {
                $message = $e->errorInfo[2] ?? 'Business rule validation failed.';
                throw new BusinessRuleException((string) $message, 422);
            }

            throw $e;
        } catch (Throwable $e) {
            throw $e;
        }
    }
}
