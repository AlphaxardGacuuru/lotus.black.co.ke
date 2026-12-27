<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use App\Models\User;
use App\Models\UserBusiness;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Black Spa, the business shown to clients: a day spa in Tsavo Rising with
 * its staff, services by category, and who does each service. Seeded in
 * production too, owned by Alphaxard, and skipped once it exists.
 */
class BlackSpaSeeder extends Seeder
{
    protected const OWNER_EMAIL = "alphaxardgacuuru47@gmail.com";

    protected const SLUG = "black-spa";

    protected const WEEKDAY = ["open" => "08:00", "close" => "20:00"];

    protected const SUNDAY = ["open" => "10:00", "close" => "18:00"];

    /**
     * How many of each search's photos have been handed out.
     *
     * @var array<string, int>
     */
    protected array $photosUsed = [];

    /**
     * Keyed for the services below. Specialists without their own hours
     * work the business's.
     *
     * @var array<string, array<string, mixed>>
     */
    protected const STAFF = [
        "wanjiru" => [
            "name" => "Wanjiru Kamau",
            "gender" => "female",
            "phone" => "0700000101",
            "avatar" => "avatar-women",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
        ],
        "amani" => [
            "name" => "Amani Wekesa",
            "gender" => "male",
            "phone" => "0700000102",
            "avatar" => "avatar-men",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
            // Off on Sundays.
            "workingHours" => [
                "mon" => self::WEEKDAY,
                "tue" => self::WEEKDAY,
                "wed" => self::WEEKDAY,
                "thu" => self::WEEKDAY,
                "fri" => self::WEEKDAY,
                "sat" => self::WEEKDAY,
                "sun" => null,
            ],
        ],
        "njeri" => [
            "name" => "Njeri Mwangi",
            "gender" => "female",
            "phone" => "0700000103",
            "avatar" => "avatar-women",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
        ],
        "achieng" => [
            "name" => "Achieng Otieno",
            "gender" => "female",
            "phone" => "0700000104",
            "avatar" => "avatar-women",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
        ],
        "zawadi" => [
            "name" => "Zawadi Mutua",
            "gender" => "female",
            "phone" => "0700000105",
            "avatar" => "avatar-women",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
            // Off on Mondays, late on Fridays and Saturdays.
            "workingHours" => [
                "mon" => null,
                "tue" => self::WEEKDAY,
                "wed" => self::WEEKDAY,
                "thu" => self::WEEKDAY,
                "fri" => ["open" => "10:00", "close" => "20:00"],
                "sat" => ["open" => "10:00", "close" => "20:00"],
                "sun" => self::SUNDAY,
            ],
        ],
        "mercy" => [
            "name" => "Mercy Chebet",
            "gender" => "female",
            "phone" => "0700000106",
            "avatar" => "avatar-women",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
        ],
        "kevin" => [
            "name" => "Kevin Kiprono",
            "gender" => "male",
            "phone" => "0700000107",
            "avatar" => "avatar-men",
            "roles" => ["Specialist"],
            "isSpecialist" => true,
            // Afternoons and evenings.
            "workingHours" => [
                "mon" => ["open" => "12:00", "close" => "20:00"],
                "tue" => ["open" => "12:00", "close" => "20:00"],
                "wed" => ["open" => "12:00", "close" => "20:00"],
                "thu" => ["open" => "12:00", "close" => "20:00"],
                "fri" => ["open" => "12:00", "close" => "20:00"],
                "sat" => self::WEEKDAY,
                "sun" => self::SUNDAY,
            ],
        ],
        "faith" => [
            "name" => "Faith Atieno",
            "gender" => "female",
            "phone" => "0700000108",
            "avatar" => "avatar-women",
            "roles" => ["Receptionist", "Bookings Manager"],
            "isSpecialist" => false,
        ],
        "brian" => [
            "name" => "Brian Ochieng",
            "gender" => "male",
            "phone" => "0700000109",
            "avatar" => "avatar-men",
            "roles" => ["Business Manager", "Services Manager"],
            "isSpecialist" => false,
        ],
    ];

