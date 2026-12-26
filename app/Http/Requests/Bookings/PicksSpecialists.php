<?php

namespace App\Http\Requests\Bookings;

use App\Models\Business;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Validator;

/**
 * The specialists a customer picked for each treatment (`specialistIds`, by
 * treatment id, up to as many as it takes), when the business lets customers
 * pick. Whoever's free fills the rest.
 */
trait PicksSpecialists
{
    abstract public function business(): Business;

    /**
     * The chosen treatments, in the order they were chosen (the order they
     * run), with who does each.
     *
     * @return Collection<int, Treatment>
     */
    public function treatments(): Collection
    {
        return once(fn () => Treatment::query()
            ->with("specialists:id")
            ->where("business_id", $this->business()->id)
            ->available()
            ->whereIn("id", $this->input("treatmentIds", []))
            ->get()
            ->sortBy(fn (Treatment $treatment) => array_search($treatment->id, $this->input("treatmentIds", []), true))
            ->values());
    }

    /**
     * Who was picked for each chosen treatment: treatment id => user business
     * ids. Empty when the business assigns its specialists itself.
     *
     * @return array<string, array<int, string>>
     */
    public function picks(): array
    {
        if (! $this->business()->customerPicksSpecialist()) {
            return [];
        }

        return collect($this->input("specialistIds", []))
            ->only($this->input("treatmentIds", []))
            ->map(fn ($ids) => collect($ids)
                ->values()
                ->all())
            ->filter()
            ->all();
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function specialistRules(): array
    {
        return [
            "specialistIds" => ["nullable", "array"],
            "specialistIds.*" => ["array"],
            "specialistIds.*.*" => ["required", "uuid", "distinct"],
        ];
    }

    /**
     * Each treatment gets no more picks than the specialists it takes, and
     * each pick must be one of the business's specialists who does it.
     */
    protected function validatePicks(Validator $validator): void
    {
        $specialists = $this
            ->business()
            ->specialists()
            ->get()
            ->keyBy("id");

        collect($this->picks())
            ->map(fn (array $ids, string $treatmentId) => [$this->treatments()->firstWhere("id", $treatmentId), $ids])
            ->filter(fn (array $pick) => $pick[0] !== null)
            ->each(function(array $pick) use ($validator, $specialists): void {
                [$treatment, $ids] = $pick;

                if (count($ids) > $treatment->specialists_required) {
                    $validator->errors()->add("specialistIds.{$treatment->id}", $treatment->name . " takes " . $treatment->specialists_required . " " . str("specialist")->plural($treatment->specialists_required) . ". Pick no more than that.");

                    return;
                }

                if (collect($ids)->contains(fn (string $id) => ! $specialists->has($id) || ! $treatment->isDoneBy($specialists->get($id)))) {
                    $validator->errors()->add("specialistIds.{$treatment->id}", "Pick from the specialists who do " . $treatment->name . ".");
                }
            });
    }
}
