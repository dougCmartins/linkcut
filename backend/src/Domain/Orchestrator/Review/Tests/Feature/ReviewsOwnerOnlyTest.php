<?php

declare(strict_types=1);

namespace Domain\Orchestrator\Review\Tests\Feature;

use Domain\Client\Models\Client;
use Domain\Identity\Models\User;
use Domain\Review\Models\Review;
use Domain\Schedule\Enums\BookingStatus;
use Domain\Schedule\Tests\Concerns\ScheduleFixtures;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Hiding and featuring reviews belongs to the owner; the team only reads them. */
final class ReviewsOwnerOnlyTest extends TestCase
{
    use RefreshDatabase;
    use ScheduleFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeMondayMorning();
    }

    /** @return array<string, array{0: string}> */
    public static function writeRoutes(): array
    {
        return ['hide' => ['hide'], 'featured' => ['featured']];
    }

    private function send(string $route, Review $review): TestResponse
    {
        return $route === 'hide'
            ? $this->postJson("/api/reviews/{$review->id}/hide")
            : $this->putJson('/api/reviews/featured', ['review_ids' => [$review->id]]);
    }

    private function review(User $owner): Review
    {
        $client = Client::factory()->registered()->create();
        $booking = $this->bookingRequest($owner, '2026-10-12', '10:00', BookingStatus::Completed, attributes: ['client_id' => $client->id]);
        Passport::actingAs($client, [], 'client');
        $this->postJson("/api/client/appointments/{$booking->id}/review", ['rating' => 5, 'comment' => 'Ótimo'])->assertCreated();
        $this->app['auth']->forgetGuards();

        return Review::withoutTenantScope()->where('booking_request_id', $booking->id)->firstOrFail();
    }

    /** @return array<int, array<string, mixed>> */
    private function snapshot(): array
    {
        return Review::withoutTenantScope()->orderBy('id')->get()->toArray();
    }

    #[DataProvider('writeRoutes')]
    public function test_barber_cannot_hide_or_feature_reviews(string $route): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $review = $this->review($owner);
        $before = $this->snapshot();
        $this->actingAsOwner($barber);

        // Act
        $response = $this->send($route, $review);

        // Assert
        $response->assertForbidden()->assertJsonPath('code', 'OWNER_REQUIRED');
        $this->assertSame($before, $this->snapshot());
        $fresh = $review->fresh();
        $this->assertNull($fresh->hidden_at);
        $this->assertNull($fresh->featured_position);
    }

    #[DataProvider('writeRoutes')]
    public function test_write_routes_require_a_session(string $route): void
    {
        // Arrange
        $owner = $this->barbershop();
        $review = $this->review($owner);

        // Act
        $response = $this->send($route, $review);

        // Assert
        $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    #[DataProvider('writeRoutes')]
    public function test_owner_hides_and_features_and_barber_still_lists(string $route): void
    {
        // Arrange
        $owner = $this->barbershop();
        [$barber] = $this->barberStaff($owner);
        $review = $this->review($owner);
        $before = $this->snapshot();
        $this->actingAsOwner($owner);

        // Act
        $response = $this->send($route, $review);
        $this->app['auth']->forgetGuards();
        $this->actingAsOwner($barber);
        $listed = $this->getJson('/api/reviews');

        // Assert
        $response->assertOk();
        $this->assertNotSame($before, $this->snapshot());
        $listed->assertOk();
    }
}
