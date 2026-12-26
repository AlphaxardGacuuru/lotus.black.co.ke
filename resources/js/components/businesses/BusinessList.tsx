import {
	Check,
	Copy,
	ExternalLink,
	MapPin,
	Phone,
	Plus,
	Store,
} from "lucide-react"
import ConfirmButton from "@/components/businesses/ConfirmButton"
import { kes } from "@/components/businesses/amounts"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Switch } from "@/components/ui/switch"
import { useClipboard } from "@/hooks/use-clipboard"
import toast from "@/lib/toast"
import {
	errorMessage,
	useDeleteBusiness,
	useBusinesses,
	useUpdateBusiness,
	type Business,
} from "@/queries/businesses"
import { opensAtText } from "@/lib/opening-hours"

/** Open/closed straight from the list, so closing up is one tap. */
function OpenSwitch({ business }: { business: Business }) {
	const updateBusiness = useUpdateBusiness(business.id)

	return (
		<Switch
			aria-label={`${business.name} is taking bookings`}
			checked={business.isOpen}
			disabled={updateBusiness.isPending}
			onCheckedChange={(isOpen) =>
				updateBusiness.mutate(
					{ isOpen },
					{
						onSuccess: () =>
							toast.success(
								isOpen
									? `${business.name} is taking bookings`
									: `${business.name} is closed`
							),
						onError: (error) =>
							toast.error("Couldn't change that", {
								description: errorMessage(error, "Please try again."),
							}),
					}
				)
			}
		/>
	)
}

function BusinessCard({ business }: { business: Business }) {
	const [copied, copy] = useClipboard()
	const deleteBusiness = useDeleteBusiness()

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-3">
				<div className="flex items-start justify-between gap-3">
					<div className="min-w-0">
						<CardTitle className="truncate">{business.name}</CardTitle>
						<p className="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
							<MapPin className="size-3.5 shrink-0" />
							<span className="truncate">{business.location}</span>
						</p>
					</div>
					<div className="flex items-center gap-2">
						<Badge
							variant={business.isOpenNow ? "default" : "secondary"}
							title={
								business.isOpen && !business.isOpenNow
									? "Taking bookings, but outside its hours"
									: undefined
							}>
							{business.isOpenNow
								? "Open"
								: (opensAtText(business.opensAt) ?? "Closed")}
						</Badge>
						<OpenSwitch business={business} />
					</div>
				</div>
			</CardHeader>
			<CardContent className="space-y-4">
				<div className="grid grid-cols-3 gap-2 text-center text-sm">
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{business.openBookingsCount ?? 0}
						</p>
						<p className="text-xs text-muted-foreground">Open bookings</p>
					</div>
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{business.treatmentsCount ?? 0}
						</p>
						<p className="text-xs text-muted-foreground">Services</p>
					</div>
					<div className="rounded-lg bg-muted/50 p-2">
						<p className="text-lg font-semibold tabular-nums">
							{!business.offersHomeVisits
								? "No"
								: business.homeVisitFee > 0
									? kes(business.homeVisitFee)
									: "Free"}
						</p>
						<p className="text-xs text-muted-foreground">Home visits</p>
					</div>
				</div>

				{/* Share Link Start */}
				<div className="space-y-1">
					<p className="text-xs font-medium text-muted-foreground">
						Share this link with your customers
					</p>
					<div className="flex items-center gap-2 rounded-lg border bg-muted/30 p-2">
						<span className="min-w-0 flex-1 truncate font-mono text-xs">
							{business.url}
						</span>
						<Button
							type="button"
							size="icon"
							variant="ghost"
							aria-label="Copy link"
							onClick={() =>
								copy(business.url).then(
									(ok) => ok && toast.success("Link copied")
								)
							}>
							{copied === business.url ? (
								<Check className="size-4" />
							) : (
								<Copy className="size-4" />
							)}
						</Button>
						<a
							href={business.url}
							target="_blank"
							rel="noreferrer"
							aria-label="Open the booking page"
							className="inline-flex size-9 items-center justify-center rounded-md hover:bg-accent">
							<ExternalLink className="size-4" />
						</a>
					</div>
				</div>
				{/* Share Link End */}

				<div className="flex flex-wrap items-center justify-between gap-2">
					<a
						href={`tel:${business.phone}`}
						className="flex items-center gap-1 text-sm text-primary hover:underline">
						<Phone className="size-3.5" />
						{business.phone}
					</a>
					<div className="flex gap-2">
						<Link
							href={`/admin/treatments?businessId=${business.id}`}
							variant="outline"
							size="sm"
							text="Services"
						/>
						<Link
							href={`/admin/businesses/${business.id}/edit`}
							variant="outline"
							size="sm"
							text="Edit"
						/>
						<ConfirmButton
							title={`Delete ${business.name}?`}
							description="Its services, staff and every booking are deleted too. This can't be undone."
							confirmText="Delete business"
							size="sm"
							disabled={deleteBusiness.isPending}
							onConfirm={() =>
								deleteBusiness.mutate(business.id, {
									onSuccess: (response) => toast.success(response.message),
									onError: (error) =>
										toast.error(`Couldn't delete ${business.name}`, {
											description: errorMessage(error, "Please try again."),
										}),
								})
							}>
							Delete
						</ConfirmButton>
					</div>
				</div>
			</CardContent>
		</Card>
	)
}

/** The user's businesses, each with its share link and an open/closed switch. */
export default function BusinessList() {
	const { data: businesses, isLoading } = useBusinesses({ perPage: 100 })

	return (
		<div className="space-y-6">
			{/* Total Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<HeroHeading
						heading="Businesses"
						data={businesses?.meta.total}
					/>
					<HeroIcon icon="Store" />
				</CardContent>
			</Card>
			{/* Total End */}

			<div className="flex justify-end">
				<Link
					href="/admin/businesses/create"
					variant="outline"
					size="sm"
					icon={<Plus className="size-4" />}
					text="Add business"
				/>
			</div>

			{isLoading ? (
				<div className="grid gap-4 md:grid-cols-2">
					<Skeleton className="h-72 rounded-xl" />
					<Skeleton className="h-72 rounded-xl" />
				</div>
			) : businesses?.data.length ? (
				<div className="grid gap-4 md:grid-cols-2">
					{businesses.data.map((business) => (
						<BusinessCard
							key={business.id}
							business={business}
						/>
					))}
				</div>
			) : (
				<Card>
					<CardContent className="space-y-4 py-10 text-center">
						<Store className="mx-auto size-10 text-muted-foreground" />
						<div>
							<p className="font-medium">No business yet</p>
							<p className="text-sm text-muted-foreground">
								Add your business, its services and specialists, and share the
								booking link with your clients.
							</p>
						</div>
						<Link
							href="/admin/businesses/create"
							variant="outline"
							size="sm"
							icon={<Plus className="size-4" />}
							text="Add your business"
						/>
					</CardContent>
				</Card>
			)}
		</div>
	)
}
