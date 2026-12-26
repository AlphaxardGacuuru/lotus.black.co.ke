import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import { timeText } from "@/lib/booking-time"
import type { MutationResponse, Paginated } from "@/queries/businesses"

/** In the order a booking moves through them (Booking::STATUSES). */
export const BOOKING_STATUSES = [
	"pending",
	"confirmed",
	"in_progress",
	"completed",
	"cancelled",
	"no_show",
] as const

export type BookingStatus = (typeof BOOKING_STATUSES)[number]

/** Bookings the business still has to deal with. They hold their specialists' time. */
export const OPEN_STATUSES: BookingStatus[] = [
	"pending",
	"confirmed",
	"in_progress",
]

export const BOOKING_STATUS_LABELS: Record<BookingStatus, string> = {
	pending: "To confirm",
	confirmed: "Confirmed",
	in_progress: "In progress",
	completed: "Completed",
	cancelled: "Cancelled",
	no_show: "No-show",
}

/** What the button that moves a booking to each status says. */
export const BOOKING_ACTION_LABELS: Record<BookingStatus, string> = {
	pending: "Back to pending",
	confirmed: "Confirm",
	in_progress: "Start",
	completed: "Complete",
	cancelled: "Cancel",
	no_show: "No-show",
}

/** At the business's premises, or at the customer's address. */
export type VisitType = "on_site" | "home_visit"

export const VISIT_TYPE_LABELS: Record<VisitType, string> = {
	on_site: "On site",
	home_visit: "Home visit",
}

export function bookingStatusLabel(status: BookingStatus): string {
	return BOOKING_STATUS_LABELS[status]
}

export function bookingActionLabel(status: BookingStatus): string {
	return BOOKING_ACTION_LABELS[status]
}

/** Where it happens: "On site", or the address of a home visit. */
export function bookingPlace(booking: {
	visitType: VisitType
	address: string | null
}): string {
	return booking.visitType === "home_visit"
		? `Home visit, ${booking.address}`
		: VISIT_TYPE_LABELS.on_site
}

export const PAYMENT_METHOD_LABELS: Record<string, string> = {
	cash: "Cash",
	mpesa: "M-Pesa",
}

export type BookingTreatment = {
	id?: string
	treatmentId?: string | null
	name: string
	price: number
	durationMinutes: number
	specialistsRequired?: number
	/** When it starts and ends: a booking's treatments run one after another. */
	startsAt?: string | null
	endsAt?: string | null
	/** Who does it (by first name on the customer's side). */
	specialists?: BookingSpecialist[]
}

/** When a booked treatment starts and who does it, e.g. "11:00 with Wanjiru and Akinyi". */
export function treatmentWhoAndWhen(treatment: BookingTreatment): string {
	const names = (treatment.specialists ?? [])
		.map((specialist) => specialist.name.split(" ")[0])
		.join(" and ")

	return [
		treatment.startsAt && timeText(treatment.startsAt),
		names && `with ${names}`,
	]
		.filter(Boolean)
		.join(" ")
}

export type BookingSpecialist = {
	/** The specialist's user id. */
	userId?: string
	name: string
	avatar: string | null
}

/** A step a booking has been through (BookingResource::steps()). */
export type BookingStep = {
	step:
		| "booked"
		| "confirmed"
		| "started"
		| "completed"
		| "cancelled"
		| "no_show"
		| "paid"
	at: string
	/** Null when nobody was recorded (a deleted account). */
	by: string | null
	/** Done by the customer who booked. */
	byCustomer: boolean
}

/** What a step was: "Booked", "Confirmed", "Started the treatment"... */
export function bookingStepLabel(step: BookingStep): string {
	return {
		booked: "Booked",
		confirmed: "Confirmed",
		started: "Started the treatment",
		completed: "Completed",
		cancelled: step.byCustomer ? "Cancelled by the customer" : "Cancelled",
		no_show: "Marked a no-show",
		paid: "Marked paid",
	}[step.step]
}

/**
 * Who has the booking now: "Confirmed by John", "With Mary", or
 * "Waiting to be confirmed" for a new booking.
 */
export function handlingLabel(
	booking: Pick<Booking, "status" | "handledBy">
): string {
	const by = booking.handledBy ?? "someone not recorded"

	return {
		pending: "Waiting to be confirmed",
		confirmed: `Confirmed by ${by}`,
		in_progress: `Started by ${by}`,
		completed: `Completed by ${by}`,
		cancelled: `Cancelled by ${by}`,
		no_show: `Marked a no-show by ${by}`,
	}[booking.status]
}

export type Booking = {
	id: string
	businessId: string
	businessName?: string | null
	number: number
	reference: string
	customerName: string
	customerPhone: string
	customerEmail: string | null
	visitType: VisitType
	/** Home visits only. */
	address: string | null
	notes: string | null
	startsAt: string
	endsAt: string
	durationMinutes: number
	status: BookingStatus
	nextStatuses: BookingStatus[]
	paymentMethod: string
	isPaid: boolean
	paidAt: string | null
	subtotal: number
	homeVisitFee: number
	serviceFee: number
	total: number
	treatments: BookingTreatment[]
	specialists?: BookingSpecialist[]
	/** Business view only: who's handling the current status. */
	handledBy?: string | null
	/** Business view only: the steps so far, oldest first. */
	steps?: BookingStep[]
	createdAt: string
	updatedAt: string
}

export type BookingListParams = {
	businessId?: string
	/** "open", or a comma separated list of statuses. */
	status?: string
	search?: string
	/** Starting on this day, Y-m-d. */
	date?: string
	/** A specialist's user id. */
	specialistId?: string
	/** Completed on this day, Y-m-d. */
	completedOn?: string
	page?: number
	perPage?: number
}

export function useBookings(
	params: BookingListParams,
	options: { refetchInterval?: number } = {}
) {
	return useQuery({
		queryKey: ["bookings", "list", params],
		queryFn: () =>
			Axios.get<Paginated<Booking>>("api/bookings", {
				params: {
					...params,
					search: params.search || undefined,
					status: params.status || undefined,
					date: params.date || undefined,
					specialistId: params.specialistId || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
		...options,
	})
}

export type BookingUpdate =
	| { id: string; status: BookingStatus }
	| { id: string; paid: boolean; paymentMethod?: string }

export function useUpdateBooking() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({ id, ...payload }: BookingUpdate) =>
			Axios.put<MutationResponse<Booking>>(`api/bookings/${id}`, payload).then(
				(res) => res.data
			),
		onSuccess: () => {
			queryClient.invalidateQueries({ queryKey: ["bookings"] })
			queryClient.invalidateQueries({ queryKey: ["dashboard"] })
		},
	})
}

/** "2026-12-13 14:05:00" as "2:05 PM", or "13 Dec, 2:05 PM" on other days. */
export function bookingTime(value: string): string {
	const date = new Date(value.replace(" ", "T"))
	const isToday = date.toDateString() === new Date().toDateString()

	return date.toLocaleString("en-KE", {
		...(isToday ? {} : { day: "numeric", month: "short" }),
		hour: "numeric",
		minute: "2-digit",
	})
}
