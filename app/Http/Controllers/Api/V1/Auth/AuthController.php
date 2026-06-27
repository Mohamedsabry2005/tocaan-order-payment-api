<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ApiMessages;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());
        $token = auth('api')->login($user);

        return ApiResponse::success(
            ApiMessages::AUTH_REGISTERED,
            $this->authPayload($token, $user),
            Response::HTTP_CREATED
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! $token = auth('api')->attempt($credentials)) {
            return ApiResponse::error(
                ApiMessages::AUTH_INVALID_CREDENTIALS,
                [],
                Response::HTTP_UNAUTHORIZED
            );
        }

        /** @var User $user */
        $user = auth('api')->user();

        return ApiResponse::success(
            ApiMessages::AUTH_LOGGED_IN,
            $this->authPayload($token, $user)
        );
    }

    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();

        return ApiResponse::success(
            ApiMessages::AUTH_USER_PROFILE,
            ['user' => new UserResource($user)]
        );
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return ApiResponse::success(ApiMessages::AUTH_LOGGED_OUT);
    }

    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        /** @var User $user */
        $user = auth('api')->setToken($token)->user();

        return ApiResponse::success(
            ApiMessages::AUTH_TOKEN_REFRESHED,
            $this->authPayload($token, $user)
        );
    }

    private function authPayload(string $token, User $user): array
    {
        return [
            'user' => new UserResource($user),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ];
    }
}
