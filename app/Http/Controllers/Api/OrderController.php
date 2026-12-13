<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\TransitionOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Purchase;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(public OrderService $orderService) {}

    /**
     * List orders (all orders for admin/manager, own orders for customer).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Purchase::class);

        /** @var User $user */
        $user = $request->user();
        $perPage = min(50, max(1, (int) $request->integer('per_page', 15)));

        $query = Purchase::query()
            ->with(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan'])
            ->orderByDesc('PurchaseID');

        if (! $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER)) {
            $query->where('User_UserID', $user->UserID);
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->string('status'));
        }

        return OrderResource::collection($query->paginate($perPage));
    }

    /**
     * Show a single order with items, applied discounts, and status history.
     */
    public function show(Purchase $purchase): OrderResource
    {
        Gate::authorize('view', $purchase);

        return new OrderResource(
            $purchase->load(['products', 'appliedDiscounts', 'statusHistories', 'deliveryMan'])
        );
    }

    /**
     * Place an order from the authenticated user's active cart.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        Gate::authorize('create', Purchase::class);

        $purchase = $this->orderService->placeOrderFromCart(
            $request->user(),
            $request->validated()
        );

        return (new OrderResource($purchase))->response()->setStatusCode(201);
    }

    /**
     * Transition an order through valid lifecycle states.
     */
    public function transitionStatus(TransitionOrderStatusRequest $request, Purchase $purchase): OrderResource
    {
        Gate::authorize('updateStatus', $purchase);

        $updated = $this->orderService->transitionStatus(
            $purchase,
            (string) $request->validated('status'),
            $request->user(),
            $request->validated('note')
        );

        return new OrderResource($updated);
    }

    /**
     * Cancel and archive an order while preserving history.
     */
    public function archive(CancelOrderRequest $request, Purchase $purchase): OrderResource
    {
        Gate::authorize('cancel', $purchase);

        $archived = $this->orderService->cancelAndArchive(
            $purchase,
            $request->user(),
            $request->validated('reason')
        );

        return new OrderResource($archived);
    }
}
