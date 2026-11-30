<?php

namespace Tests\Feature;

use App\Models\Feedback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_feedback_waits_for_moderation_even_if_client_requests_publication(): void
    {
        $this->postJson('/feedback', [
            'customer_name' => 'Dilnoza',
            'phone' => '901234567',
            'city' => 'Toshkent',
            'category' => 'sumkalar',
            'content' => 'Kashtali sumka naqshlari juda chiroyli.',
            'rating' => 4,
            'is_approved' => true,
            'is_featured' => true,
            'published_at' => '2026-01-01',
        ])->assertCreated()->assertJsonPath('status', 'pending');

        $feedback = Feedback::firstOrFail();
        $this->assertSame('sumkalar', $feedback->category_slug);
        $this->assertSame('+998 90 123 45 67', $feedback->phone);
        $this->assertFalse($feedback->is_approved);
        $this->assertFalse($feedback->is_featured);
        $this->assertNull($feedback->published_at);
    }

    public function test_feedback_does_not_require_a_public_phone_number(): void
    {
        $this->postJson('/feedback', ['customer_name' => 'Dilnoza', 'content' => 'Mahsulot menga juda yoqdi.', 'rating' => 5])->assertCreated();

        $this->assertDatabaseHas('feedback', ['customer_name' => 'Dilnoza', 'phone' => null, 'is_approved' => false]);
    }

    public function test_invalid_rating_category_and_short_content_are_rejected(): void
    {
        $this->postJson('/feedback', ['customer_name' => 'Dilnoza', 'content' => 'Ok', 'rating' => 6, 'category' => 'unknown'])
            ->assertUnprocessable()->assertJsonValidationErrors(['content', 'rating', 'category']);

        $this->assertDatabaseCount('feedback', 0);
    }

    public function test_public_forms_have_separate_rate_limits(): void
    {
        $payload = ['customer_name' => 'Dilnoza', 'content' => 'Mahsulot menga juda yoqdi.', 'rating' => 5];

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->postJson('/feedback', $payload)->assertCreated();
        }

        $this->postJson('/feedback', $payload)->assertTooManyRequests();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/orders', [])->assertUnprocessable();
        }

        $this->postJson('/orders', [])->assertTooManyRequests();
        $this->assertDatabaseCount('feedback', 3);
        $this->assertDatabaseCount('orders', 0);
    }
}