    /**
     * Category => subcategory ("" for none) => services, each with its
     * price in KES, minutes, how many specialists it takes at once, the
     * staff who do it and its photo.
     *
     * @var array<string, array<string, array<int, array<string, mixed>>>>
     */
    protected const SERVICES = [
        "Massage" => [
            "Relaxation" => [
                ["name" => "Swedish Massage", "price" => 3500, "minutes" => 60, "staff" => ["wanjiru", "amani"], "photo" => "swedish",
                    "description" => "Long, flowing strokes with warm oil to ease tension and leave you deeply relaxed. Ideal for a first massage."],
                ["name" => "Aromatherapy Massage", "price" => 4000, "minutes" => 60, "staff" => ["wanjiru", "amani"], "photo" => "aroma",
                    "description" => "A gentle full-body massage with your choice of lavender, eucalyptus or ylang-ylang essential oils."],
                ["name" => "Hot Stone Massage", "price" => 5500, "minutes" => 90, "staff" => ["wanjiru"], "photo" => "hotstone",
                    "description" => "Smooth heated basalt stones melt away knots in the back, shoulders and legs."],
            ],
            "Therapeutic" => [
                ["name" => "Deep Tissue Massage", "price" => 4500, "minutes" => 60, "staff" => ["amani", "wanjiru"], "photo" => "deeptissue",
                    "description" => "Firm, focused pressure on the deeper muscle layers for chronic tightness and desk-job aches."],
                ["name" => "Sports Massage", "price" => 4500, "minutes" => 60, "staff" => ["amani"], "photo" => "sports",
                    "description" => "Stretching and targeted work for runners, gym-goers and weekend footballers, before or after an event."],
                ["name" => "Foot Reflexology", "price" => 2500, "minutes" => 45, "staff" => ["wanjiru", "amani", "achieng"], "photo" => "reflex",
                    "description" => "Pressure-point massage of the feet and lower legs that relaxes the whole body."],
            ],
            "For Two" => [
                ["name" => "Four-Hand Massage", "price" => 7500, "minutes" => 60, "specialists" => 2, "staff" => ["wanjiru", "amani"], "photo" => "couples",
                    "description" => "Two therapists working in sync on one guest: twice the hands, one unforgettable hour."],
                ["name" => "Couples Massage", "price" => 7000, "minutes" => 60, "specialists" => 2, "staff" => ["wanjiru", "amani"], "photo" => "couples",
                    "description" => "Side-by-side Swedish massages in our couples suite, with herbal tea afterwards."],
            ],
        ],
        "Facials" => [
            "Classic" => [
                ["name" => "Express Facial", "price" => 2000, "minutes" => 30, "staff" => ["njeri"], "photo" => "facial",
                    "description" => "Cleanse, exfoliate, mask and moisturise: a quick refresh for a lunch break."],
                ["name" => "Signature Hydrating Facial", "price" => 3500, "minutes" => 60, "staff" => ["njeri"], "photo" => "facial",
                    "description" => "Our bestseller. Steam, extractions, a hyaluronic mask and a facial massage for plump, glowing skin."],
            ],
            "Advanced" => [
                ["name" => "Anti-Ageing Facial", "price" => 5000, "minutes" => 75, "staff" => ["njeri"], "photo" => "facial",
                    "description" => "Vitamin C peel and collagen mask with lifting massage to soften fine lines."],
                ["name" => "Acne Clarifying Facial", "price" => 4000, "minutes" => 60, "staff" => ["njeri"], "photo" => "facial",
                    "description" => "Deep cleanse, gentle extractions and a salicylic treatment to calm breakouts."],
                ["name" => "Microdermabrasion", "price" => 6000, "minutes" => 60, "staff" => ["njeri"], "photo" => "microderm",
                    "description" => "Crystal-free resurfacing that evens tone and fades dark marks and hyperpigmentation."],
            ],
        ],
        "Mani Pedi" => [
            "Manicure" => [
                ["name" => "Classic Manicure", "price" => 1000, "minutes" => 45, "staff" => ["achieng", "zawadi"], "photo" => "manicure",
                    "description" => "Shape, cuticle care, hand massage and a polish of your choice."],
                ["name" => "Gel Manicure", "price" => 1800, "minutes" => 60, "staff" => ["achieng", "zawadi"], "photo" => "manicure",
                    "description" => "Chip-free gel colour that lasts up to three weeks."],
                ["name" => "Acrylic Extensions", "price" => 3500, "minutes" => 90, "staff" => ["zawadi"], "photo" => "acrylic",
                    "description" => "Full set of acrylic extensions in your length and shape, finished with gel colour."],
            ],
            "Pedicure" => [
                ["name" => "Classic Pedicure", "price" => 1200, "minutes" => 60, "staff" => ["achieng", "zawadi"], "photo" => "pedicure",
                    "description" => "Foot soak, scrub, nail shaping, cuticle care and polish."],
                ["name" => "Spa Pedicure", "price" => 2000, "minutes" => 75, "staff" => ["achieng", "zawadi"], "photo" => "pedicure",
                    "description" => "Our classic pedicure plus a callus treatment, mask and long foot and calf massage."],
                ["name" => "Gel Pedicure", "price" => 2200, "minutes" => 75, "staff" => ["achieng", "zawadi"], "photo" => "pedicure",
                    "description" => "A full pedicure finished with long-lasting gel colour."],
            ],
        ],
        "Hair" => [
            "Braids" => [
                ["name" => "Knotless Braids", "price" => 6000, "minutes" => 240, "staff" => ["mercy"], "photo" => "braids",
                    "description" => "Medium, mid-back knotless braids. Braiding hair is included."],
                ["name" => "Cornrows", "price" => 1500, "minutes" => 90, "staff" => ["mercy", "kevin"], "photo" => "cornrows",
                    "description" => "Straight-back or freestyle cornrows, with or without extensions."],
            ],
            "Natural Hair" => [
                ["name" => "Wash & Blow-Dry", "price" => 1200, "minutes" => 60, "staff" => ["mercy"], "photo" => "natural",
                    "description" => "Sulphate-free wash, conditioning and a smooth blow-dry."],
                ["name" => "Silk Press", "price" => 2500, "minutes" => 90, "staff" => ["mercy"], "photo" => "natural",
                    "description" => "Heat-protected silk press for sleek, bouncy natural hair without chemicals."],
                ["name" => "Deep Conditioning Treatment", "price" => 1500, "minutes" => 45, "staff" => ["mercy", "kevin"], "photo" => "natural",
                    "description" => "Steamed protein and moisture treatment for dry or damaged hair."],
            ],
            "Locs" => [
                ["name" => "Loc Retwist", "price" => 2000, "minutes" => 90, "staff" => ["kevin"], "photo" => "locs",
                    "description" => "Palm-roll retwist with a wash, scalp treatment and simple style."],
                ["name" => "Starter Locs", "price" => 4500, "minutes" => 180, "staff" => ["kevin"], "photo" => "locs",
                    "description" => "Start your loc journey with comb coils or two-strand twists."],
            ],
        ],
        "Waxing & Threading" => [
            "Threading" => [
                ["name" => "Eyebrow Threading", "price" => 300, "minutes" => 15, "staff" => ["njeri", "zawadi"], "photo" => "brows",
                    "description" => "Clean, defined brows shaped to suit your face."],
                ["name" => "Upper Lip Threading", "price" => 200, "minutes" => 10, "staff" => ["njeri", "zawadi"], "photo" => "brows",
                    "description" => "Quick and precise hair removal for the upper lip."],
            ],
            "Waxing" => [
                ["name" => "Underarm Wax", "price" => 800, "minutes" => 15, "staff" => ["njeri"], "photo" => "waxing",
                    "description" => "Smooth underarms for up to four weeks with our gentle hot wax."],
                ["name" => "Full Leg Wax", "price" => 2500, "minutes" => 45, "staff" => ["njeri"], "photo" => "waxing",
                    "description" => "Ankle to upper thigh, finished with a soothing aloe lotion."],
                ["name" => "Brazilian Wax", "price" => 3000, "minutes" => 30, "staff" => ["njeri"], "photo" => "waxing",
                    "description" => "Professional, private and quick, with low-irritation hot wax."],
            ],
        ],
        "Body Treatments" => [
            "" => [
                ["name" => "Coffee Body Scrub", "price" => 3000, "minutes" => 45, "staff" => ["wanjiru", "achieng"], "photo" => "scrub",
                    "description" => "Kenyan coffee and coconut oil scrub that polishes and softens the skin."],
                ["name" => "Moroccan Bath", "price" => 4500, "minutes" => 90, "staff" => ["wanjiru", "achieng"], "photo" => "hammam",
                    "description" => "Steam, black soap, a kessa-glove scrub and a rhassoul clay wrap."],
                ["name" => "Steam & Sauna", "price" => 1000, "minutes" => 30, "staff" => ["amani", "wanjiru"], "photo" => "sauna",
                    "description" => "Thirty minutes in our eucalyptus steam room and sauna, with towels and robe."],
            ],
        ],
        "Packages" => [
            "" => [
                ["name" => "Bridal Glow Package", "price" => 15000, "minutes" => 240, "specialists" => 2, "staff" => ["njeri", "mercy", "achieng"], "photo" => "bridal",
                    "description" => "For the big day: signature facial, bridal hair, gel mani-pedi and brow shaping with two of our team."],
                ["name" => "Mum-to-Be Pamper", "price" => 7500, "minutes" => 120, "staff" => ["wanjiru", "achieng"], "photo" => "maternity",
                    "description" => "A side-lying pregnancy massage and a spa pedicure, safe from the second trimester."],
                ["name" => "Couples Retreat", "price" => 14000, "minutes" => 150, "specialists" => 2, "staff" => ["wanjiru", "amani"], "photo" => "retreat",
                    "description" => "Steam and sauna, side-by-side aromatherapy massages and express facials for two."],
            ],
        ],
    ];

