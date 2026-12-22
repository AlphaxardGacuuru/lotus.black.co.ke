import { useQuery } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { BookingStatus } from "@/queries/bookings"

export type SalesDay = { date: string; bookings: number; sales: number }

export type Dashboard = {
	businessesCount: number
	bookingsToday: number
	salesToday: number
	unpaidCompleted: number
	openBookings: Partial<Record<BookingStatus, number>>
	salesByDay: SalesDay[]
	topTreatments: { name: string; count: number; sales: number }[]
}

export function useDashboard(businessId: string | undefined) {
	return useQuery({
		queryKey: ["dashboard", businessId ?? "All"],
		queryFn: () =>
			Axios.get<{ data: Dashboard }>("api/dashboard", {
				params: { businessId },
			}).then((res) => res.data.data),
		refetchInterval: 60 * 1000,
	})
}

export type PlatformDashboard = {
	usersCount: number
	businessesCount: number
	openBusinessesCount: number
	bookingsToday: number
	salesToday: number
	salesByDay: SalesDay[]
	newUsers: { id: string; name: string; email: string; createdAt: string }[]
}

export function usePlatformDashboard() {
	return useQuery({
		queryKey: ["dashboard", "platform"],
		queryFn: () =>
			Axios.get<{ data: PlatformDashboard }>("api/super/dashboard").then(
				(res) => res.data.data
			),
	})
}
