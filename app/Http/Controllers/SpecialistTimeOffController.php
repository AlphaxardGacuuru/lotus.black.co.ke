<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\SpecialistTimeOff;
use App\Models\UserBusiness;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * A specialist's time off (leave, sick days), which keeps them out of
 * bookings. Managed by whoever manages their business.
 */
class SpecialistTimeOffController extends Controller
{
    /**
     * Their time off that hasn't ended yet, soonest first.
     */
    public function index(Request $request, string $id): Response
    {
        $timeOffs = $this
            ->staffFor($request, $id)
            ->timeOffs()
            ->where("ends_at", ">", now())
            ->get()
            ->map(fn (SpecialistTimeOff $timeOff) => $this->timeOffData($timeOff));

        return response(["data" => $timeOffs], 200);
    }

    public function store(Request $request, string $id): Response
    {
        $this->validate($request, [
            "startsAt" => "required|date",
            "endsAt" => "required|date|after:startsAt",
            "reason" => "nullable|string|max:255",
        ]);

        $timeOff = $this
            ->staffFor($request, $id)
            ->timeOffs()
            ->create([
                "starts_at" => $request
                    ->date("startsAt")
                    ->setTimezone(config("app.timezone")),
                "ends_at" => $request
                    ->date("endsAt")
                    ->setTimezone(config("app.timezone")),
                "reason" => $request->input("reason") ?: null,
            ]);

        return response([
            "status" => true,
            "message" => "Time Off Added",
            "data" => $this->timeOffData($timeOff),
        ], 200);
    }

    public function destroy(Request $request, string $id, string $timeOffId): Response
    {
        $timeOff = $this
            ->staffFor($request, $id)
            ->timeOffs()
            ->findOrFail($timeOffId);

        $timeOff->delete();

        return response([
            "status" => true,
            "message" => "Time Off Removed",
            "data" => $this->timeOffData($timeOff),
        ], 200);
    }

    /**
     * Staff on a business the user owns or is staff on (any for the Super Admin).
     */
    protected function staffFor(Request $request, string $id): UserBusiness
    {
        return UserBusiness::query()
            ->whereIn("business_id", Business::query()
                ->accessibleBy($request->user())
                ->select("id"))
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    protected function timeOffData(SpecialistTimeOff $timeOff): array
    {
        return [
            "id" => $timeOff->id,
            "startsAt" => $timeOff->starts_at->toIso8601String(),
            "endsAt" => $timeOff->ends_at->toIso8601String(),
            "reason" => $timeOff->reason,
        ];
    }
}