    public function run(): void
    {
        if (Business::query()
            ->where("slug", self::SLUG)
            ->exists()) {
            return;
        }

        $owner = User::query()
            ->where("email", self::OWNER_EMAIL)
            ->firstOrFail();

        $business = Business::query()
            ->forceCreate([
                "user_id" => $owner->id,
                "name" => "Black Spa",
                "slug" => self::SLUG,
                "location" => "Tsavo Rising",
                "phone" => "0700364446",
                "description" => "A calm day spa in Tsavo Rising for massages, facials, nails and hair. Book a visit, or have our therapists come to your home.",
                "offers_on_site" => true,
                "offers_home_visits" => true,
                "home_visit_fee" => 500,
                "home_visit_travel_minutes" => 30,
                "specialist_selection" => Business::CUSTOMER_PICKS_SPECIALIST,
                "cancellation_policy" => "Cancel or reschedule free of charge up to 24 hours before your booking. Later cancellations and no-shows may be charged half the price of the booking.",
                "cancellation_notice_hours" => 24,
                "is_open" => true,
                "opening_hours" => [
                    "mon" => self::WEEKDAY,
                    "tue" => self::WEEKDAY,
                    "wed" => self::WEEKDAY,
                    "thu" => self::WEEKDAY,
                    "fri" => self::WEEKDAY,
                    "sat" => self::WEEKDAY,
                    "sun" => self::SUNDAY,
                ],
            ]);

        $staff = $this->staff($business);

        collect(self::SERVICES)
            ->keys()
            ->each(fn (string $category, int $position) => $this->category($business, $staff, $category, $position));
    }

