import { useCallback, useState } from "react"
import { useQueryClient } from "@tanstack/react-query"
import { CalendarX2, ChevronLeft, ChevronRight, Home } from "lucide-react"
import BusinessBookingListener from "@/components/bookings/BusinessBookingListener"
import BookingCard from "@/components/bookings/BookingCard"
import BookingDetailsSheet from "@/components/bookings/BookingDetailsSheet"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Skeleton } from "@/components/ui/skeleton"
import { useInitials } from "@/hooks/use-initials"
import {
	TIME_ZONE,
	addDays,
	dayParts,
	nairobiDate,
	startsAtText,
	timeRangeText,
} from "@/lib/booking-time"
import { playChime } from "@/lib/chime"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import { useBusinessOptions, useSpecialists } from "@/queries/businesses"
import {
	bookingPlace,
	useBookings,
	type Booking,
	type BookingStatus,
} from "@/queries/bookings"

/** Pixels per minute on the day grid: an hour is 64px. */
const PX_PER_MINUTE = 64 / 60

/** The grid's hours at least, widened to fit any booking outside them. */
const DAY_STARTS = 8
const DAY_ENDS = 20

/** Done bookings stay on the grid, faded; cancelled ones and no-shows leave it. */
const OFF_GRID: BookingStatus[] = ["cancelled", "no_show"]

const BLOCK_CLASSES: Record<BookingStatus, string> = {
	pending: "border-amber-500 bg-amber-500/15",
	confirmed: "border-primary bg-primary/15",
	in_progress: "border-violet-500 bg-violet-500/15",
	completed: "border-emerald-500 bg-emerald-500/10 opacity-70",
	cancelled: "",
	no_show: "",
}

/** Minutes since midnight in Nairobi. */
function minuteOfDay(at: string): number {
	const [hours, minutes] = new Date(at)
		.toLocaleTimeString("en-GB", {
			hour: "2-digit",
			minute: "2-digit",
			hour12: false,
			timeZone: TIME_ZONE,
		})
		.split(":")
		.map(Number)

	return hours * 60 + minutes
}

type Column = {
	/** The specialist's user id, or "unassigned". */
	id: string
	name: string
	avatar: string | null
}

/** Where a booking sits in a specialist's column: the treatments they do in it. */
type Block = {
	booking: Booking
	startsAt: string
	endsAt: string
	/** The treatments' names. */
	treatments: string[]
}

const UNASSIGNED: Column = {
	id: "unassigned",
	name: "Unassigned",
	avatar: null,
}

/**
 * A day of bookings: those waiting to be confirmed (any day) along the top,
 * then the day's bookings on a time grid with a column per specialist. New
 * bookings arrive over the business's channel with a chime; the lists also
 * refresh every 30 seconds in case the connection drops. Clicking a booking
 * opens it with its next steps.
 */
