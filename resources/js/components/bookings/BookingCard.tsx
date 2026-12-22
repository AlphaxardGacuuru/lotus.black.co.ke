import {
	CalendarClock,
	Home,
	MessageSquare,
	Phone,
	Sparkles,
	UserRound,
} from "lucide-react"
import { kes } from "@/components/businesses/amounts"
import BookingActions from "@/components/bookings/BookingActions"
import BookingStatusBadge from "@/components/bookings/BookingStatusBadge"
import { Badge } from "@/components/ui/badge"
import { Card, CardContent } from "@/components/ui/card"
import { durationText, startsAtText } from "@/lib/booking-time"
import toast from "@/lib/toast"
import { errorMessage } from "@/queries/businesses"
import {
	PAYMENT_METHOD_LABELS,
	bookingPlace,
	handlingLabel,
	useUpdateBooking,
	type Booking,
} from "@/queries/bookings"

/** Clicks on the card's own controls don't open it. */
const keepClickInside = (event: { stopPropagation: () => void }) =>
	event.stopPropagation()

/**
 * One booking as a card: when, who, where, what, with whom, and the next
 * step. Clicking it opens the booking with everything done to it.
 */
export default function BookingCard({
	booking,
	showBusiness = false,
	onOpen,
}: {
	booking: Booking
	showBusiness?: boolean
	onOpen?: (booking: Booking) => void
}) {
	const updateBooking = useUpdateBooking()

	const togglePaid = () =>
		updateBooking.mutate(
			{ id: booking.id, paid: !booking.isPaid },
			{
				onSuccess: (response) => toast.success(response.message),
				onError: (error) =>
					toast.error(`Couldn't update ${booking.reference}`, {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)

	return (
		<Card
			className="cursor-pointer gap-0 overflow-hidden py-0 transition-colors hover:border-primary/40"
			role="button"
			tabIndex={0}
			aria-label={`Open ${booking.reference}`}
			onClick={() => onOpen?.(booking)}
			onKeyDown={(event) => {
				if (
					event.target === event.currentTarget &&
					(event.key === "Enter" || event.key === " ")
				) {
					event.preventDefault()
					onOpen?.(booking)
				}
			}}>
			<CardContent className="space-y-3 p-4">
				<div className="flex items-start justify-between gap-2">
					<div>
						<p className="flex items-center gap-1 font-semibold">
							<CalendarClock className="size-4 text-primary" />
							{startsAtText(booking.startsAt)}
						</p>
						<p className="text-xs text-muted-foreground">
							{booking.reference} · {durationText(booking.durationMinutes)}
							{showBusiness && booking.businessName && ` · ${booking.businessName}`}
						</p>
					</div>
					<BookingStatusBadge status={booking.status} />
				</div>

				<div className="space-y-1 text-sm">
					<p className="font-medium">{booking.customerName}</p>
					<p className="flex items-center gap-1 text-muted-foreground">
						{booking.visitType === "home_visit" ? (
							<Home className="size-3.5" />
						) : (
							<Sparkles className="size-3.5" />
						)}
						{bookingPlace(booking)}
					</p>
					<a
						href={`tel:${booking.customerPhone}`}
						onClick={keepClickInside}
						className="flex w-fit items-center gap-1 text-primary hover:underline">
						<Phone className="size-3.5" />
						{booking.customerPhone}
					</a>
				</div>

				<ul className="space-y-1 rounded-lg bg-muted/50 p-3 text-sm">
					{booking.treatments.map((treatment) => (
						<li
							key={treatment.id ?? treatment.name}
							className="flex justify-between gap-2">
							<span>{treatment.name}</span>
							<span className="tabular-nums text-muted-foreground">
								{durationText(treatment.durationMinutes)}
							</span>
						</li>
					))}
					{booking.specialists && booking.specialists.length > 0 && (
						<li className="flex items-center gap-1 border-t pt-1 text-muted-foreground">
							<UserRound className="size-3.5" />
							With{" "}
							{booking.specialists
								.map((specialist) => specialist.name)
								.join(" and ")}
						</li>
					)}
				</ul>

				{booking.notes && (
					<p className="flex gap-1 rounded-lg border border-amber-500/30 bg-amber-500/5 p-2 text-sm">
						<MessageSquare className="mt-0.5 size-3.5 shrink-0 text-amber-600" />
						{booking.notes}
					</p>
				)}

				<div className="flex items-center justify-between gap-2">
					<p className="font-semibold tabular-nums">{kes(booking.total)}</p>
					<button
						type="button"
						onClick={(event) => {
							keepClickInside(event)
							togglePaid()
						}}
						disabled={updateBooking.isPending}
						title={booking.isPaid ? "Mark not paid" : "Mark paid"}>
						<Badge variant={booking.isPaid ? "default" : "outline"}>
							{PAYMENT_METHOD_LABELS[booking.paymentMethod] ??
								booking.paymentMethod}
							{booking.isPaid ? " · Paid" : " · Not paid"}
						</Badge>
					</button>
				</div>

				{booking.steps && (
					<p className="flex items-center gap-1 text-xs text-muted-foreground">
						<UserRound className="size-3 shrink-0" />
						{handlingLabel(booking)}
					</p>
				)}

				<BookingActions booking={booking} />
			</CardContent>
		</Card>
	)
}
