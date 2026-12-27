import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import BusinessForm from "@/components/businesses/BusinessForm"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useBusiness,
	useUpdateBusiness,
	type FieldErrors,
	type BusinessPayload,
} from "@/queries/businesses"

export default function BusinessesEditPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const { data: cachedBusiness, isFetchedAfterMount, isError } = useBusiness(id)
	// The form copies its values once, so it waits for this visit's data
	// rather than starting from a cached copy that may predate the last save.
	const business = isFetchedAfterMount ? cachedBusiness : undefined
	const updateBusiness = useUpdateBusiness(id)
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (payload: BusinessPayload) => {
		setErrors({})

		updateBusiness.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message)
				navigate({ to: "/admin/businesses" })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't save the business", {
					description: errorMessage(error, "Please try again."),
				})
			},
		})
	}

	if (isError) {
		return (
			<Card>
				<CardContent className="py-10 text-center text-muted-foreground">
					This business couldn't be loaded. It may have been deleted.
				</CardContent>
			</Card>
		)
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<CardTitle>Edit {business?.name ?? "Business"}</CardTitle>
					<Link
						href="/admin/businesses"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back to businesses"
					/>
				</div>
			</CardHeader>
			<CardContent>
				{!business ? (
					<Skeleton className="h-96 w-full" />
				) : (
					<BusinessForm
						key={business.id}
						business={business}
						submitText="Save changes"
						submittingText="Saving..."
						submitting={updateBusiness.isPending}
						errors={errors}
						onSubmit={onSubmit}
					/>
				)}
			</CardContent>
		</Card>
	)
}

BusinessesEditPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Businesses", href: "/admin/businesses" },
		{ title: "Edit Business", href: "" },
	],
}
