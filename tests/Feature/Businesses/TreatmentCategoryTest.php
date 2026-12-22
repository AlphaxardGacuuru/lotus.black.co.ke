<?php

namespace Tests\Feature\Businesses;

use App\Models\TemporaryUpload;
use App\Models\Treatment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Categories the owner names once, bookings and switches off, items they
 * drag into place, and photos on the dishes.
 */
class TreatmentCategoryTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_items_share_one_category_whatever_its_spelling(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        collect(['Drinks', ' drinks  ', 'DRINKS'])
            ->each(fn (string $category, int $index) => $this->actingAs($owner, 'sanctum')
                ->postJson('/api/treatments', [
                    'businessId' => $business->id,
                    'name' => "Soda {$index}",
                    'category' => $category,
                    'price' => 80,
                    'durationMinutes' => 60,
                ])
                ->assertCreated()
                ->assertJsonPath('data.category', 'Drinks')
                ->assertJsonPath('data.position', $index + 1));

        $this->assertSame(1, $business
            ->treatmentCategories()
            ->count());
    }

    public function test_the_menu_comes_back_in_the_owners_booking(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $drinks = $this->treatmentCategoryFor($business, ['name' => 'Drinks', 'position' => 1]);
        $meals = $this->treatmentCategoryFor($business, ['name' => 'Meals', 'position' => 0]);
        $this->treatmentFor($business, ['treatment_category_id' => $meals->id, 'name' => 'Pilau', 'position' => 1]);
        $this->treatmentFor($business, ['treatment_category_id' => $meals->id, 'name' => 'Githeri', 'position' => 0]);
        $this->treatmentFor($business, ['treatment_category_id' => $drinks->id, 'name' => 'Tea']);
        $this->treatmentFor($business, ['name' => 'Toothpick']);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/treatment-categories?businessId={$business->id}")
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Meals')
            ->assertJsonPath('data.0.treatments.0.name', 'Githeri')
            ->assertJsonPath('data.0.treatments.1.name', 'Pilau')
            ->assertJsonPath('data.1.name', 'Drinks')
            ->assertJsonPath('uncategorised.0.name', 'Toothpick');
    }

    public function test_nobody_reads_another_owners_menu(): void
    {
        $business = $this->businessFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/treatment-categories?businessId={$business->id}")
            ->assertForbidden();
    }

    public function test_an_owner_reorders_categories(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $meals = $this->treatmentCategoryFor($business, ['name' => 'Meals', 'position' => 0]);
        $drinks = $this->treatmentCategoryFor($business, ['name' => 'Drinks', 'position' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/treatment-categories/reorder', [
                'businessId' => $business->id,
                'ids' => [$drinks->id, $meals->id],
            ])
            ->assertOk();

        $this->assertSame(0, $drinks
            ->refresh()
            ->position);
        $this->assertSame(1, $meals
            ->refresh()
            ->position);
    }

    public function test_dragging_an_item_into_another_category_moves_it(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $meals = $this->treatmentCategoryFor($business, ['name' => 'Meals']);
        $snacks = $this->treatmentCategoryFor($business, ['name' => 'Snacks']);
        $samosa = $this->treatmentFor($business, ['treatment_category_id' => $meals->id, 'name' => 'Samosa']);
        $mandazi = $this->treatmentFor($business, ['treatment_category_id' => $snacks->id, 'name' => 'Mandazi']);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/treatments/reorder', [
                'businessId' => $business->id,
                'treatmentCategoryId' => $snacks->id,
                'ids' => [$samosa->id, $mandazi->id],
            ])
            ->assertOk();

        $this->assertSame($snacks->id, $samosa
            ->refresh()
            ->treatment_category_id);
        $this->assertSame(0, $samosa->position);
        $this->assertSame(1, $mandazi
            ->refresh()
            ->position);
    }

    public function test_reordering_leaves_other_businesses_items_alone(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $foreign = $this->treatmentFor($this->businessFor($this->owner()), ['position' => 7]);

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/treatments/reorder', [
                'businessId' => $business->id,
                'treatmentCategoryId' => null,
                'ids' => [$foreign->id],
            ])
            ->assertOk();

        $this->assertSame(7, $foreign
            ->refresh()
            ->position);
    }

    public function test_nobody_reorders_another_owners_menu(): void
    {
        $business = $this->businessFor($this->owner());
        $category = $this->treatmentCategoryFor($business);

        $this->actingAs($this->owner(), 'sanctum')
            ->putJson('/api/treatment-categories/reorder', [
                'businessId' => $business->id,
                'ids' => [$category->id],
            ])
            ->assertForbidden();
    }

    public function test_a_category_switched_off_hides_its_items_from_customers(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner, ['is_open' => true]);
        $breakfast = $this->treatmentCategoryFor($business, ['name' => 'Breakfast']);
        $chai = $this->treatmentFor($business, ['treatment_category_id' => $breakfast->id, 'name' => 'Chai']);
        $this->treatmentFor($business, ['name' => 'Soda']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/treatment-categories/{$breakfast->id}", ['isAvailable' => false])
            ->assertOk()
            ->assertJsonPath('data.isAvailable', false);

        $this
            ->getJson("/api/public/businesses/{$business->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.treatments')
            ->assertJsonPath('data.treatments.0.name', 'Soda');

        $this
            ->postJson("/api/public/businesses/{$business->id}/bookings", [
                'customerPhone' => '0712345678',
                'paymentMethod' => 'cash',
                'startsAt' => now()->addDay()->setTime(10, 0)->toIso8601String(),
                'treatmentIds' => [$chai->id],
                'terms' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['treatmentIds.0']);
    }

    public function test_a_category_cannot_be_renamed_to_one_the_business_has(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $this->treatmentCategoryFor($business, ['name' => 'Drinks']);
        $meals = $this->treatmentCategoryFor($business, ['name' => 'Meals']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/treatment-categories/{$meals->id}", ['name' => 'drinks'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/treatment-categories/{$meals->id}", ['name' => ' main meals'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Main meals');
    }

    public function test_removing_a_category_keeps_its_items(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $meals = $this->treatmentCategoryFor($business);
        $pilau = $this->treatmentFor($business, ['treatment_category_id' => $meals->id]);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/treatment-categories/{$meals->id}")
            ->assertOk();

        $this->assertModelMissing($meals);
        $this->assertNull($pilau
            ->refresh()
            ->treatment_category_id);
    }

    public function test_an_item_gets_the_photo_its_owner_uploaded(): void
    {
        Storage::fake('public');
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $uploadId = $this->actingAs($owner, 'sanctum')
            ->post('/api/filepond/uploads', [
                'filepond-uploads' => UploadedFile::fake()->image('pilau.jpg'),
            ])
            ->assertOk()
            ->getContent();

        $image = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Pilau',
                'price' => 250,
                'durationMinutes' => 60,
                'imageUploadId' => (int) $uploadId,
            ])
            ->assertCreated()
            ->json('data.image');

        $item = Treatment::query()
            ->firstOrFail();

        $this->assertSame("/storage/{$item->image}", $image);
        Storage::disk('public')->assertExists($item->image);
        $this->assertDatabaseCount(TemporaryUpload::class, 0);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/treatments/{$item->id}", ['removeImage' => true])
            ->assertOk()
            ->assertJsonPath('data.image', null);

        Storage::disk('public')->assertMissing($item->image);
    }

    public function test_a_duplicate_lands_after_the_original_switched_off(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $meals = $this->treatmentCategoryFor($business);
        $pilau = $this->treatmentFor($business, ['treatment_category_id' => $meals->id, 'name' => 'Pilau', 'position' => 0]);
        $stew = $this->treatmentFor($business, ['treatment_category_id' => $meals->id, 'name' => 'Stew', 'position' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/treatments/{$pilau->id}/duplicate")
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pilau (copy)')
            ->assertJsonPath('data.category', $meals->name)
            ->assertJsonPath('data.position', 1)
            ->assertJsonPath('data.isAvailable', false);

        $this->assertSame(2, $stew
            ->refresh()
            ->position);
    }

    public function test_customers_see_the_menu_in_the_owners_booking(): void
    {
        $business = $this->businessFor($this->owner());
        $drinks = $this->treatmentCategoryFor($business, ['name' => 'Drinks', 'position' => 0]);
        $meals = $this->treatmentCategoryFor($business, ['name' => 'Meals', 'position' => 1]);
        $this->treatmentFor($business, ['treatment_category_id' => $meals->id, 'name' => 'Pilau']);
        $this->treatmentFor($business, ['treatment_category_id' => $drinks->id, 'name' => 'Tea', 'position' => 1]);
        $this->treatmentFor($business, ['treatment_category_id' => $drinks->id, 'name' => 'Soda', 'position' => 0]);

        $this
            ->getJson("/api/public/businesses/{$business->id}")
            ->assertOk()
            ->assertJsonPath('data.treatments.0.name', 'Soda')
            ->assertJsonPath('data.treatments.1.name', 'Tea')
            ->assertJsonPath('data.treatments.2.name', 'Pilau')
            ->assertJsonPath('data.treatments.2.category', 'Meals');
    }

    public function test_an_owner_adds_a_subcategory_under_a_main_category(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course']);
        $breakfast = $this->treatmentCategoryFor($business, ['name' => 'Breakfast']);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatment-categories', ['businessId' => $business->id, 'parentId' => $mains->id, 'name' => 'rice'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Rice')
            ->assertJsonPath('data.parentId', $mains->id);

        // The same name is fine under another category.
        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatment-categories', ['businessId' => $business->id, 'parentId' => $breakfast->id, 'name' => 'Rice'])
            ->assertCreated();

        $this->assertSame(2, $business
            ->treatmentCategories()
            ->where('name', 'Rice')
            ->count());
    }

    public function test_subcategories_go_only_one_level_deep(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course']);
        $rice = $this->treatmentCategoryFor($business, ['name' => 'Rice', 'parent_id' => $mains->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatment-categories', ['businessId' => $business->id, 'parentId' => $rice->id, 'name' => 'Pilau'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parentId']);

        $foreign = $this->treatmentCategoryFor($this->businessFor($this->owner()));

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatment-categories', ['businessId' => $business->id, 'parentId' => $foreign->id, 'name' => 'Rice'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['parentId']);
    }

    public function test_the_menu_nests_subcategories_under_their_category(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course']);
        $rice = $this->treatmentCategoryFor($business, ['name' => 'Rice', 'parent_id' => $mains->id]);
        $this->treatmentFor($business, ['treatment_category_id' => $rice->id, 'name' => 'Beef']);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/treatment-categories?businessId={$business->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subcategories.0.name', 'Rice')
            ->assertJsonPath('data.0.subcategories.0.treatments.0.name', 'Beef');
    }

    public function test_an_item_goes_in_a_subcategory_by_its_id(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course']);
        $rice = $this->treatmentCategoryFor($business, ['name' => 'Rice', 'parent_id' => $mains->id]);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'treatmentCategoryId' => $rice->id,
                'name' => 'Beef',
                'price' => 400,
                'durationMinutes' => 60,
            ])
            ->assertCreated()
            ->assertJsonPath('data.treatmentCategoryId', $rice->id)
            ->assertJsonPath('data.category', 'Rice');

        $foreign = $this->treatmentCategoryFor($this->businessFor($this->owner()));

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'treatmentCategoryId' => $foreign->id,
                'name' => 'Chicken',
                'price' => 450,
                'durationMinutes' => 60,
            ])
            ->assertNotFound();
    }

    public function test_customers_see_subcategories_and_the_booking_says_what_it_comes_with(): void
    {
        $business = $this->businessFor($this->owner(), ['is_open' => true]);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course']);
        $rice = $this->treatmentCategoryFor($business, ['name' => 'Rice', 'parent_id' => $mains->id, 'position' => 0]);
        $spaghetti = $this->treatmentCategoryFor($business, ['name' => 'Spaghetti', 'parent_id' => $mains->id, 'position' => 1]);
        $this->treatmentFor($business, ['treatment_category_id' => $spaghetti->id, 'name' => 'Bolognese']);
        $beef = $this->treatmentFor($business, ['treatment_category_id' => $rice->id, 'name' => 'Beef', 'price' => 400]);
        $this->treatmentFor($business, ['treatment_category_id' => $mains->id, 'name' => 'Chef special']);

        $this
            ->getJson("/api/public/businesses/{$business->id}")
            ->assertOk()
            ->assertJsonPath('data.treatments.0.name', 'Chef special')
            ->assertJsonPath('data.treatments.0.subcategory', null)
            ->assertJsonPath('data.treatments.1.name', 'Beef')
            ->assertJsonPath('data.treatments.1.category', 'Main course')
            ->assertJsonPath('data.treatments.1.subcategory', 'Rice')
            ->assertJsonPath('data.treatments.2.subcategory', 'Spaghetti');

        $this->specialistOn($business);

        $this
            ->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/public/businesses/{$business->id}/bookings", [
                'customerPhone' => '0712345678',
                'paymentMethod' => 'cash',
                'startsAt' => now()->addDay()->setTime(10, 0)->toIso8601String(),
                'treatmentIds' => [$beef->id],
                'terms' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.treatments.0.name', 'Rice · Beef');
    }

    public function test_switching_a_category_off_hides_its_subcategories_items(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course', 'is_available' => false]);
        $rice = $this->treatmentCategoryFor($business, ['name' => 'Rice', 'parent_id' => $mains->id]);
        $this->treatmentFor($business, ['treatment_category_id' => $rice->id, 'name' => 'Beef']);

        $this
            ->getJson("/api/public/businesses/{$business->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.treatments');
    }

    public function test_removing_a_category_keeps_its_subcategories_items(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $mains = $this->treatmentCategoryFor($business, ['name' => 'Main course']);
        $rice = $this->treatmentCategoryFor($business, ['name' => 'Rice', 'parent_id' => $mains->id]);
        $beef = $this->treatmentFor($business, ['treatment_category_id' => $rice->id]);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/treatment-categories/{$mains->id}")
            ->assertOk();

        $this->assertModelMissing($rice);
        $this->assertNull($beef
            ->refresh()
            ->treatment_category_id);
    }
}
