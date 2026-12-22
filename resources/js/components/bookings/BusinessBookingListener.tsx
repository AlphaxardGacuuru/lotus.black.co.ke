import { useEcho } from "@laravel/echo-react"

type BookingCreatedPayload = {
	id: string
	reference: string
	customerName: string
	visitType: "on_site" | "home_visit"
	address: string | null
	startsAt: string
	total: number
}

/** Listens on one business's private channel (one per business, since hooks
 *  can't be called in a loop). */
export default function BusinessBookingListener({
	businessId,
	onCreated,
	onUpdated,
}: {
	businessId: string
	onCreated: (payload: BookingCreatedPayload) => void
	onUpdated: () => void
}) {
	useEcho<BookingCreatedPayload>(
		`business.${businessId}`,
		".booking.created",
		onCreated,
		[onCreated]
	)

	useEcho(`business.${businessId}`, ".booking.updated", onUpdated, [onUpdated])

	return null
}