    /**
     * Each staff member's account and place at the business, keyed like
     * STAFF. Each gender's avatars are handed out in turn.
     *
     * @return Collection<string, UserBusiness>
     */
    protected function staff(Business $business): Collection
    {
        $avatars = collect(self::STAFF)
            ->pluck("avatar")
            ->unique()
            ->mapWithKeys(fn (string $key) => [$key => collect(self::PHOTOS[$key])]);

        return collect(self::STAFF)
            ->map(function (array $member) use ($business, $avatars) {
                $user = User::query()
                    ->forceCreate([
                        "name" => $member["name"],
                        "email" => Str::of($member["name"])
                            ->lower()
                            ->replace(" ", ".")
                            ->append("@lotus.black.co.ke")
                            ->toString(),
                        "email_verified_at" => now(),
                        "phone" => $member["phone"],
                        "gender" => $member["gender"],
                        "avatar" => $avatars[$member["avatar"]]
                            ->shift()["url"],
                        // Shown to clients, so nobody signs in as them.
                        "password" => Hash::make(Str::random(40)),
                        "terms_accepted_at" => now(),
                    ]);

                return tap(UserBusiness::query()
                    ->forceCreate([
                        "user_id" => $user->id,
                        "business_id" => $business->id,
                        "type" => "staff",
                        "is_specialist" => $member["isSpecialist"],
                        "working_hours" => $member["workingHours"] ?? null,
                    ]))
                    ->syncRoles($member["roles"]);
            });
    }

