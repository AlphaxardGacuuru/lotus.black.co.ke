import {
	CalendarClock,
	Check,
	Home,
	MapPin,
	Phone,
	UserRound,
	XCircle,
} from "lucide-react"
import ConfirmButton from "@/components/businesses/ConfirmButton"
import { kes } from "@/components/businesses/amounts"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { useInitials } from "@/hooks/use-initials"
import { durationText, startsAtText, timeRangeText } from "@/lib/booking-time"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import {
	PAYMENT_METHOD_LABELS,
	bookingTime,
	treatmentWhoAndWhen,
	type BookingStatus,
} from "@/queries/bookings"
import { errorMessage } from "@/queries/businesses"
import {
	useCancelBooking,
	usePublicBooking,
	type PublicBooking,
} from "@/queries/public"

const STEPS: { status: BookingStatus; label: string; detail: string }[] = [
	{
		status: "pending",
		label: "Booked",
		detail: "Waiting for the business to confirm",
	},
	{
		status: "confirmed",
		label: "Confirmed",
		detail: "See you then",
	},
	{
		status: "in_progress",
		label: "In progress",
		detail: "Relax and enjoy",
	},
	{
		status: "completed",
		label: "Completed",
		detail: "We hope you feel wonderful",
	},
]

/** "Wanjiru · 12:30 pm" under a status that's been reached. */
function StepBy({
	step,
}: {
	step: NonNullable<PublicBooking["steps"]>[BookingStatus]
}) {
	if (!step) {
		return null
	}

	return (
		<p className="flex items-center gap-1 text-xs text-muted-foreground">
			<UserRound className="size-3" />
			{step.by ?? "Not recorded"} · {bookingTime(step.at)}
		</p>
	)
}

/** Why a booking ended without the treatment, and who ended it. */
function Ended({ booking }: { booking: PublicBooking }) {
	const cancelled = booking.status === "cancelled"
	const byCustomer = cancelled && booking.cancelledByCustomer

	return (
		<div className="flex items-start gap-3">
			<XCircle className="size-6 shrink-0 text-destructive" />
			<div>
				<p className="font-semibold">
					{cancelled ? "Booking cancelled" : "Marked as missed"}
				</p>
				<p className="text-sm text-muted-foreground">
					{byCustomer
						? "You cancelled this booking."
						: cancelled
							? `${booking.business.name} cancelled this booking. Call them if you have questions.`
							: `${booking.business.name} marked you as not coming. Call them to book again.`}
				</p>
				<StepBy
					step={cancelled ? booking.steps?.cancelled : booking.steps?.no_show}
				/>
			</div>
		</div>
	)
}

