import { ChevronRight } from "lucide-react"
import { kes } from "@/components/businesses/amounts"
import BookingStatusBadge from "@/components/bookings/BookingStatusBadge"
import { Link } from "@/components/ui/link"
import { startsAtText } from "@/lib/booking-time"
import { bookingPlace, type Booking } from "@/queries/bookings"

/** One of the customer's bookings, linking to its page. */
export default function CustomerBookingRow({ booking }: { booking: Booking }) {
	return (
		<Link
			variant="unstyled"
			href={`/customer/bookings/${booking.id}`}
			className="flex items-center gap-3 rounded-lg px-2 py-2.5 normal-case transition-colors hover:bg-muted/50">
			<div className="min-w-0 flex-1 space-y-0.5">
				<div className="flex items-baseline justify-between gap-3">
					<p className="truncate font-medium">
						{startsAtText(booking.startsAt)}
					</p>
					<span className="shrink-0 text-sm font-semibold tabular-nums">
						{kes(booking.total)}
					</span>
				</div>
				<p className="truncate text-sm">
					{booking.treatments.map((treatment) => treatment.name).join(", ")}
				</p>
				<p className="truncate text-sm text-muted-foreground">
					{booking.businessName} · {bookingPlace(booking)}
				</p>
				<div className="flex items-center justify-between gap-3">
					<p className="truncate text-xs text-muted-foreground">
						{booking.reference}
						{booking.specialists?.length
							? ` · With ${booking.specialists.map((specialist) => specialist.name.split(" ")[0]).join(" and ")}`
							: ""}
					</p>
					<BookingStatusBadge status={booking.status} />
				</div>
			</div>
			<ChevronRight className="size-4 shrink-0 text-muted-foreground" />
		</Link>
	)
}