    /**
     * A category with its subcategories and services, each service linked
     * to the specialists who do it.
     *
     * @param  Collection<string, UserBusiness>  $staff
     */
    protected function category(Business $business, Collection $staff, string $name, int $position): void
    {
        $category = TreatmentCategory::query()
            ->forceCreate([
                "business_id" => $business->id,
                "name" => $name,
                "position" => $position,
            ]);

        collect(self::SERVICES[$name])
            ->keys()
            ->each(fn (string $subcategory, int $subPosition) => collect(self::SERVICES[$name][$subcategory])
                ->each(fn (array $service, int $servicePosition) => Treatment::query()
                    ->forceCreate([
                        "business_id" => $business->id,
                        "treatment_category_id" => $subcategory === ""
                            ? $category->id
                            : TreatmentCategory::query()
                                ->firstOrCreate([
                                    "business_id" => $business->id,
                                    "parent_id" => $category->id,
                                    "name" => $subcategory,
                                ], ["position" => $subPosition])
                                ->id,
                        "name" => $service["name"],
                        "description" => $service["description"],
                        ...$this->photo($service["photo"]),
                        "price" => $service["price"],
                        "duration_minutes" => $service["minutes"],
                        "specialists_required" => $service["specialists"] ?? 1,
                        "position" => $servicePosition,
                    ])
                    ->specialists()
                    ->attach($staff
                        ->only($service["staff"])
                        ->pluck("id"))));
    }

    /**
     * The next of a search's picked photos, as the image and its credit,
     * cycling when more services share a search than it has photos.
     *
     * @return array{image: string, image_credit: array{name: string, url: string}}
     */
    protected function photo(string $key): array
    {
        $index = $this->photosUsed[$key] = ($this->photosUsed[$key] ?? -1) + 1;
        $photo = self::PHOTOS[$key][$index % count(self::PHOTOS[$key])];

        return ["image" => $photo["url"], "image_credit" => $photo["credit"]];
    }

