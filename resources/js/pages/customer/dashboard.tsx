import { useState } from "react"
import { ChevronRight, Flower2, MapPin } from "lucide-react"
import { kes } from "@/components/businesses/amounts"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Head } from "@/lib/spa"
import { cn } from "@/lib/utils"
import { usePublicBusinesses } from "@/queries/public"

/** The customer portal's home: every business, open ones first; tap one to see its services and book. Open to guests. */
export default function CustomerDashboardPage() {
	const [searchQuery, setSearchQuery] = useState("")
	const search = useDebouncedValue(searchQuery)
	const { data: businesses, isLoading } = usePublicBusinesses(search)

	return (
		<>
			<Head title="Businesses" />

			<div className="space-y-6">
				<div className="space-y-1">
					<h1 className="text-2xl font-bold">Businesses</h1>
					<p className="text-sm text-muted-foreground">
						Pick a business to see its services and book a time.
					</p>
				</div>

				{/* Search Start */}
				<Input
					type="search"
					label="Search (business name or area)"
					value={searchQuery}
					onChange={(event) => setSearchQuery(event.target.value)}
				/>
				{/* Search End */}

				{isLoading ? (
					<div className="space-y-3">
						{Array.from({ length: 4 }).map((_, index) => (
							<Skeleton
								key={index}
								className="h-24 w-full rounded-xl"
							/>
						))}
					</div>
				) : !businesses?.length ? (
					<Card>
						<CardContent className="py-10 text-center text-muted-foreground">
							{search
								? `No business matches "${search}".`
								: "No businesses yet. Check back soon."}
						</CardContent>
					</Card>
				) : (
					<div className="space-y-3">
						{businesses.map((business) => (
							<Link
								key={business.id}
								href={`/customer/businesses/${business.id}`}
								variant="unstyled"
								className="block normal-case">
								<Card
									className={cn(
										"py-4 transition-colors hover:border-primary/50",
										!business.isTakingBookings && "opacity-70"
									)}>
									<CardContent className="flex items-center gap-4">
										<span className="flex size-14 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
											<Flower2 className="size-6" />
										</span>
										<div className="min-w-0 flex-1 space-y-1">
											<div className="flex flex-wrap items-center gap-2">
												<p className="font-semibold">{business.name}</p>
												<span
													className={cn(
														"rounded-full px-2 py-0.5 text-xs font-medium",
														business.isTakingBookings
															? "bg-primary/10 text-primary"
															: "bg-muted text-muted-foreground"
													)}>
													{business.isTakingBookings
														? "Booking"
														: "Not taking bookings"}
												</span>
											</div>
											<p className="flex items-center gap-1 truncate text-sm text-muted-foreground">
												<MapPin className="size-3.5 shrink-0" />
												{business.location}
											</p>
											<p className="text-xs text-muted-foreground">
												{[
													`${business.treatmentsCount} ${business.treatmentsCount === 1 ? "service" : "services"}`,
													business.offersHomeVisits &&
														(business.homeVisitFee > 0
															? `Home visits ${kes(business.homeVisitFee)}`
															: "Free home visits"),
													!business.offersOnSite && "Home visits only",
												]
													.filter(Boolean)
													.join(" · ")}
											</p>
										</div>
										<ChevronRight className="size-5 shrink-0 text-muted-foreground" />
									</CardContent>
								</Card>
							</Link>
						))}
					</div>
				)}
			</div>
		</>
	)
}
