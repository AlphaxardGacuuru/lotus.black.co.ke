import { useState } from "react"
import { useNavigate } from "@tanstack/react-router"
import { ArrowLeft } from "lucide-react"
import BusinessForm from "@/components/businesses/BusinessForm"
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
	CardTitle,
} from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { useApp } from "@/contexts/AppContext"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	useCreateBusiness,
	type FieldErrors,
	type BusinessPayload,
} from "@/queries/businesses"

export default function BusinessesCreatePage() {
	const navigate = useNavigate()
	const { setSelectedBusinessId } = useApp()
	const createBusiness = useCreateBusiness()
	const [errors, setErrors] = useState<FieldErrors>({})

	const onSubmit = (payload: BusinessPayload) => {
		setErrors({})

		createBusiness.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message, {
					description: "Now add your first menu category.",
				})
				setSelectedBusinessId(response.data.id)
				navigate({ href: `/admin/treatments?businessId=${response.data.id}&add=1` })
			},
			onError: (error) => {
				setErrors(fieldErrors(error))
				toast.error("Couldn't add the business", {
					description: errorMessage(error, "Please try again."),
				})
			},
		})
	}

	return (
		<Card className="overflow-hidden">
			<CardHeader className="pb-4">
				<div className="flex flex-wrap items-center justify-between gap-3">
					<div>
						<CardTitle>Add Business</CardTitle>
						<CardDescription className="mt-1">
							You'll get a link to share with customers. They booking from it
							and you see the bookings here.
						</CardDescription>
					</div>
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
				<BusinessForm
					submitText="Add business"
					submittingText="Adding..."
					submitting={createBusiness.isPending}
					errors={errors}
					onSubmit={onSubmit}
				/>
			</CardContent>
		</Card>
	)
}

BusinessesCreatePage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Businesses", href: "/admin/businesses" },
		{ title: "Add Business", href: "" },
	],
}
