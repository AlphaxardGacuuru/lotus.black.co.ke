import { useQuery } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { Paginated } from "@/queries/businesses"
import type { Booking } from "@/queries/bookings"

export type CustomerDashboard = {
	bookingsCount: number
	openBookingsCount: number
	totalSpent: number
	recentBookings: Booking[]
}

/** The customer portal's overview: counts, spending and the latest bookings. */
export function useCustomerDashboard() {
	return useQuery({
		queryKey: ["customer", "dashboard"],
		queryFn: () =>
			Axios.get<{ data: CustomerDashboard }>("api/customer/dashboard").then(
				(res) => res.data.data
			),
		refetchInterval: 60 * 1000,
	})
}

export type CustomerBookingParams = {
	/** "open", or a comma separated list of statuses. */
	status?: string
	page?: number
	perPage?: number
}

/** The bookings the user placed while signed in, newest first. */
export function useCustomerBookings(params: CustomerBookingParams) {
	return useQuery({
		queryKey: ["customer", "bookings", params],
		queryFn: () =>
			Axios.get<Paginated<Booking>>("api/customer/bookings", {
				params: {
					...params,
					status: params.status || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

/** The user's newest booking, to fill in the checkout with the same details. */
export function useLastBooking(enabled: boolean) {
	return useQuery({
		queryKey: ["customer", "bookings", "last"],
		queryFn: () =>
			Axios.get<Paginated<Booking>>("api/customer/bookings", {
				params: { perPage: 1 },
			}).then((res) => res.data.data[0] ?? null),
		enabled,
	})
}
