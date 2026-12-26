import { useState } from "react"
import TreatmentBoard from "@/components/treatments/TreatmentBoard"
import { Card, CardContent } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useApp } from "@/contexts/AppContext"
import { businessFilter, useBusinessOptions } from "@/queries/businesses"

/**
 * One business's menu: `?businessId=` (from a business's card), else the
 * business picked in the header, else the first one. `?add=1` opens the add
 * category dialog (straight after adding a business).
 */
export default function TreatmentsIndexPage() {
	const { selectedBusinessId, setSelectedBusinessId } = useApp()
	const { data: businesses = [], isLoading } = useBusinessOptions()
	const params = new URLSearchParams(window.location.search)
	const [linkedBusinessId, setLinkedBusinessId] = useState(
		params.get("businessId")
	)

	const businessId =
		linkedBusinessId ?? businessFilter(selectedBusinessId) ?? businesses[0]?.id

	if (isLoading) {
		return <Skeleton className="h-96 w-full" />
	}

	if (!businessId) {
		return (
			<Card>
				<CardContent className="space-y-4 py-10 text-center">
					<p className="text-muted-foreground">
						Add your business first, then its services.
					</p>
					<Link
						href="/admin/businesses/create"
						variant="outline"
						size="sm"
						text="Add business"
					/>
				</CardContent>
			</Card>
		)
	}

	return (
		<TreatmentBoard
			key={businessId}
			businessId={businessId}
			businesses={businesses}
			startAdding={params.get("add") === "1"}
			onBusinessChange={(id) => {
				setLinkedBusinessId(null)
				setSelectedBusinessId(id)
			}}
		/>
	)
}

TreatmentsIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Services", href: "/admin/treatments" },
	],
}
