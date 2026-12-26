import {
	AlertCircle,
	Banknote,
	CalendarCheck,
	ClipboardList,
	Flower2,
	Plus,
} from "lucide-react"
import SalesBar from "@/components/dashboard/SalesBar"
import { kes } from "@/components/businesses/amounts"
import SuperStatCard from "@/components/super/SuperStatCard"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import { useDashboard } from "@/queries/dashboard"
import { businessFilter } from "@/queries/businesses"
import { OPEN_STATUSES, BOOKING_STATUS_LABELS } from "@/queries/bookings"

/** Today at a glance: appointments, takings, what's waiting and what's booked most. */
export default function DashboardPage() {
	const { selectedBusinessId } = useApp()
	const { data: dashboard, isLoading } = useDashboard(businessFilter(selectedBusinessId))

	if (!isLoading && dashboard?.businessesCount === 0) {
		return (
			<Card>
				<CardContent className="space-y-4 py-12 text-center">
					<Flower2 className="mx-auto size-12 text-primary" />
					<div className="space-y-1">
						<p className="text-lg font-semibold">Welcome to Black Lotus</p>
						<p className="mx-auto max-w-md text-sm text-muted-foreground">
							Add your business, its services and your specialists. You'll get a link
							to share with your clients, and their bookings show up here.
						</p>
					</div>
					<Link
						href="/admin/businesses/create"
						variant="outline"
						icon={<Plus className="size-4" />}
						text="Add your business"
					/>
				</CardContent>
			</Card>
		)
	}

	const openCount = OPEN_STATUSES.reduce(
		(total, status) => total + (dashboard?.openBookings[status] ?? 0),
		0
	)

	return (
		<div className="space-y-6">
			<div className="grid grid-cols-2 gap-4 lg:grid-cols-4">
				<SuperStatCard
					label="Bookings today"
					value={dashboard?.bookingsToday}
					icon={CalendarCheck}
					loading={isLoading}
				/>
				<SuperStatCard
					label="Takings today"
					value={dashboard?.salesToday}
					prefix="KES"
					icon={Banknote}
					tone="success"
					loading={isLoading}
				/>
				<SuperStatCard
					label="Open bookings"
					value={openCount}
					icon={ClipboardList}
					tone="info"
					loading={isLoading}
				/>
				<SuperStatCard
					label="Completed, not paid"
					value={dashboard?.unpaidCompleted}
					prefix="KES"
					icon={AlertCircle}
					tone="warning"
					loading={isLoading}
				/>
			</div>

			<div className="grid gap-6 lg:grid-cols-3">
				<Card className="lg:col-span-2">
					<CardHeader>
						<CardTitle>Takings, last 7 days</CardTitle>
					</CardHeader>
					<CardContent>
						{isLoading || !dashboard ? (
							<Skeleton className="h-64 w-full" />
						) : (
							<SalesBar days={dashboard.salesByDay} />
						)}
					</CardContent>
				</Card>

				<Card>
					<CardHeader>
						<div className="flex items-center justify-between gap-2">
							<CardTitle>Waiting on you</CardTitle>
							<Link
								href="/admin/bookings"
								variant="outline"
								size="sm"
								text="Open bookings"
							/>
						</div>
					</CardHeader>
					<CardContent className="space-y-2">
						{OPEN_STATUSES.map((status) => (
							<div
								key={status}
								className="flex items-center justify-between rounded-lg bg-muted/50 px-3 py-2 text-sm">
								<span>{BOOKING_STATUS_LABELS[status]}</span>
								<span className="font-semibold tabular-nums">
									{dashboard?.openBookings[status] ?? 0}
								</span>
							</div>
						))}
					</CardContent>
				</Card>
			</div>

			<Card>
				<CardHeader>
					<CardTitle>Most booked, last 30 days</CardTitle>
				</CardHeader>
				<CardContent>
					{isLoading ? (
						<Skeleton className="h-40 w-full" />
					) : dashboard?.topTreatments.length ? (
						<table className="w-full text-sm">
							<thead>
								<tr className="text-left text-xs text-muted-foreground">
									<th className="pb-2 font-medium">Service</th>
									<th className="pb-2 text-right font-medium">Booked</th>
									<th className="pb-2 text-right font-medium">Sales</th>
								</tr>
							</thead>
							<tbody className="divide-y">
								{dashboard.topTreatments.map((treatment) => (
									<tr key={treatment.name}>
										<td className="py-2">{treatment.name}</td>
										<td className="py-2 text-right tabular-nums">
											{treatment.count}
										</td>
										<td className="py-2 text-right tabular-nums">
											{kes(treatment.sales)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					) : (
						<p className="py-6 text-center text-sm text-muted-foreground">
							No bookings yet. Share your booking link to get the first ones in.
						</p>
					)}
				</CardContent>
			</Card>
		</div>
	)
}

DashboardPage.layout = {
	breadcrumbs: [{ title: "Dashboard", href: "/admin/dashboard" }],
}
