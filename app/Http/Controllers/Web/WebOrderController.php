<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Extension\AssignCourierRequest;
use App\Http\Requests\Order\CancelOrderRequest;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\TransitionOrderStatusRequest;
use App\Models\DeliveryMan;
use App\Models\Purchase;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WebOrderController extends Controller
{
    public function __construct(public OrderService $orderService) {}

    /**
     * Display the user's orders (or all orders for admin/manager).
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Purchase::class);

        /** @var User $user */
        $user = $request->user();
        $isStaff = $user->hasRole(User::ROLE_ADMIN, User::ROLE_MANAGER);

        $query = Purchase::query()
            ->with(['user', 'products', 'appliedDiscounts', 'statusHistories', 'deliveryMan', 'deliveryAddress.city'])
            ->orderByDesc('PurchaseID');

        if (! $isStaff) {
            $query->where('User_UserID', $user->UserID);
        }

        return view('pages.orders.index', [
            'orders' => $query->paginate(10),
            'isStaff' => $isStaff,
            'couriers' => $isStaff ? DeliveryMan::where('is_active', true)->orderBy('DeliveryMenFirstName')->get() : collect(),
        ]);
    }

    /**
     * Create an order from the authenticated user's active cart.
     */
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        Gate::authorize('create', Purchase::class);

        try {
            $purchase = $this->orderService->placeOrderFromCart($request->user(), $request->validated());
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('orders.index')
            ->with('success', "Order #{$purchase->PurchaseID} placed successfully!");
    }

    /**
     * Transition an order status from the web UI (admin/manager).
     */
    public function transitionStatus(TransitionOrderStatusRequest $request, Purchase $purchase): RedirectResponse
    {
        Gate::authorize('updateStatus', $purchase);

        try {
            $this->orderService->transitionStatus(
                $purchase,
                (string) $request->validated('status'),
                $request->user(),
                $request->validated('note')
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order #{$purchase->PurchaseID} status updated.");
    }

    /**
     * Assign a courier to a delivery order (admin/manager).
     */
    public function assignCourier(AssignCourierRequest $request, Purchase $purchase): RedirectResponse
    {
        Gate::authorize('assignCourier', $purchase);

        $validated = $request->validated();

        try {
            $this->orderService->assignCourier(
                $purchase,
                (int) $validated['courier_id'],
                $request->user(),
                $validated['note'] ?? null
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Courier assigned to order #{$purchase->PurchaseID}.");
    }

    /**
     * Cancel and archive an eligible order.
     */
    public function cancel(CancelOrderRequest $request, Purchase $purchase): RedirectResponse
    {
        Gate::authorize('cancel', $purchase);

        try {
            $this->orderService->cancelAndArchive(
                $purchase,
                $request->user(),
                $request->validated('reason')
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order #{$purchase->PurchaseID} cancelled and archived.");
    }
}
