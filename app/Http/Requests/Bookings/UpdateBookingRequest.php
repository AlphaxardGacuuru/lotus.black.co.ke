<?php

namespace App\Http\Requests\Bookings;

use App\Models\Booking;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The business moves a booking along (`status`) or records payment (`paid`,
 * optionally with how it was paid).
 */
class UpdateBookingRequest extends FormRequest
{
    /**
     * Whoever manages the booking's business (BookingPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->booking());
    }

    public function booking(): Booking
    {
        return once(fn () => Booking::query()
            ->with("business")
            ->findOrFail($this->route("booking")));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "status" => ["required_without:paid", Rule::in(Booking::STATUSES)],
            "paid" => ["required_without:status", "boolean"],
            "paymentMethod" => ["nullable", Rule::in(Booking::PAYMENT_METHODS)],
        ];
    }

    /**
     * Bookings only move forward: pending → confirmed → in progress →
     * completed, or cancelled or marked a no-show before they start.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function(Validator $validator): void {
                if (! $this->filled("status") || $validator->errors()->has("status")) {
                    return;
                }

                if (! $this->booking()->canMoveTo($this->input("status"))) {
                    $validator->errors()->add("status", str($this->booking()->status)
                        ->replace("_", " ")
                        ->prepend("A booking that's ")
                        ->append(" can't be marked ", str_replace("_", " ", $this->input("status")), ".")
                        ->toString());
                }
            },
        ];
    }
}