    /**
     * Unsplash photos (their API terms: hotlinked and credited), picked by
     * hand for each search.
     *
     * @var array<string, array<int, array{url: string, credit: array{name: string, url: string}}>>
     */
    protected const PHOTOS = [
        "avatar-women" => [
            ["url" => "https://images.unsplash.com/photo-1632828169028-11b148c180fb?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YWZyaWNhbiUyMHdvbWFuJTIwcG9ydHJhaXQlMjBzbWlsaW5nJTIwcHJvZmVzc2lvbmFsfGVufDF8Mnx8fDE3OTg0MDUyNDd8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Ben Masora", "url" => "https://unsplash.com/@benmasora?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1690392172931-87eb30bbbbec?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8YWZyaWNhbiUyMHdvbWFuJTIwcG9ydHJhaXQlMjBzbWlsaW5nJTIwcHJvZmVzc2lvbmFsfGVufDF8Mnx8fDE3OTg0MDUyNDd8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Oswald Elsaboath", "url" => "https://unsplash.com/@ozzzyphotos?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1605567348232-f5bd4a17743b?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NXx8YWZyaWNhbiUyMHdvbWFuJTIwcG9ydHJhaXQlMjBzbWlsaW5nJTIwcHJvZmVzc2lvbmFsfGVufDF8Mnx8fDE3OTg0MDUyNDd8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Dushane white", "url" => "https://unsplash.com/@shanecurative_?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1563076767-5cda445a4f9f?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MTF8fGFmcmljYW4lMjB3b21hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ3fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Alexandre Lecocq", "url" => "https://unsplash.com/@mr_alexandre?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1764103372936-a2c6aceb4233?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MTN8fGFmcmljYW4lMjB3b21hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ3fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Willy DONGMO", "url" => "https://unsplash.com/@willyced?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1702680100989-769f964fdce7?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8N3x8YWZyaWNhbiUyMHdvbWFuJTIwcG9ydHJhaXQlMjBzbWlsaW5nJTIwcHJvZmVzc2lvbmFsfGVufDF8Mnx8fDE3OTg0MDUyNDd8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Ato Aikins", "url" => "https://unsplash.com/@ato_aikins?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "avatar-men" => [
            ["url" => "https://images.unsplash.com/photo-1678282956162-f4d7e699f135?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8N3x8YWZyaWNhbiUyMG1hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Oluwatobi", "url" => "https://unsplash.com/@oluwatobisimii?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1646470350098-7966d0486d7d?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MTh8fGFmcmljYW4lMjBtYW4lMjBwb3J0cmFpdCUyMHNtaWxpbmclMjBwcm9mZXNzaW9uYWx8ZW58MXwyfHx8MTc5ODQwNTI0OHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Dominick Cheers", "url" => "https://unsplash.com/@5destroyer?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1764103945182-7d324a311115?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8YWZyaWNhbiUyMG1hbiUyMHBvcnRyYWl0JTIwc21pbGluZyUyMHByb2Zlc3Npb25hbHxlbnwxfDJ8fHwxNzk4NDA1MjQ4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Willy DONGMO", "url" => "https://unsplash.com/@willyced?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "swedish" => [
            ["url" => "https://images.unsplash.com/photo-1712638932314-e2b185ca0930?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8bWFzc2FnZSUyMHRoZXJhcHklMjBzcGF8ZW58MXx8fHwxNzk4NDA4OTY2fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Mat Kilkeary", "url" => "https://unsplash.com/@matkilkeary?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "aroma" => [
            ["url" => "https://images.unsplash.com/photo-1625189135119-8fcf7ba609fb?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8YXJvbWF0aGVyYXB5JTIwbWFzc2FnZSUyMGVzc2VudGlhbCUyMG9pbHN8ZW58MXwwfHx8MTc5ODQwNTI0OXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Jesse Donoghoe", "url" => "https://unsplash.com/@sweetspotphoto?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "hotstone" => [
            ["url" => "https://images.unsplash.com/photo-1600334129128-685c5582fd35?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8aG90JTIwc3RvbmUlMjBtYXNzYWdlfGVufDF8MHx8fDE3OTg0MDUyNTB8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "engin akyurt", "url" => "https://unsplash.com/@enginakyurt?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "deeptissue" => [
            ["url" => "https://images.unsplash.com/photo-1677682693087-711e24efaa69?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OHx8ZGVlcCUyMHRpc3N1ZSUyMGJhY2slMjBtYXNzYWdlfGVufDF8MHx8fDE3OTg0MDUyNTF8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Iwaria Inc.", "url" => "https://unsplash.com/@iwaria?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "sports" => [
            ["url" => "https://images.unsplash.com/photo-1649751361457-01d3a696c7e6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8c3BvcnRzJTIwbWFzc2FnZSUyMHRoZXJhcGlzdHxlbnwxfDB8fHwxNzk4NDA1MjUyfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "yury kirillov", "url" => "https://unsplash.com/@relievemassage?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "reflex" => [
            ["url" => "https://images.unsplash.com/photo-1675159364615-38e1f6b62282?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8Zm9vdCUyMHJlZmxleG9sb2d5JTIwbWFzc2FnZXxlbnwxfDB8fHwxNzk4NDA1MjUyfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Oswald Elsaboath", "url" => "https://unsplash.com/@ozzzyphotos?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "couples" => [
            ["url" => "https://images.unsplash.com/photo-1611073615452-4889cb93422e?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8ZGVlcCUyMHRpc3N1ZSUyMGJhY2slMjBtYXNzYWdlfGVufDF8MHx8fDE3OTg0MDUyNTF8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "THLT LCX", "url" => "https://unsplash.com/@thlt_lcx?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1797676403792-12d759d33ca6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Nnx8Y291cGxlcyUyMG1hc3NhZ2UlMjBzcGF8ZW58MXwwfHx8MTc5ODQwNTI1M3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "FrontRowSociety_net Andreas Conrad", "url" => "https://unsplash.com/@frontrowsociety_net?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "facial" => [
            ["url" => "https://images.unsplash.com/photo-1693004927824-f2623bbedc8b?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8YmxhY2slMjB3b21hbiUyMGZhY2lhbCUyMHNwYXxlbnwxfHx8fDE3OTg0MDg5NzF8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Leighann Blackwood", "url" => "https://unsplash.com/@ohleighann?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1664549761426-6a1cb1032854?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8ZmFjaWFsJTIwdHJlYXRtZW50JTIwc3BhJTIwd29tYW58ZW58MXwwfHx8MTc5ODQwNTI1M3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Anuruddha Lokuhapuarachchi", "url" => "https://unsplash.com/@anuruddhal?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1643543142710-35a0fc8056e6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Nnx8YmxhY2slMjB3b21hbiUyMGZhY2lhbCUyMHNwYXxlbnwxfHx8fDE3OTg0MDg5NzF8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Vladimir Yelizarov", "url" => "https://unsplash.com/@yelizarov?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1616394584738-fc6e612e71b9?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8ZmFjaWFsJTIwdHJlYXRtZW50JTIwc3BhJTIwd29tYW58ZW58MXwwfHx8MTc5ODQwNTI1M3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "engin akyurt", "url" => "https://unsplash.com/@enginakyurt?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "microderm" => [
            ["url" => "https://images.unsplash.com/photo-1713085085470-fba013d67e65?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8bWljcm9kZXJtYWJyYXNpb24lMjBza2luJTIwdHJlYXRtZW50fGVufDF8MHx8fDE3OTg0MDUyNTR8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Look Studio", "url" => "https://unsplash.com/@lookphoto?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "manicure" => [
            ["url" => "https://images.unsplash.com/photo-1659391542239-9648f307c0b1?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8bWFuaWN1cmUlMjBuYWlsJTIwc2Fsb258ZW58MXwwfHx8MTc5ODQwNTI1NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Stefan Lehner", "url" => "https://unsplash.com/@st_lehner?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1632345031435-8727f6897d53?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8bWFuaWN1cmUlMjBuYWlsJTIwc2Fsb258ZW58MXwwfHx8MTc5ODQwNTI1NXww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Giorgio Trovato", "url" => "https://unsplash.com/@giorgiotrovato?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "acrylic" => [
            ["url" => "https://images.unsplash.com/photo-1753285311550-154917dab783?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OHx8YWNyeWxpYyUyMG5haWxzfGVufDF8MHx8fDE3OTg0MDUyNTV8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Ondrej Supitar", "url" => "https://unsplash.com/@drewsonixx?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "pedicure" => [
            ["url" => "https://images.unsplash.com/photo-1519415510236-718bdfcd89c8?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8cGVkaWN1cmV8ZW58MXx8fHwxNzk4NDA4OTY4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Rune Enstad", "url" => "https://unsplash.com/@runejohs?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1529982412356-901cc3a363cf?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OHx8cGVkaWN1cmV8ZW58MXx8fHwxNzk4NDA4OTY4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Billie", "url" => "https://unsplash.com/@billiebodybrand?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1664643411326-6c589531be3c?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8cGVkaWN1cmV8ZW58MXx8fHwxNzk4NDA4OTY4fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Konstantin Shmatov", "url" => "https://unsplash.com/@shmatov?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "braids" => [
            ["url" => "https://images.unsplash.com/photo-1658497730270-b5f4fef00ae1?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8a25vdGxlc3MlMjBib3glMjBicmFpZHMlMjBibGFjayUyMHdvbWFufGVufDF8MXx8fDE3OTg0MDUyNTZ8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Jabari Timothy", "url" => "https://unsplash.com/@jabarib?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "cornrows" => [
            ["url" => "https://images.unsplash.com/photo-1698299708000-bb14e23fe2df?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8Y29ybnJvd3N8ZW58MXx8fHwxNzk4NDA4OTcxfDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Kelvin Mbilinyi", "url" => "https://unsplash.com/@kelvinroom?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "natural" => [
            ["url" => "https://images.unsplash.com/photo-1632765854612-9b02b6ec2b15?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8bmF0dXJhbCUyMGFmcm8lMjBoYWlyJTIwc2Fsb258ZW58MXwxfHx8MTc5ODQwNTI1N3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Good Faces", "url" => "https://unsplash.com/@goodfacesagency?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1664293272875-2cfa64e687c7?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8N3x8bmF0dXJhbCUyMGFmcm8lMjBoYWlyJTIwc2Fsb258ZW58MXwxfHx8MTc5ODQwNTI1N3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Good Faces", "url" => "https://unsplash.com/@goodfacesagency?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1761931403671-d020a14928d9?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NXx8bmF0dXJhbCUyMGFmcm8lMjBoYWlyJTIwc2Fsb258ZW58MXwxfHx8MTc5ODQwNTI1N3ww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Josh Marty", "url" => "https://unsplash.com/@jaym30?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "locs" => [
            ["url" => "https://images.unsplash.com/photo-1653263176001-c38579e250df?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OHx8bG9jcyUyMGRyZWFkbG9ja3MlMjBoYWlyc3R5bGV8ZW58MXwxfHx8MTc5ODQwNTI1OHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Jabari Timothy", "url" => "https://unsplash.com/@jabarib?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1640059567558-29deb499a518?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NXx8bG9jcyUyMGRyZWFkbG9ja3MlMjBoYWlyc3R5bGV8ZW58MXwxfHx8MTc5ODQwNTI1OHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Jabari Timothy", "url" => "https://unsplash.com/@jabarib?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "brows" => [
            ["url" => "https://images.unsplash.com/photo-1647957902397-de1bd309fc21?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8OHx8ZXllYnJvdyUyMHRocmVhZGluZ3xlbnwxfDB8fHwxNzk4NDA1MjU5fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Andile Mnothoza", "url" => "https://unsplash.com/@mnotho_zar?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1519415387722-a1c3bbef716c?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8ZXllYnJvdyUyMHRocmVhZGluZ3xlbnwxfDB8fHwxNzk4NDA1MjU5fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Rune Enstad", "url" => "https://unsplash.com/@runejohs?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "waxing" => [
            ["url" => "https://images.unsplash.com/photo-1677091508049-d8ae041b1582?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8d2F4JTIwaGFpciUyMHJlbW92YWx8ZW58MXx8fHwxNzk4NDA4OTY5fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Grove Brands", "url" => "https://unsplash.com/@grovebrands?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1696192410531-dc179772a0e8?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8d2F4JTIwaGFpciUyMHJlbW92YWx8ZW58MXx8fHwxNzk4NDA4OTY5fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Maryam Shittu", "url" => "https://unsplash.com/@pov_visuals22?utm_source=black_lotus&utm_medium=referral"]],
            ["url" => "https://images.unsplash.com/photo-1700760933574-9f0f4ea9aa3b?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8d2F4JTIwaGFpciUyMHJlbW92YWx8ZW58MXx8fHwxNzk4NDA4OTY5fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Farhad Ibrahimzade", "url" => "https://unsplash.com/@ferhadd?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "scrub" => [
            ["url" => "https://images.unsplash.com/photo-1654864471383-50ac3ed9b4f6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8Ym9keSUyMHNjcnVifGVufDF8fHx8MTc5ODQwODk3MHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Wilhelm Gunkel", "url" => "https://unsplash.com/@wilhelmgunkel?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "hammam" => [
            ["url" => "https://images.unsplash.com/photo-1714648775477-a15cc5aed21f?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8aGFtbWFtfGVufDF8fHx8MTc5ODQwODk3MHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Modern Pools", "url" => "https://unsplash.com/@modernpools?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "sauna" => [
            ["url" => "https://images.unsplash.com/photo-1657803778483-2b289d0f22c3?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8M3x8c2F1bmElMjBzdGVhbSUyMHJvb218ZW58MXwwfHx8MTc5ODQwNTI2Mnww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Birk Enwald", "url" => "https://unsplash.com/@birkenwald?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "bridal" => [
            ["url" => "https://images.unsplash.com/photo-1501175635532-bdd01562edb2?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8MXx8YWZyaWNhbiUyMGJyaWRlJTIwbWFrZXVwfGVufDF8MXx8fDE3OTg0MDUyNjN8MA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "cindy baffour", "url" => "https://unsplash.com/@brylove?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "maternity" => [
            ["url" => "https://images.unsplash.com/photo-1710897872847-0541099fdf85?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8Mnx8cHJlZ25hbnQlMjB3b21hbiUyMHNwYSUyMG1hc3NhZ2V8ZW58MXwwfHx8MTc5ODQwNTI2NHww&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "Jeferson Santu", "url" => "https://unsplash.com/@jefersonsantu?utm_source=black_lotus&utm_medium=referral"]],
        ],
        "retreat" => [
            ["url" => "https://images.unsplash.com/photo-1797675591947-6f6b0a575faf?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3wxMTA4NDc5fDB8MXxzZWFyY2h8NHx8c3BhJTIwY2FuZGxlcyUyMHRvd2Vsc3xlbnwxfDB8fHwxNzk4NDA1MjY0fDA&ixlib=rb-4.1.0&q=80&w=1080", "credit" => ["name" => "FrontRowSociety_net Andreas Conrad", "url" => "https://unsplash.com/@frontrowsociety_net?utm_source=black_lotus&utm_medium=referral"]],
        ],
    ];
}
