<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\IndexPaymentRequest;
use App\Http\Requests\Payments\ProcessPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentService;
use App\Support\ApiMessages;
use App\Support\ApiPagination;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
    ) {
    }

    public function index(IndexPaymentRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $perPage = $validated['per_page'] ?? 15;

        $query = Payment::query()
            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('user_id', $user->id))
            ->with('order')
            ->latest();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['payment_method'])) {
            $query->where('payment_method', $validated['payment_method']);
        }

        $payments = $query->paginate($perPage)->withQueryString();

        return ApiResponse::success(
            ApiMessages::PAYMENTS_RETRIEVED,
            ApiPagination::format(
                paginator: $payments,
                resourceClass: PaymentResource::class,
                dataKey: 'payments'
            )
        );
    }

    public function store(ProcessPaymentRequest $request, string $order): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $ownedOrder = $this->findOwnedOrder($user, $order);

        try {
            $payment = $this->paymentService->process($ownedOrder, $request->validated());
        } catch (InvalidArgumentException) {
            return ApiResponse::error(
                ApiMessages::PAYMENT_ORDER_NOT_CONFIRMED,
                new stdClass(),
                Response::HTTP_CONFLICT
            );
        }

        return ApiResponse::success(
            ApiMessages::PAYMENT_PROCESSED,
            ['payment' => new PaymentResource($payment)],
            Response::HTTP_CREATED
        );
    }

    public function show(string $payment): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        return ApiResponse::success(
            ApiMessages::PAYMENT_RETRIEVED,
            ['payment' => new PaymentResource($this->findOwnedPayment($user, $payment))]
        );
    }

    public function orderPayments(IndexPaymentRequest $request, string $order): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();
        $perPage = $validated['per_page'] ?? 15;
        $ownedOrder = $this->findOwnedOrder($user, $order);

        $payments = $ownedOrder->payments()
            ->with('order')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::success(
            ApiMessages::PAYMENT_ORDER_RETRIEVED,
            ApiPagination::format(
                paginator: $payments,
                resourceClass: PaymentResource::class,
                dataKey: 'payments'
            )
        );
    }

    private function findOwnedOrder(User $user, string $orderId): Order
    {
        return $user->orders()->findOrFail($orderId);
    }

    private function findOwnedPayment(User $user, string $paymentId): Payment
    {
        return Payment::query()
            ->whereHas('order', fn ($orderQuery) => $orderQuery->where('user_id', $user->id))
            ->with('order')
            ->findOrFail($paymentId);
    }
}