export default function BookingBoard({ businessId }: { businessId?: string }) {
	const queryClient = useQueryClient()
	const getInitials = useInitials()
	const { data: businesses = [] } = useBusinessOptions()
	const { data: specialists = [] } = useSpecialists(businessId)
	const [date, setDate] = useState(() => nairobiDate())
	const [openBookingId, setOpenBookingId] = useState<string | null>(null)

	const { data: day, isLoading } = useBookings(
		{ businessId, date, perPage: 200 },
		{ refetchInterval: 30 * 1000 }
	)
	const { data: pending } = useBookings(
		{ businessId, status: "pending", perPage: 50 },
		{ refetchInterval: 30 * 1000 }
	)

	const dayBookings = day?.data ?? []
	const toConfirm = [...(pending?.data ?? [])].reverse()
	const onGrid = dayBookings.filter(
		(booking) => !OFF_GRID.includes(booking.status)
	)

	// Looked up each render so the sheet follows the booking as it moves.
	const openBooking =
		[...dayBookings, ...toConfirm].find(
			(booking) => booking.id === openBookingId
		) ?? null

	// Every specialist, then anyone booked who isn't one any more.
	const columns: Column[] = [
		...specialists.map((specialist) => ({
			id: specialist.userId,
			name: specialist.name,
			avatar: specialist.avatar,
		})),
		...onGrid
			.flatMap((booking) => booking.specialists ?? [])
			.filter(
				(specialist, index, all) =>
					specialist.userId &&
					!specialists.some((known) => known.userId === specialist.userId) &&
					all.findIndex((other) => other.userId === specialist.userId) === index
			)
			.map((specialist) => ({
				id: specialist.userId as string,
				name: specialist.name,
				avatar: specialist.avatar,
			})),
		...(onGrid.some((booking) => !booking.specialists?.length)
			? [UNASSIGNED]
			: []),
	]

	// A column's part of each booking: the runs of treatments its specialist
	// does, or the whole booking when it doesn't say who does what.
	const columnBlocks = (column: Column): Block[] =>
		onGrid
			.filter((booking) =>
				column.id === UNASSIGNED.id
					? !booking.specialists?.length
					: booking.specialists?.some(
							(specialist) => specialist.userId === column.id
						)
			)
			.flatMap((booking) => {
				const theirs = booking.treatments.filter(
					(treatment) =>
						treatment.startsAt &&
						treatment.endsAt &&
						treatment.specialists?.some(
							(specialist) => specialist.userId === column.id
						)
				)

				if (theirs.length === 0) {
					return [
						{
							booking,
							startsAt: booking.startsAt,
							endsAt: booking.endsAt,
							treatments: booking.treatments.map((treatment) => treatment.name),
						},
					]
				}

				return theirs.reduce<Block[]>((blocks, treatment) => {
					const last = blocks.at(-1)

					// Straight on from their last treatment: one block.
					if (last && last.endsAt === treatment.startsAt) {
						last.endsAt = treatment.endsAt as string
						last.treatments.push(treatment.name)

						return blocks
					}

					return [
						...blocks,
						{
							booking,
							startsAt: treatment.startsAt as string,
							endsAt: treatment.endsAt as string,
							treatments: [treatment.name],
						},
					]
				}, [])
			})

	const gridStarts = Math.min(
		DAY_STARTS * 60,
		...onGrid.map(
			(booking) => Math.floor(minuteOfDay(booking.startsAt) / 60) * 60
		)
	)
	const gridEnds = Math.max(
		DAY_ENDS * 60,
		...onGrid.map((booking) =>
			nairobiDate(booking.endsAt) === date
				? Math.ceil(minuteOfDay(booking.endsAt) / 60) * 60
				: 24 * 60
		)
	)
	const hours = Array.from(
		{ length: (gridEnds - gridStarts) / 60 },
		(_, index) => gridStarts / 60 + index
	)

	const refresh = useCallback(() => {
		queryClient.invalidateQueries({ queryKey: ["bookings"] })
		queryClient.invalidateQueries({ queryKey: ["dashboard"] })
	}, [queryClient])

	const onCreated = useCallback(
		(booking: {
			reference: string
			customerName: string
			startsAt: string
			visitType: "on_site" | "home_visit"
			address: string | null
		}) => {
			playChime()
			toast.success(`New booking ${booking.reference}`, {
				description: `${booking.customerName}, ${startsAtText(booking.startsAt)}, ${bookingPlace(booking).toLowerCase()}`,
			})
			refresh()
		},
		[refresh]
	)

	const listenTo = businessId ? businesses.filter((business) => business.id === businessId) : businesses
	const today = nairobiDate()

	return (
		<>
			{listenTo.map((business) => (
				<BusinessBookingListener
					key={business.id}
					businessId={business.id}
					onCreated={onCreated}
					onUpdated={refresh}
				/>
			))}

			<div className="space-y-6">
				{/* To Confirm Start */}
				{toConfirm.length > 0 && (
					<section className="space-y-3">
						<h2 className="flex items-center gap-2 text-sm font-semibold">
							To confirm
							<span className="rounded-full bg-amber-500/15 px-2 py-0.5 text-xs tabular-nums text-amber-700 dark:text-amber-400">
								{toConfirm.length}
							</span>
						</h2>
						<div className="-mx-1 flex gap-3 overflow-x-auto px-1 pb-2">
							{toConfirm.map((booking) => (
								<div
									key={booking.id}
									className="w-72 shrink-0">
									<BookingCard
										booking={booking}
										showBusiness={!businessId && businesses.length > 1}
										onOpen={(booking: Booking) => setOpenBookingId(booking.id)}
									/>
								</div>
							))}
						</div>
					</section>
				)}
				{/* To Confirm End */}

				{/* Day Start */}
				<section className="space-y-3">
					<div className="flex flex-wrap items-end gap-2">
						<Button
							variant="secondary"
							size="icon"
							aria-label="Previous day"
							onClick={() => setDate(addDays(date, -1))}>
							<ChevronLeft className="size-4" />
						</Button>
						<Button
							variant="secondary"
							size="icon"
							aria-label="Next day"
							onClick={() => setDate(addDays(date, 1))}>
							<ChevronRight className="size-4" />
						</Button>
						<Button
							variant={date === today ? "default" : "secondary"}
							onClick={() => setDate(today)}>
							Today
						</Button>
						<div className="w-44">
							{/* Date Start */}
							<Input
								type="date"
								label="Day"
								value={date}
								onChange={(event) =>
									event.target.value && setDate(event.target.value)
								}
							/>
							{/* Date End */}
						</div>
						<p className="ml-auto text-sm text-muted-foreground">
							{dayParts(date).weekday} {dayParts(date).day} · {onGrid.length}{" "}
							{onGrid.length === 1 ? "booking" : "bookings"}
						</p>
					</div>

					{isLoading ? (
						<Skeleton className="h-[32rem] rounded-xl" />
					) : columns.length === 0 ? (
						<Card>
							<CardContent className="flex flex-col items-center gap-2 py-12 text-center text-sm text-muted-foreground">
								<CalendarX2 className="size-6" />
								No specialists yet. Mark staff as specialists in Staff so
								customers can book them.
							</CardContent>
						</Card>
					) : (
						<Card className="overflow-hidden py-0">
							{/* Scrolls sideways when there are more specialists than fit. */}
							<div className="overflow-x-auto">
								<div
									className="grid min-w-full"
									style={{
										gridTemplateColumns: `3.5rem repeat(${columns.length}, minmax(10rem, 1fr))`,
									}}>
									{/* Column heads */}
									<div className="sticky left-0 z-20 border-b bg-card" />
									{columns.map((column) => (
										<div
											key={column.id}
											className="flex items-center gap-2 border-b border-l px-3 py-2 text-sm font-medium">
											<Avatar className="size-6">
												<AvatarImage
													src={column.avatar ?? undefined}
													alt={column.name}
												/>
												<AvatarFallback className="text-[0.6rem]">
													{getInitials(column.name)}
												</AvatarFallback>
											</Avatar>
											<span className="truncate">{column.name}</span>
										</div>
									))}

									{/* Hours */}
									<div className="sticky left-0 z-10 bg-card">
										{hours.map((hour) => (
											<div
												key={hour}
												className="border-b pr-2 text-right text-xs text-muted-foreground tabular-nums"
												style={{ height: 60 * PX_PER_MINUTE }}>
												{String(hour % 24).padStart(2, "0")}:00
											</div>
										))}
									</div>

									{columns.map((column) => (
										<div
											key={column.id}
											className="relative border-l"
											style={{
												height: (gridEnds - gridStarts) * PX_PER_MINUTE,
											}}>
											{hours.map((hour) => (
												<div
													key={hour}
													className="border-b border-dashed"
													style={{ height: 60 * PX_PER_MINUTE }}
												/>
											))}
											{columnBlocks(column).map(({ booking, ...block }) => {
												const starts = minuteOfDay(block.startsAt)
												const ends =
													nairobiDate(block.endsAt) === date
														? minuteOfDay(block.endsAt)
														: 24 * 60

												return (
													<button
														key={`${booking.id}-${block.startsAt}`}
														type="button"
														onClick={() => setOpenBookingId(booking.id)}
														className={cn(
															"absolute inset-x-1 cursor-pointer overflow-hidden rounded-md border-l-4 px-2 py-1 text-left text-xs transition-shadow hover:shadow-md",
															BLOCK_CLASSES[booking.status]
														)}
														style={{
															top: (starts - gridStarts) * PX_PER_MINUTE,
															height: Math.max(
																24,
																(ends - starts) * PX_PER_MINUTE - 2
															),
														}}>
														<p className="font-semibold tabular-nums">
															{timeRangeText(block.startsAt, block.endsAt)}
														</p>
														<p className="truncate font-medium">
															{booking.customerName}
														</p>
														<p className="truncate text-muted-foreground">
															{block.treatments.join(", ")}
														</p>
														{booking.visitType === "home_visit" && (
															<p className="flex items-center gap-1 truncate text-muted-foreground">
																<Home className="size-3 shrink-0" />
																{booking.address}
															</p>
														)}
													</button>
												)
											})}
										</div>
									))}
								</div>
							</div>
						</Card>
					)}

					{/* Off Grid Start */}
					{dayBookings.length > onGrid.length && (
						<p className="text-sm text-muted-foreground">
							Not shown:{" "}
							{dayBookings
								.filter((booking) => OFF_GRID.includes(booking.status))
								.map((booking) => (
									<button
										key={booking.id}
										type="button"
										className="mr-2 cursor-pointer text-primary hover:underline"
										onClick={() => setOpenBookingId(booking.id)}>
										{booking.reference} (
										{booking.status === "cancelled" ? "cancelled" : "no-show"})
									</button>
								))}
						</p>
					)}
					{/* Off Grid End */}
				</section>
				{/* Day End */}
			</div>

			<BookingDetailsSheet
				booking={openBooking}
				onOpenChange={(open) => !open && setOpenBookingId(null)}
			/>
		</>
	)
}
