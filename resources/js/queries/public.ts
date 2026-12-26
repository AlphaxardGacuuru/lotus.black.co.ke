import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { OpeningHours } from "@/lib/opening-hours"
import type { MutationResponse } from "@/queries/businesses"
import type {
	BookingStatus,
	BookingSpecialist,
	BookingTreatment,
	VisitType,
} from "@/queries/bookings"

/** What customers see: businesses and bookings are open to anyone, booking needs an account. */
export type PublicTreatment = {
	id: string
	name: string
	category: string | null
	/** Under the category, e.g. Deep tissue under Massage. */
	subcategory: string | null
	description: string | null
	image: string | null
	imageCredit: { name: string; url: string } | null
	price: number
	durationMinutes: number
	/** How many specialists it takes at once; customers pick up to that many. */
	specialistsRequired: number
	/** The specialists who do it; empty when any of them do. */
	specialistIds: string[]
}

/** A specialist customers can pick, when the business lets them. */
export type PublicSpecialist = {
	id: string
	name: string
	avatar: string | null
}

/** Who the customer picked for each treatment (treatment id => specialist ids, up to as many as it takes). */
export type SpecialistPicks = Record<string, string[]>

export type ServiceFeeRule = { type: "flat" | "percentage"; value: number }

/** The service fee on treatments worth `subtotal`, as Booking::serviceFeeFor() works it out. */
export function serviceFeeFor(
	rule: ServiceFeeRule | undefined,
	subtotal: number
): number {
	if (!rule) {
		return 0
	}

	return rule.type === "percentage"
		? Math.round(subtotal * rule.value) / 100
		: rule.value
}

/** A business in the list of every business. */
export type PublicBusinessSummary = {
	id: string
	name: string
	location: string
	description: string | null
	homeVisitFee: number
	offersOnSite: boolean
	offersHomeVisits: boolean
	/** Taking bookings and within today's hours. */
	isOpen: boolean
	isTakingBookings: boolean
	opensAt: string | null
	treatmentsCount: number
}

export type PublicBusiness = {
	id: string
	name: string
	location: string
	phone: string
	description: string | null
	homeVisitFee: number
	offersOnSite: boolean
	offersHomeVisits: boolean
	specialistSelection: "customer" | "assigned"
	cancellationPolicy: string | null
	cancellationNoticeHours: number
	/** The platform's, added to every booking: flat (KES) or a percentage of the treatments. */
	serviceFee: ServiceFeeRule
	/** Taking bookings and within today's hours. */
	isOpen: boolean
	/** The business's switch: false when it isn't taking bookings at all. */
	isTakingBookings: boolean
	opensAt: string | null
	openingHours: OpeningHours | null
	/** How many days ahead customers can book. */
	bookableDays: number
	treatments: PublicTreatment[]
	/** Empty when the business assigns specialists itself. */
	specialists: PublicSpecialist[]
}

export type Availability = {
	date: string
	durationMinutes: number
	slots: { startsAt: string; time: string }[]
}

export type PublicBooking = {
	id: string
	reference: string
	status: BookingStatus
	customerName: string
	visitType: VisitType
	/** Home visits only. */
	address: string | null
	notes: string | null
	startsAt: string
	endsAt: string
	paymentMethod: string
	isPaid: boolean
	subtotal: number
	homeVisitFee: number
	serviceFee: number
	total: number
	treatments: BookingTreatment[]
	/** By first name. */
	specialists: BookingSpecialist[]
	/** Whether the customer can still cancel it themselves. */
	canCancel: boolean
	cancellableUntil: string
	cancelledByCustomer: boolean
	/**
	 * When each status was reached and who moved it there (staff by first
	 * name).
	 */
	steps?: Partial<Record<BookingStatus, { at: string; by: string | null }>>
	business: {
		id: string
		name: string
		phone: string
		location: string
		cancellationPolicy: string | null
	}
	createdAt: string
	updatedAt: string
}

/** The name and email come from the signed-in account; the phone from their profile when they leave it out. */
export type BookPayload = {
	customerPhone?: string
	visitType: VisitType
	address: string
	notes: string
	paymentMethod: string
	startsAt: string
	treatmentIds: string[]
	/** Left out (or empty for a treatment) for whoever's free. */
	specialistIds: SpecialistPicks
	terms: boolean
}

/** Every business, open ones first. */
export function usePublicBusinesses(search: string) {
	return useQuery({
		queryKey: ["public", "businesses", "list", search],
		queryFn: () =>
			Axios.get<{ data: PublicBusinessSummary[] }>("api/public/businesses", {
				params: { search: search || undefined },
			}).then((res) => res.data.data),
		placeholderData: (previous) => previous,
	})
}

/** A business by its id (or slug). */
export function usePublicBusiness(id: string) {
	return useQuery({
		queryKey: ["public", "businesses", id],
		queryFn: () =>
			Axios.get<{ data: PublicBusiness }>(`api/public/businesses/${id}`).then(
				(res) => res.data.data
			),
		retry: false,
	})
}

export type AvailabilityParams = {
	date: string
	visitType: VisitType
	treatmentIds: string[]
	specialistIds: SpecialistPicks
}

/** The free start times on a day for the chosen treatments. */
export function useAvailability(
	businessId: string,
	params: AvailabilityParams | null
) {
	return useQuery({
		queryKey: ["public", "businesses", businessId, "availability", params],
		queryFn: () =>
			Axios.get<{ data: Availability }>(
				`api/public/businesses/${businessId}/availability`,
				{
					params,
				}
			).then((res) => res.data.data),
		enabled: Boolean(params && params.treatmentIds.length > 0),
		// Times fill up: check again while the customer is choosing.
		refetchInterval: 60 * 1000,
		placeholderData: (previous) => previous,
	})
}

export function useBook(id: string) {
	return useMutation({
		mutationFn: (payload: BookPayload) =>
			Axios.post<MutationResponse<PublicBooking>>(
				`api/public/businesses/${id}/bookings`,
				payload
			).then((res) => res.data),
	})
}

/** Follows the booking until it's done. */
export function usePublicBooking(id: string) {
	return useQuery({
		queryKey: ["public", "bookings", id],
		queryFn: () =>
			Axios.get<{ data: PublicBooking }>(`api/public/bookings/${id}`).then(
				(res) => res.data.data
			),
		retry: false,
		refetchInterval: (query) =>
			["completed", "cancelled", "no_show"].includes(
				query.state.data?.status ?? ""
			)
				? false
				: 30 * 1000,
	})
}

/** The customer cancels their own booking, within the business's notice period. */
export function useCancelBooking(id: string) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: () =>
			Axios.post<MutationResponse<PublicBooking>>(
				`api/public/bookings/${id}/cancel`
			).then((res) => res.data),
		onSuccess: (response) => {
			queryClient.setQueryData(["public", "bookings", id], response.data)
			queryClient.invalidateQueries({ queryKey: ["customer"] })
		},
	})
}

/** Where a browser keeps the customer's details for their next booking. */
export const CUSTOMER_STORAGE_KEY = "lotusCustomer"
