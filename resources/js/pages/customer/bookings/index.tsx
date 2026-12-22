import { useState } from "react"
import { Banknote, CalendarCheck, CalendarClock } from "lucide-react"
import CustomerBookingRow from "@/components/bookings/CustomerBookingRow"
import SuperStatCard from "@/components/super/SuperStatCard"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Skeleton } from "@/components/ui/skeleton"
import { TabList } from "@/components/ui/tab-list"
import { useCustomerDashboard, useCustomerBookings } from "@/queries/customer"

type View = "open" | "all"

const VIEWS = [
	{ id: "open", label: "Coming up" },
	{ id: "all", label: "All bookings" },
] as const

/** What's coming up and what they've spent, then every booking the customer made, coming up soonest first or latest first. */
export default function CustomerBookingsIndexPage() {
	const [view, setView] = useState<View>("open")
	const [page, setPage] = useState(1)

	const { data: dashboard, isLoading: isLoadingDashboard } =
		useCustomerDashboard()

	const { data: bookings, isLoading } = useCustomerBookings({
		status: view === "open" ? "open" : undefined,
		page,
	})

	const lastPage = bookings?.meta.last_page ?? 1

	return (
		<div className="space-y-6">
			<div className="grid grid-cols-2 gap-4 lg:grid-cols-3">
				<SuperStatCard
					label="Bookings"
					value={dashboard?.bookingsCount}
					icon={CalendarCheck}
					loading={isLoadingDashboard}
				/>
				<SuperStatCard
					label="Coming up"
					value={dashboard?.openBookingsCount}
					icon={CalendarClock}
					loading={isLoadingDashboard}
				/>
				<SuperStatCard
					label="Total spent"
					value={dashboard?.totalSpent}
					prefix="KES"
					icon={Banknote}
					loading={isLoadingDashboard}
				/>
			</div>

			<TabList
				items={VIEWS}
				value={view}
				onValueChange={(value) => {
					setView(value)
					setPage(1)
				}}
				ariaLabel="Bookings view"
			/>

			<Card className="py-2">
				<CardContent className="space-y-2 px-2">
					{isLoading ? (
						<div className="space-y-2">
							{Array.from({ length: 5 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-16 w-full"
								/>
							))}
						</div>
					) : bookings?.data.length ? (
						<div className="divide-y">
							{bookings.data.map((booking) => (
								<CustomerBookingRow
									key={booking.id}
									booking={booking}
								/>
							))}
						</div>
					) : (
						<p className="py-6 text-center text-sm text-muted-foreground">
							{view === "open"
								? "Nothing coming up. Pick a business to book your next treatment."
								: "No bookings yet. Bookings you make show up here."}
						</p>
					)}

					{lastPage > 1 && (
						<div className="flex items-center justify-between gap-2 px-2 pb-1">
							<Button
								variant="secondary"
								size="sm"
								disabled={page <= 1}
								onClick={() => setPage(page - 1)}>
								Previous
							</Button>
							<span className="text-sm text-muted-foreground">
								Page {page} of {lastPage}
							</span>
							<Button
								variant="secondary"
								size="sm"
								disabled={page >= lastPage}
								onClick={() => setPage(page + 1)}>
								Next
							</Button>
						</div>
					)}
				</CardContent>
			</Card>
		</div>
	)
}
