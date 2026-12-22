import { useState } from "react"
import BookingBoard from "@/components/bookings/BookingBoard"
import BookingHistory from "@/components/bookings/BookingHistory"
import { TabList } from "@/components/ui/tab-list"
import { useApp } from "@/contexts/AppContext"
import { businessFilter } from "@/queries/businesses"

type View = "calendar" | "list"

const VIEWS = [
	{ id: "calendar", label: "Calendar" },
	{ id: "list", label: "All bookings" },
] as const

export default function BookingsIndexPage() {
	const { selectedBusinessId } = useApp()
	const [view, setView] = useState<View>("calendar")
	const businessId = businessFilter(selectedBusinessId)

	return (
		<div className="space-y-6">
			<TabList
				items={VIEWS}
				value={view}
				onValueChange={setView}
				ariaLabel="Bookings view"
			/>

			{view === "calendar" ? (
				<BookingBoard businessId={businessId} />
			) : (
				<BookingHistory businessId={businessId} />
			)}
		</div>
	)
}

BookingsIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Bookings", href: "/admin/bookings" },
	],
}
