<?php

namespace App\Http\Services;

use App\Http\Resources\StaffResource;
use App\Models\Business;
use App\Models\Role;
use App\Models\Treatment;
use App\Models\User;
use App\Models\UserBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffService extends Service
{
    /*
     * Get All Staff
     */
    public function index(Request $request)
    {
        $query = $this->accessibleStaff();

        $query = $this->search($query, $request);

        $query = $query
            ->with([
                "user:id,name,avatar,email,phone,gender",
                "roles",
                "treatments:id",
            ])
            ->orderBy("id", "DESC");

        if ($request->filled("idAndName")) {
            $staff = $query
                ->get();
        } else {
            $staff = $query
                ->paginate(min(max($request->integer("perPage", 20), 1), 100))
                ->appends($request->all());
        }

        return [true, $staff->count() . " Staff Retrieved Successfully.", $staff];
    }

    /*
     * Get One Staff
     */
    public function show($id)
    {
        $staff = $this->accessibleStaff()
            ->findOrFail($id);

        return new StaffResource($staff);
    }

    /**
     * Users whose name, email or phone matches, for adding as staff. Only
     * enough to recognise them: the name, a masked email and the avatar,
     * so business owners can't collect customers' contacts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchUsers(Request $request): array
    {
        $search = str($request->input("search"))
            ->squish()
            ->toString();

        return User::query()
            ->whereKeyNot($request->user()->id)
            ->where(fn (Builder $query) => $query
                ->where("name", "LIKE", "%{$search}%")
                ->orWhere("email", "LIKE", "{$search}%")
                ->orWhere("phone", "LIKE", "%{$search}%"))
            ->orderBy("name")
            ->limit(10)
            ->get()
            ->map(fn (User $user) => [
                "id" => $user->id,
                "name" => $user->name,
                "email" => self::maskEmail($user->email),
                "avatar" => $user->avatar,
                // Whether the form asks for them, without revealing them.
                "hasPhone" => filled($user->phone),
                "hasGender" => filled($user->gender),
            ])
            ->all();
    }

    /**
     * "jane.doe@gmail.com" becomes "ja•••@gmail.com".
     */
    public static function maskEmail(string $email): string
    {
        return str($email)
            ->before("@")
            ->limit(2, "")
            ->append("•••@", str($email)->after("@"))
            ->toString();
    }

    /*
     * Store
     */
    public function store($request)
    {
        $business = Business::query()
            ->accessibleBy($request->user())
            ->find($request->businessId);

        if (! $business) {
            return [false, "Pick one of your businesses", "", 422];
        }

        $staffQuery = $request->filled("userId")
            ? User::whereKey($request->input("userId"))
            : User::where("email", $request->email);

        // Check if User exists
        $doesntExist = $staffQuery->doesntExist();

        if ($doesntExist) {
            $staff = new User;
            $staff->name = $request->input("name");
            $staff->email = $request->input("email");
            $staff->phone = $request->input("phone");
            $staff->gender = $request->input("gender");
            $staff->password = Hash::make($request->input("email"));
        } else {
            $staff = $staffQuery->first();

            // Check if staff Already Exists
            $staffExists = UserBusiness::where("user_id", $staff->id)
                ->where("business_id", $request->businessId)
                ->exists();

            if ($staffExists) {
                return [false, "Staff Already Exists", "", 422];
            }

            // Sign-up doesn't ask for a phone or gender, so fill in what their
            // account lacks, never overwriting what they gave themselves.
            $staff->forceFill(collect($request->only(["phone", "gender"]))
                ->filter()
                ->filter(fn ($value, $key) => blank($staff->{$key}))
                ->all());
        }

        $saved = DB::transaction(function() use ($request, $staff) {
            $saved = $staff->save();

            $userBusiness = new UserBusiness;
            $userBusiness->user_id = $staff->id;
            $userBusiness->business_id = $request->businessId;
            $userBusiness->type = "staff";
            $this->fillSpecialist($userBusiness, $request);
            $userBusiness->save();

            $userBusiness->syncRoles($request->userRoles);
            $this->syncTreatments($userBusiness, $request);

            return $saved;
        });

        $message = $staff->name . " Added Successfully";

        return [$saved, $message, $staff, 200];
    }

    /*
     * Update Staff
     */
    public function update($request, $id)
    {
        $staff = $this->accessibleStaff()
            ->findOrFail($id);

        if ($request->filled("name")) {
            $staff->user->name = $request->input("name");
        }

        if ($request->filled("email")) {
            $staff->user->email = $request->input("email");
        }

        if ($request->filled("phone")) {
            $staff->user->phone = $request->input("phone");
        }

        if ($request->filled("gender")) {
            $staff->user->gender = $request->input("gender");
        }

        if ($request->filled("password")) {
            $staff->user->password = Hash::make($request->input("email"));
        }

        if ($request->filled("businessId")) {
            Business::query()
                ->accessibleBy($request->user())
                ->findOrFail($request->businessId);

            $staff->business_id = $request->businessId;
        }

        if ($request->filled("userRoles")) {
            $staff->syncRoles($request->userRoles);
        }

        $this->fillSpecialist($staff, $request);

        $saved = $staff->user->save();
        $saved = $staff->save();

        $this->syncTreatments($staff, $request);

        $message = $staff->user->name . " Updated Successfully";

        return [$saved, $message, $staff];
    }

    /*
     * Soft Delete Service
     */
    public function destroy($request, $id)
    {
        $staff = $this->accessibleStaff()
            ->findOrFail($id);

        $deleted = $staff->delete();

        return [$deleted, $staff->user->name . " Deleted Successfully", $staff];
    }

    /**
     * Copy the specialist fields that were sent.
     */
    protected function fillSpecialist(UserBusiness $userBusiness, Request $request): void
    {
        if ($request->has("isSpecialist")) {
            $userBusiness->is_specialist = $request->boolean("isSpecialist");
        }

        if ($request->has("workingHours")) {
            $userBusiness->working_hours = BusinessService::hoursFrom($request, "workingHours");
        }
    }

    /**
     * The treatments the specialist does, when sent: only their business's.
     */
    protected function syncTreatments(UserBusiness $userBusiness, Request $request): void
    {
        if (! $request->has("treatmentIds")) {
            return;
        }

        $userBusiness
            ->treatments()
            ->sync(Treatment::query()
                ->where("business_id", $userBusiness->business_id)
                ->whereIn("id", $request->input("treatmentIds", []))
                ->pluck("id"));
    }

    /**
     * Staff on the businesses the current user owns or is staff on (every
     * business's staff for the Super Admin).
     *
     * @return Builder<UserBusiness>
     */
    protected function accessibleStaff(): Builder
    {
        return UserBusiness::query()
            ->where("type", "staff")
            ->whereIn("business_id", Business::query()
                ->accessibleBy(auth("sanctum")->user())
                ->select("id"));
    }

    /*
     * Search
     */
    /**
     * @param  Builder<UserBusiness>  $query
     * @return Builder<UserBusiness>
     */
    public function search(Builder $query, Request $request): Builder
    {
        if ($request->filled("businessId")) {
            $businessIds = explode(",", (string) $request->input("businessId"));

            if (! in_array("All", $businessIds, true)) {
                $query->whereIn("business_id", $businessIds);
            }
        }

        if ($request->filled("idAndName")) {
            $query = $query->select("id", "user_id", "business_id", "is_specialist")->with("user:id,name");
        }

        if ($request->filled("isSpecialist")) {
            $query = $query->where("is_specialist", $request->boolean("isSpecialist"));
        }

        $roleId = $request->roleId;

        if ($request->filled("roleId")) {
            $roleName = Role::find($roleId)->name;

            $query = $query->role($roleName);
        }

        if ($request->filled("userId")) {
            $query = $query->where("user_id", $request->userId);
        }

        $name = $request->input("name");

        if ($request->filled("name")) {
            $query = $query
                ->whereHas("user", function($query) use ($name) {
                    $query->where("name", "LIKE", "%" . $name . "%");
                });
        }

        return $query;
    }
}