/** Where the customer follows their booking and can cancel it in time. */
export default function BookingTrackingPage({ id }: { id: string }) {
	const getInitials = useInitials()
	const { data: booking, isLoading, isError } = usePublicBooking(id)
	const cancelBooking = useCancelBooking(id)

	if (isError) {
		return (
			<Card>
				<CardContent className="py-12 text-center text-muted-foreground">
					We couldn't find this booking. Check the link you were sent.
				</CardContent>
			</Card>
		)
	}

	if (isLoading || !booking) {
		return (
			<div className="space-y-4">
				<Skeleton className="h-48 w-full rounded-xl" />
				<Skeleton className="h-40 w-full rounded-xl" />
			</div>
		)
	}

	const currentStep = STEPS.findIndex((step) => step.status === booking.status)
	const hasEnded = ["cancelled", "no_show"].includes(booking.status)
	const isOpen = ["pending", "confirmed"].includes(booking.status)
	const duration = booking.treatments.reduce(
		(total, treatment) => total + treatment.durationMinutes,
		0
	)

	const cancel = () =>
		cancelBooking.mutate(undefined, {
			onSuccess: (response) => toast.success(response.message),
			onError: (error) =>
				toast.error("Couldn't cancel", {
					description: errorMessage(error, "Please call the business."),
				}),
		})

	return (
		<>
			<Head title={`Booking ${booking.reference}`} />

			<div className="space-y-6">
				{/* When Start */}
				<div className="space-y-2">
					<p className="text-sm text-muted-foreground">
						{booking.business.name} · Booking {booking.reference}
					</p>
					<h1 className="text-2xl font-bold">
						{startsAtText(booking.startsAt)}
					</h1>
					<div className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
						<span className="flex items-center gap-1">
							<CalendarClock className="size-4" />
							{timeRangeText(booking.startsAt, booking.endsAt)} ·{" "}
							{durationText(duration)}
						</span>
						<span className="flex items-center gap-1">
							{booking.visitType === "home_visit" ? (
								<Home className="size-4" />
							) : (
								<MapPin className="size-4" />
							)}
							{booking.visitType === "home_visit"
								? `Home visit, ${booking.address}`
								: booking.business.location}
						</span>
					</div>
					{booking.specialists.length > 0 && (
						<div className="flex flex-wrap items-center gap-3 pt-1">
							{booking.specialists.map((specialist) => (
								<span
									key={specialist.name}
									className="flex items-center gap-2 text-sm">
									<Avatar className="size-7">
										<AvatarImage
											src={specialist.avatar ?? undefined}
											alt={specialist.name}
										/>
										<AvatarFallback className="text-xs">
											{getInitials(specialist.name)}
										</AvatarFallback>
									</Avatar>
									With {specialist.name}
								</span>
							))}
						</div>
					)}
				</div>
				{/* When End */}

				{/* Progress Start */}
				<Card>
					<CardContent>
						{hasEnded ? (
							<Ended booking={booking} />
						) : (
							<ol
								className="space-y-4"
								aria-label="Booking progress">
								{STEPS.map((step, index) => {
									const isDone =
										index < currentStep || booking.status === "completed"
									const isCurrent =
										index === currentStep && booking.status !== "completed"

									return (
										<li
											key={step.status}
											className="flex items-start gap-3"
											aria-current={isCurrent ? "step" : undefined}>
											<span
												className={cn(
													"flex size-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-semibold",
													isDone &&
														"border-primary bg-primary text-primary-foreground",
													isCurrent && "border-primary text-primary",
													!isDone &&
														!isCurrent &&
														"border-muted text-muted-foreground"
												)}>
												{isDone ? <Check className="size-4" /> : index + 1}
											</span>
											<div>
												<p
													className={cn(
														"font-medium",
														!isDone && !isCurrent && "text-muted-foreground"
													)}>
													{step.label}
												</p>
												{(isCurrent ||
													(booking.status === "completed" &&
														step.status === "completed")) && (
													<p className="text-sm text-muted-foreground">
														{step.detail}
													</p>
												)}
												<StepBy step={booking.steps?.[step.status]} />
											</div>
										</li>
									)
								})}
							</ol>
						)}
					</CardContent>
				</Card>
				{/* Progress End */}

				{/* Summary Start */}
				<Card>
					<CardHeader>
						<CardTitle>Your booking</CardTitle>
					</CardHeader>
					<CardContent className="space-y-3">
						<ul className="space-y-1 text-sm">
							{booking.treatments.map((treatment, index) => (
								<li
									key={`${treatment.name}-${index}`}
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
									<span className="tabular-nums">{kes(treatment.price)}</span>
								</li>
							))}
							{booking.homeVisitFee > 0 && (
								<li className="flex justify-between gap-2 text-muted-foreground">
									<span>Home visit</span>
									<span className="tabular-nums">
										{kes(booking.homeVisitFee)}
									</span>
								</li>
							)}
							{booking.serviceFee > 0 && (
								<li className="flex justify-between gap-2 text-muted-foreground">
									<span>Service fee</span>
									<span className="tabular-nums">
										{kes(booking.serviceFee)}
									</span>
								</li>
							)}
							<li className="flex justify-between gap-2 border-t pt-2 font-semibold">
								<span>Total</span>
								<span className="tabular-nums">{kes(booking.total)}</span>
							</li>
						</ul>
						<p className="text-sm text-muted-foreground">
							{booking.isPaid
								? "Paid. Thank you!"
								: `Pay ${PAYMENT_METHOD_LABELS[booking.paymentMethod] ?? booking.paymentMethod} after your treatment.`}
						</p>
						{booking.notes && (
							<p className="text-sm">
								<span className="text-muted-foreground">Notes:</span>{" "}
								{booking.notes}
							</p>
						)}
					</CardContent>
				</Card>
				{/* Summary End */}

				{/* Cancellation Start */}
				{isOpen && (
					<Card>
						<CardContent className="space-y-3">
							<p className="text-sm">
								{booking.canCancel
									? `You can cancel until ${startsAtText(booking.cancellableUntil)}.`
									: `It's too late to cancel here. Call ${booking.business.name} if you can't make it.`}
								{booking.business.cancellationPolicy && (
									<span className="text-muted-foreground">
										{" "}
										{booking.business.cancellationPolicy}
									</span>
								)}
							</p>
							{booking.canCancel && (
								<ConfirmButton
									title="Cancel this booking?"
									description={`${booking.business.name} will be told, and the time freed up for someone else.`}
									confirmText="Cancel booking"
									disabled={cancelBooking.isPending}
									onConfirm={cancel}>
									Cancel booking
								</ConfirmButton>
							)}
						</CardContent>
					</Card>
				)}
				{/* Cancellation End */}

				<div className="flex flex-wrap items-center justify-between gap-2">
					<a
						href={`tel:${booking.business.phone}`}
						className="inline-flex h-9 items-center gap-2 rounded-md border px-4 text-sm font-medium hover:bg-accent">
						<Phone className="size-4" />
						Call {booking.business.name}
					</a>
					<Link
						href={`/customer/businesses/${booking.business.id}`}
						variant="outline"
						text="Book again"
					/>
				</div>
			</div>
		</>
	)
}
