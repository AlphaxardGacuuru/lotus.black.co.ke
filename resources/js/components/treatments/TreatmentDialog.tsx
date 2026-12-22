import { useState } from "react"
import TreatmentForm from "@/components/treatments/TreatmentForm"
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog"
import toast from "@/lib/toast"
import { errorMessage, fieldErrors, type FieldErrors } from "@/queries/businesses"
import {
	useCreateTreatment,
	useUpdateTreatment,
	type TreatmentCategory,
	type Treatment,
	type TreatmentPayload,
} from "@/queries/treatments"

/** What the dialog is open for: a new item (maybe in a category) or an edit. */
export type TreatmentDialogState =
	| { mode: "create"; treatmentCategoryId?: string }
	| { mode: "edit"; treatment: Treatment }
	| null

type Props = {
	state: TreatmentDialogState
	businessId: string
	categories: TreatmentCategory[]
	onClose: () => void
}

/**
 * Adds or edits a service over the list, so the owner never loses their place.
 * Only the X closes it, so a stray tap doesn't throw away what they typed.
 */
export default function TreatmentDialog({
	state,
	businessId,
	categories,
	onClose,
}: Props) {
	const createTreatment = useCreateTreatment()
	const updateTreatment = useUpdateTreatment()
	const [errors, setErrors] = useState<FieldErrors>({})
	// Remounts the form after each "add another", ready for the next item.
	const [formKey, setFormKey] = useState(0)
	const [lastCategoryId, setLastCategoryId] = useState<string | null>()

	const treatment = state?.mode === "edit" ? state.treatment : undefined

	const close = () => {
		setErrors({})
		setLastCategoryId(undefined)
		onClose()
	}

	const onError = (error: unknown) => {
		setErrors(fieldErrors(error))
		toast.error("Couldn't save the service", {
			description: errorMessage(error, "Please try again."),
		})
	}

	const onSubmit = (payload: TreatmentPayload, addAnother: boolean) => {
		setErrors({})

		if (treatment) {
			updateTreatment.mutate(
				{ id: treatment.id, ...payload },
				{
					onSuccess: (response) => {
						toast.success(response.message)
						close()
					},
					onError,
				}
			)

			return
		}

		createTreatment.mutate(payload, {
			onSuccess: (response) => {
				toast.success(response.message)

				if (!addAnother) {
					close()

					return
				}

				// The next service usually goes in the same category.
				setLastCategoryId(payload.treatmentCategoryId)
				setFormKey((key) => key + 1)
			},
			onError,
		})
	}

	return (
		<Dialog
			open={!!state}
			onOpenChange={(open) => !open && close()}>
			<DialogContent
				className="max-h-[92dvh] overflow-y-auto sm:max-w-lg"
				onInteractOutside={(event) => event.preventDefault()}
				onEscapeKeyDown={(event) => event.preventDefault()}>
				<DialogHeader>
					<DialogTitle>
						{treatment ? `Edit ${treatment.name}` : "Add service"}
					</DialogTitle>
					<DialogDescription>
						{treatment
							? "Changes show on your booking page as soon as you save."
							: "Add a treatment customers can book."}
					</DialogDescription>
				</DialogHeader>
				{state && (
					<TreatmentForm
						key={treatment?.id ?? `new-${formKey}`}
						treatment={treatment}
						businessId={businessId}
						categories={categories}
						defaultCategoryId={
							lastCategoryId !== undefined
								? lastCategoryId
								: state.mode === "create"
									? state.treatmentCategoryId
									: undefined
						}
						submitting={createTreatment.isPending || updateTreatment.isPending}
						errors={errors}
						onSubmit={onSubmit}
					/>
				)}
			</DialogContent>
		</Dialog>
	)
}
