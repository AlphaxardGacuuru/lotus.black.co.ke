import { useState } from "react"
import type { KeyboardEvent } from "react"
import { formatAmount, kes, rawAmount } from "@/components/businesses/amounts"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/businesses"
import { useUpdateTreatment, type Treatment } from "@/queries/treatments"

/**
 * The item's price; tap it to change it right there. Enter or leaving the
 * field saves, Escape puts it back.
 */
export default function InlinePrice({ treatment }: { treatment: Treatment }) {
	const updateTreatment = useUpdateTreatment()
	const [editing, setEditing] = useState(false)
	const [price, setPrice] = useState(String(treatment.price))

	const save = () => {
		setEditing(false)

		const next = Number(price || 0)

		if (!price || next === treatment.price) {
			setPrice(String(treatment.price))

			return
		}

		updateTreatment.mutate(
			{ id: treatment.id, price: next },
			{
				onSuccess: () => toast.success(`${treatment.name} is now ${kes(next)}`),
				onError: (error) => {
					setPrice(String(treatment.price))
					toast.error("Couldn't change the price", {
						description: errorMessage(error, "Please try again."),
					})
				},
			}
		)
	}

	const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
		if (event.key === "Enter") {
			event.currentTarget.blur()
		}

		if (event.key === "Escape") {
			setPrice(String(treatment.price))
			setEditing(false)
		}
	}

	if (editing) {
		return (
			<>
				{/* Price Start */}
				<input
					aria-label={`${treatment.name} price`}
					inputMode="decimal"
					autoFocus
					value={formatAmount(price)}
					onChange={(event) => setPrice(rawAmount(event.target.value))}
					onFocus={(event) => event.currentTarget.select()}
					onBlur={save}
					onKeyDown={onKeyDown}
					className="h-8 w-24 rounded-md border border-primary bg-background px-2 text-right text-sm font-semibold tabular-nums outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
				/>
				{/* Price End */}
			</>
		)
	}

	return (
		<button
			type="button"
			title="Change the price"
			disabled={updateTreatment.isPending}
			onClick={() => {
				setPrice(String(treatment.price))
				setEditing(true)
			}}
			className="h-8 whitespace-nowrap rounded-md border border-transparent px-2 text-sm font-semibold tabular-nums hover:border-border hover:bg-accent disabled:opacity-60">
			{kes(updateTreatment.isPending ? Number(price) : treatment.price)}
		</button>
	)
}
