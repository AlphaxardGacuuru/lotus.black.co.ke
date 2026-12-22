<?php

namespace Tests\Feature\Businesses;

use App\Ai\Agents\TreatmentPhotoQueryAgent;
use App\Models\Treatment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The AI turns a service into Unsplash searches, and a picked photo is kept
 * as an Unsplash link with its photographer's credit (Unsplash's terms).
 */
class TreatmentPhotoTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.treatment_photos.unsplash_key' => 'unsplash-key']);
    }

    private function fakeUnsplash(): void
    {
        Http::fake([
            'api.unsplash.com/search/photos*' => Http::response(['results' => [
                ['id' => 'abc-1', 'urls' => ['small' => 'https://images.unsplash.com/abc-1-small'], 'user' => ['name' => 'Wanjiku']],
                ['id' => 'def_2', 'urls' => ['small' => 'https://images.unsplash.com/def-2-small'], 'user' => ['name' => 'Otieno']],
            ]]),
            'api.unsplash.com/photos/abc-1/download*' => Http::response(['url' => 'https://images.unsplash.com/abc-1-full']),
            'api.unsplash.com/photos/abc-1' => Http::response([
                'id' => 'abc-1',
                'urls' => ['regular' => 'https://images.unsplash.com/abc-1-regular'],
                'user' => ['name' => 'Wanjiku', 'links' => ['html' => 'https://unsplash.com/@wanjiku']],
                'links' => ['download_location' => 'https://api.unsplash.com/photos/abc-1/download?ixid=1'],
            ]),
        ]);
    }

    public function test_the_ai_turns_the_service_into_unsplash_searches(): void
    {
        TreatmentPhotoQueryAgent::fake([['queries' => ['hot stone massage']]]);
        $this->fakeUnsplash();
        $owner = $this->owner();
        $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments/photos/suggest', [
                'name' => 'Hot stone',
                'category' => 'Body',
                'subcategory' => 'Massage',
            ])
            ->assertOk()
            ->assertJsonPath('data.queries', ['hot stone massage'])
            ->assertJsonCount(2, 'data.photos')
            ->assertJsonPath('data.photos.0.id', 'unsplash:abc-1')
            ->assertJsonPath('data.photos.0.thumbnail', 'https://images.unsplash.com/abc-1-small')
            ->assertJsonPath('data.photos.1.photographer', 'Otieno');

        TreatmentPhotoQueryAgent::assertPrompted(fn ($prompt) => $prompt->contains('Massage'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'search/photos')
            && $request['query'] === 'hot stone massage'
            && $request->hasHeader('Authorization', 'Client-ID unsplash-key'));
    }

    public function test_without_the_ai_the_service_name_is_searched(): void
    {
        TreatmentPhotoQueryAgent::fake(fn () => throw new \RuntimeException('Gemini is down'));
        $this->fakeUnsplash();
        $owner = $this->owner();
        $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments/photos/suggest', ['name' => 'Hot stone', 'subcategory' => 'Massage'])
            ->assertOk()
            ->assertJsonPath('data.queries', ['Hot stone Massage']);
    }

    public function test_a_picked_photo_is_kept_as_a_credited_unsplash_link(): void
    {
        $this->fakeUnsplash();
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Hot stone',
                'price' => 400,
                'durationMinutes' => 60,
                'suggestedPhotoId' => 'unsplash:abc-1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.image', 'https://images.unsplash.com/abc-1-regular')
            ->assertJsonPath('data.imageCredit.name', 'Wanjiku');

        // Unsplash is told the photo was used.
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'photos/abc-1/download'));

        $this
            ->getJson("/api/public/businesses/{$business->id}")
            ->assertJsonPath('data.treatments.0.image', 'https://images.unsplash.com/abc-1-regular')
            ->assertJsonPath('data.treatments.0.imageCredit.url', 'https://unsplash.com/@wanjiku?utm_source=black_lotus&utm_medium=referral');
    }

    public function test_only_unsplash_photo_ids_are_accepted(): void
    {
        Http::fake();
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Hot stone',
                'price' => 400,
                'durationMinutes' => 60,
                'suggestedPhotoId' => 'https://evil.example/x.jpg',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['suggestedPhotoId']);

        Http::assertNothingSent();
        $this->assertDatabaseCount(Treatment::class, 0);
    }

    public function test_people_without_a_business_cannot_search(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/treatments/photos/suggest', ['name' => 'Hot stone'])
            ->assertForbidden();
    }
}
