<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\IndexOrderRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Orders\OrderService;
use App\Support\ApiMessages;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {
    }

    public function index(IndexOrderRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $perPage = $validated['per_page'] ?? 15;

        $query = $user->orders()
            ->with(['orderItems'])
            ->withCount('payments')
            ->latest();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $orders = $query->paginate($perPage)->withQueryString();

        return ApiResponse::success(
            ApiMessages::ORDERS_RETRIEVED,
            ApiPagination::format(
                paginator: $orders,
                resourceClass: OrderResource::class,
                dataKey: 'orders'
            )
        );
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        $order = $this->orderService->create($user, $request->validated());

        return ApiResponse::success(
            ApiMessages::ORDER_CREATED,
            ['order' => new OrderResource($order)],
            Response::HTTP_CREATED
        );
    }

    public function show(string $order): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        return ApiResponse::success(
            ApiMessages::ORDER_RETRIEVED,
            ['order' => new OrderResource($this->findOwnedOrder($user, $order))]
        );
    }

    public function update(UpdateOrderRequest $request, string $order): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $ownedOrder = $this->findOwnedOrder($user, $order);

        $updatedOrder = $this->orderService->update($ownedOrder, $request->validated());

        return ApiResponse::success(
            ApiMessages::ORDER_UPDATED,
            ['order' => new OrderResource($updatedOrder)]
        );
    }

    public function destroy(string $order): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $ownedOrder = $this->findOwnedOrder($user, $order);

        if (! $this->orderService->delete($ownedOrder)) {
            return ApiResponse::error(
                ApiMessages::ORDER_CANNOT_BE_DELETED,
                new stdClass(),
                Response::HTTP_CONFLICT
            );
        }

        return ApiResponse::success(ApiMessages::ORDER_DELETED, new stdClass());
    }

    private function findOwnedOrder(User $user, string $orderId): Order
    {
        return $user->orders()
            ->with(['orderItems'])
            ->withCount('payments')
            ->findOrFail($orderId);
    }
}
