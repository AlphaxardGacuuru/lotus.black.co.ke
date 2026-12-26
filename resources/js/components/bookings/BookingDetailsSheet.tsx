import {
	Ban,
	Banknote,
	CalendarCheck,
	CalendarPlus,
	CircleCheck,
	Play,
	UserRound,
	UserX,
	type LucideIcon,
} from "lucide-react"
import { kes } from "@/components/businesses/amounts"
import BookingActions from "@/components/bookings/BookingActions"
import BookingStatusBadge from "@/components/bookings/BookingStatusBadge"
import {
	Sheet,
	SheetContent,
	SheetDescription,
	SheetHeader,
	SheetTitle,
} from "@/components/ui/sheet"
import { durationText, startsAtText, timeRangeText } from "@/lib/booking-time"
import {
	PAYMENT_METHOD_LABELS,
	bookingPlace,
	bookingStepLabel,
	bookingTime,
	handlingLabel,
	treatmentWhoAndWhen,
	type Booking,
	type BookingStep,
} from "@/queries/bookings"

const STEP_ICONS: Record<BookingStep["step"], LucideIcon> = {
	booked: CalendarPlus,
	confirmed: CalendarCheck,
	started: Play,
	completed: CircleCheck,
	cancelled: Ban,
	no_show: UserX,
	paid: Banknote,
}

/** "Jane (customer)", "John", or "Not recorded" for a deleted account. */
function stepBy(step: BookingStep): string {
	if (!step.by) {
		return "Not recorded"
	}

	return step.byCustomer ? `${step.by} (customer)` : step.by
}

/**
 * One booking in full: when, where and with whom, the treatments, the next
 * steps, and who booked, confirmed, started, completed and marked it paid.
 */
export default function BookingDetailsSheet({
	booking,
	onOpenChange,
}: {
	booking: Booking | null
	onOpenChange: (open: boolean) => void
}) {
	return (
		<Sheet
			open={booking !== null}
			onOpenChange={onOpenChange}>
			<SheetContent className="w-full overflow-y-auto sm:max-w-md">
				{booking && (
					<>
						<SheetHeader className="pr-10">
							<div className="flex items-center gap-2">
								<SheetTitle className="text-lg">
									{startsAtText(booking.startsAt)}
								</SheetTitle>
								<BookingStatusBadge status={booking.status} />
							</div>
							<SheetDescription>
								{booking.reference} ·{" "}
								{timeRangeText(booking.startsAt, booking.endsAt)} ·{" "}
								{durationText(booking.durationMinutes)}
								{booking.businessName && ` · ${booking.businessName}`}
							</SheetDescription>
							<p className="flex items-center gap-1 text-sm font-medium">
								<UserRound className="size-4 shrink-0 text-primary" />
								{handlingLabel(booking)}
							</p>
						</SheetHeader>

						<div className="space-y-6 px-4 pb-6">
							<BookingActions booking={booking} />

							<section className="space-y-1 text-sm">
								<p className="font-medium">{booking.customerName}</p>
								<p className="text-muted-foreground">
									{bookingPlace(booking)} ·{" "}
									<a
										href={`tel:${booking.customerPhone}`}
										className="text-primary hover:underline">
										{booking.customerPhone}
									</a>
								</p>
								{booking.specialists && booking.specialists.length > 0 && (
									<p className="text-muted-foreground">
										With{" "}
										{booking.specialists
											.map((specialist) => specialist.name)
											.join(" and ")}
									</p>
								)}
								{booking.notes && (
									<p className="text-muted-foreground">“{booking.notes}”</p>
								)}
							</section>

							<section className="space-y-1 rounded-lg bg-muted/50 p-3 text-sm">
								{booking.treatments.map((treatment) => (
									<p
										key={treatment.id ?? treatment.name}
										className="flex justify-between gap-2">
										<span>
											{treatment.name}{" "}
											<span className="text-muted-foreground">
												({durationText(treatment.durationMinutes)})
											</span>
											{treatmentWhoAndWhen(treatment) && (
												<span className="block text-xs text-muted-foreground">
													{treatmentWhoAndWhen(treatment)}
												</span>
											)}
										</span>
										<span className="tabular-nums text-muted-foreground">
											{kes(treatment.price)}
										</span>
									</p>
								))}
								{booking.homeVisitFee > 0 && (
									<p className="flex justify-between gap-2 text-muted-foreground">
										<span>Home visit</span>
										<span className="tabular-nums">
											{kes(booking.homeVisitFee)}
										</span>
									</p>
								)}
								<p className="flex justify-between gap-2 border-t pt-2 font-semibold">
									<span>
										Total ·{" "}
										{PAYMENT_METHOD_LABELS[booking.paymentMethod] ??
											booking.paymentMethod}
										{booking.isPaid ? ", paid" : ", not paid"}
									</span>
									<span className="tabular-nums">{kes(booking.total)}</span>
								</p>
							</section>

							<section className="space-y-3">
								<h3 className="text-sm font-semibold">Activity</h3>
								<ol className="relative space-y-4 border-l pl-5">
									{booking.steps?.map((step) => {
										const Icon = STEP_ICONS[step.step]

										return (
											<li
												key={step.step}
												className="relative">
												<span className="absolute top-0.5 -left-[1.95rem] flex size-5 items-center justify-center rounded-full border bg-background">
													<Icon className="size-3 text-primary" />
												</span>
												<p className="text-sm font-medium">
													{bookingStepLabel(step)}
												</p>
												<p className="flex items-center gap-1 text-xs text-muted-foreground">
													<UserRound className="size-3" />
													{stepBy(step)} · {bookingTime(step.at)}
												</p>
											</li>
										)
									})}
								</ol>
							</section>
						</div>
					</>
				)}
			</SheetContent>
		</Sheet>
	)
}
