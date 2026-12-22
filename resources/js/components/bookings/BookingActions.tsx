import ConfirmButton from "@/components/businesses/ConfirmButton"
import { Button } from "@/components/ui/button"
import { Spinner } from "@/components/ui/spinner"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import { errorMessage } from "@/queries/businesses"
import {
	bookingActionLabel,
	useUpdateBooking,
	type Booking,
	type BookingStatus,
} from "@/queries/bookings"

/** Clicks on the actions (and their dialogs) don't reach a card they sit on. */
const keepClickInside = (event: { stopPropagation: () => void }) =>
	event.stopPropagation()

/**
 * The next steps for a booking: confirm, start, complete, and (after asking)
 * cancel or mark a no-show.
 */
export default function BookingActions({
	booking,
	className,
}: {
	booking: Booking
	className?: string
}) {
	const updateBooking = useUpdateBooking()

	const moveTo = (status: BookingStatus) =>
		updateBooking.mutate(
			{ id: booking.id, status },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) =>
					toast.error(`Couldn't update ${booking.reference}`, {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	const forward = booking.nextStatuses.filter(
		(status) => status !== "cancelled" && status !== "no_show"
	)
	const canCancel = booking.nextStatuses.includes("cancelled")
	const canMarkNoShow = booking.nextStatuses.includes("no_show")

	if (forward.length === 0 && !canCancel && !canMarkNoShow) {
		return null
	}

	return (
		// The dialogs render in a portal but their clicks still bubble
		// through here in React, so stop them here too.
		<div
			className={cn("flex flex-wrap gap-2", className)}
			onClick={keepClickInside}
			onKeyDown={keepClickInside}>
			{canCancel && (
				<ConfirmButton
					title={`Cancel ${booking.reference}?`}
					description={`${booking.customerName} is told it's cancelled. Call them on ${booking.customerPhone} to explain.`}
					confirmText="Cancel booking"
					variant="secondary"
					size="default"
					disabled={updateBooking.isPending}
					onConfirm={() => moveTo("cancelled")}>
					Cancel
				</ConfirmButton>
			)}
			{canMarkNoShow && (
				<ConfirmButton
					title={`Mark ${booking.reference} a no-show?`}
					description={`${booking.customerName} didn't come. The booking is closed and they're told.`}
					confirmText="Mark no-show"
					variant="secondary"
					size="default"
					disabled={updateBooking.isPending}
					onConfirm={() => moveTo("no_show")}>
					No-show
				</ConfirmButton>
			)}
			{forward.map((status) => (
				<Button
					key={status}
					className="flex-1"
					disabled={updateBooking.isPending}
					onClick={() => moveTo(status)}>
					{bookingActionLabel(status)}
					{updateBooking.isPending && <Spinner />}
				</Button>
			))}
		</div>
	)
}
