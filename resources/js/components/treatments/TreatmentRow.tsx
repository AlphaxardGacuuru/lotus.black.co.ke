import { useState } from "react"
import type { DraggableProvidedDragHandleProps } from "@hello-pangea/dnd"
import {
	Copy,
	EllipsisVertical,
	GripVertical,
	Pencil,
	Trash2,
	Flower2,
} from "lucide-react"
import ConfirmDialog from "@/components/businesses/ConfirmDialog"
import InlinePrice from "@/components/treatments/InlinePrice"
import { Button } from "@/components/ui/button"
import {
	DropdownMenu,
	DropdownMenuContent,
	DropdownMenuItem,
	DropdownMenuSeparator,
	DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu"
import { Switch } from "@/components/ui/switch"
import toast from "@/lib/toast"
import { durationText } from "@/lib/booking-time"
import { cn } from "@/lib/utils"
import { errorMessage, useSpecialists } from "@/queries/businesses"
import {
	useDeleteTreatment,
	useDuplicateTreatment,
	useUpdateTreatment,
	type Treatment,
} from "@/queries/treatments"

type Props = {
	treatment: Treatment
	/** Left out while searching, when the menu can't be rearranged. */
	dragHandleProps?: DraggableProvidedDragHandleProps | null
	isDragging?: boolean
	onEdit: (treatment: Treatment) => void
}

/**
 * One service: drag it into place, tap it to edit, tap the price to change
 * it, and switch it off when you can't offer it.
 */
export default function TreatmentRow({
	treatment,
	dragHandleProps,
	isDragging = false,
	onEdit,
}: Props) {
	const updateTreatment = useUpdateTreatment()
	const duplicateTreatment = useDuplicateTreatment()
	const deleteTreatment = useDeleteTreatment()
	const [confirmingRemove, setConfirmingRemove] = useState(false)
	// Who does it, by first name, when it's limited to some specialists.
	const { data: specialists = [] } = useSpecialists(treatment.businessId)
	const doneBy = specialists
		.filter((specialist) => treatment.specialistIds?.includes(specialist.id))
		.map((specialist) => specialist.name.split(" ")[0])

	const setAvailable = (isAvailable: boolean) =>
		updateTreatment.mutate(
			{ id: treatment.id, isAvailable },
			{
				onSuccess: () =>
					toast.success(
						isAvailable
							? `${treatment.name} can be booked again`
							: `${treatment.name} switched off`
					),
				onError: (error) =>
					toast.error("Couldn't change that", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	const duplicate = () =>
		duplicateTreatment.mutate(treatment.id, {
			onSuccess: (response) => {
				toast.success(response.message, {
					description: "It's switched off until you've changed it.",
				})
				onEdit(response.data)
			},
			onError: (error) =>
				toast.error(`Couldn't copy ${treatment.name}`, {
					description: errorMessage(error, "Please try again."),
				}),
		})

	const remove = () =>
		deleteTreatment.mutate(treatment.id, {
			onSuccess: (response) => toast.success(response.message),
			onError: (error) =>
				toast.error(`Couldn't remove ${treatment.name}`, {
					description: errorMessage(error, "Please try again."),
				}),
		})

	return (
		<div
			className={cn(
				"flex items-center gap-2 bg-card py-2 sm:gap-3",
				isDragging && "rounded-lg px-2 shadow-lg ring-1 ring-primary/40"
			)}>
			{dragHandleProps !== undefined && (
				<span
					{...dragHandleProps}
					aria-label={`Move ${treatment.name}`}
					className="-ml-1 flex h-10 w-6 shrink-0 cursor-grab items-center justify-center text-muted-foreground hover:text-foreground active:cursor-grabbing">
					<GripVertical className="size-4" />
				</span>
			)}
			<button
				type="button"
				onClick={() => onEdit(treatment)}
				className="flex min-w-0 flex-1 items-center gap-3 rounded-md text-left">
				{treatment.image ? (
					<img
						src={treatment.image}
						alt=""
						loading="lazy"
						className={cn(
							"size-11 shrink-0 rounded-md object-cover",
							!treatment.isAvailable && "opacity-50 grayscale"
						)}
					/>
				) : (
					<span className="flex size-11 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary">
						<Flower2 className="size-4" />
					</span>
				)}
				<span className="min-w-0 flex-1">
					<span
						className={cn(
							"block truncate font-medium",
							!treatment.isAvailable && "text-muted-foreground line-through"
						)}>
						{treatment.name}
					</span>
					<span className="block truncate text-xs text-muted-foreground">
						{treatment.isAvailable
							? [
									durationText(treatment.durationMinutes),
									treatment.specialistsRequired > 1 &&
										`${treatment.specialistsRequired} specialists`,
									doneBy.length > 0 && `With ${doneBy.join(", ")}`,
									treatment.description,
								]
									.filter(Boolean)
									.join(" · ")
							: "Switched off · customers can't book it"}
					</span>
				</span>
			</button>
			<InlinePrice treatment={treatment} />
			<Switch
				aria-label={`${treatment.name} available`}
				checked={treatment.isAvailable}
				disabled={updateTreatment.isPending}
				onCheckedChange={setAvailable}
			/>
			<DropdownMenu>
				<DropdownMenuTrigger asChild>
					<Button
						variant="ghost"
						size="icon"
						className="size-8 shrink-0"
						aria-label={`More for ${treatment.name}`}>
						<EllipsisVertical className="size-4" />
					</Button>
				</DropdownMenuTrigger>
				<DropdownMenuContent align="end">
					<DropdownMenuItem onSelect={() => onEdit(treatment)}>
						<Pencil className="size-4" />
						Edit
					</DropdownMenuItem>
					<DropdownMenuItem
						disabled={duplicateTreatment.isPending}
						onSelect={duplicate}>
						<Copy className="size-4" />
						Duplicate
					</DropdownMenuItem>
					<DropdownMenuSeparator />
					<DropdownMenuItem
						variant="destructive"
						onSelect={() => setConfirmingRemove(true)}>
						<Trash2 className="size-4" />
						Remove
					</DropdownMenuItem>
				</DropdownMenuContent>
			</DropdownMenu>
			<ConfirmDialog
				open={confirmingRemove}
				onOpenChange={setConfirmingRemove}
				title={`Remove ${treatment.name}?`}
				description="Past bookings keep it. To hide it for a while, switch it off instead."
				confirmText="Remove"
				onConfirm={remove}
			/>
		</div>
	)
}
