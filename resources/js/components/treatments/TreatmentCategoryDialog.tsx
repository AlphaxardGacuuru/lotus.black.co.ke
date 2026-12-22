import { useState } from "react"
import type { FormEvent } from "react"
import { Button } from "@/components/ui/button"
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog"
import { Input } from "@/components/ui/input"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors, type FieldErrors } from "@/queries/businesses"
import { useCreateTreatmentCategory, type TreatmentCategory } from "@/queries/treatments"

/**
 * Open with the category a sub category goes under, or null for a
 * category of its own.
 */
export type TreatmentCategoryDialogState = { parent: TreatmentCategory | null } | null

type Props = {
	state: TreatmentCategoryDialogState
	businessId: string
	onClose: () => void
}

/**
 * Adds a category (Main course, Drinks), or a sub category under one (Rice
 * under Massages), to the end of the list. Only the X closes it.
 */
export default function TreatmentCategoryDialog({
	state,
	businessId,
	onClose,
}: Props) {
	const createTreatmentCategory = useCreateTreatmentCategory()
	const [name, setName] = useState("")
	const [errors, setErrors] = useState<FieldErrors>({})
	const parent = state?.parent ?? null

	const close = () => {
		setName("")
		setErrors({})
		onClose()
	}

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()
		setErrors({})

		createTreatmentCategory.mutate(
			{ businessId, name, parentId: parent?.id ?? null },
			{
				onSuccess: (response) => {
					toast.success(response.message)
					close()
				},
				onError: (error) => {
					setErrors(fieldErrors(error))
					toast.error("Couldn't add it", {
						description: errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	return (
		<Dialog
			open={!!state}
			onOpenChange={(open) => !open && close()}>
			<DialogContent
				onInteractOutside={(event) => event.preventDefault()}
				onEscapeKeyDown={(event) => event.preventDefault()}>
				<DialogHeader>
					<DialogTitle>
						{parent ? `Add sub category to ${parent.name}` : "Add category"}
					</DialogTitle>
					<DialogDescription>
						{parent
							? "Services in it are booked as its name with the service, e.g. Massage · Deep tissue."
							: "Group your services, e.g. Massages, Facials, Nails."}
					</DialogDescription>
				</DialogHeader>
				<form
					onSubmit={onSubmit}
					className="space-y-4">
					{/* Name Start */}
					<Input
						label={parent ? "Name (e.g. Rice)" : "Name (e.g. Main course)"}
						value={name}
						maxLength={100}
						autoFocus
						onChange={(event) => setName(event.target.value)}
						error={errors.name}
						required
					/>
					{/* Name End */}
					<div className="flex justify-end">
						<Button
							type="submit"
							className="w-full sm:w-auto"
							disabled={!name.trim() || createTreatmentCategory.isPending}>
							{createTreatmentCategory.isPending ? "Saving..." : "Save"}
							{createTreatmentCategory.isPending && <Spinner />}
						</Button>
					</div>
				</form>
			</DialogContent>
		</Dialog>
	)
}
