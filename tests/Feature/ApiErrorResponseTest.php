<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ApiErrorResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_api_route_returns_clean_404_json_without_exception_trace(): void
    {
        $response = $this->getJson('/api/v1/not-existing-route');

        $response
            ->assertStatus(Response::HTTP_NOT_FOUND)
            ->assertJson([
                'message' => 'Resource not found.',
                'errors' => [],
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line');
    }

    public function test_missing_order_returns_clean_404_json_without_exception_trace(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/orders/999999');

        $response
            ->assertStatus(Response::HTTP_NOT_FOUND)
            ->assertJson([
                'message' => 'Resource not found.',
                'errors' => [],
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line');
    }

    public function test_missing_payment_returns_clean_404_json_without_exception_trace(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $response = $this->actingAsApiUser($user)->getJson('/api/v1/payments/999999');

        $response
            ->assertStatus(Response::HTTP_NOT_FOUND)
            ->assertJson([
                'message' => 'Resource not found.',
                'errors' => [],
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line');
    }

    public function test_unauthenticated_protected_route_returns_401_json(): void
    {
        $response = $this->getJson('/api/v1/orders');

        $response
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertJson([
                'message' => 'Unauthenticated.',
                'errors' => [],
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line');
    }

    public function test_validation_error_returns_422_json_with_errors_object(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJson([
                'message' => 'The given data was invalid.',
            ])
            ->assertJsonStructure([
                'message',
                'errors' => [
                    'email',
                    'password',
                ],
            ])
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file')
            ->assertJsonMissingPath('line');
    }

    private function actingAsApiUser(User $user): self
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        return $this->withHeader('Authorization', 'Bearer '.$response->json('data.access_token'));
    }
}
