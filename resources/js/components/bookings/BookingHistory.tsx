import { useState } from "react"
import type { ColumnDef } from "@tanstack/react-table"
import { kes } from "@/components/businesses/amounts"
import BookingDetailsSheet from "@/components/bookings/BookingDetailsSheet"
import BookingStatusBadge from "@/components/bookings/BookingStatusBadge"
import { useDebouncedValue } from "@/components/super/use-debounced-value"
import { Card, CardContent } from "@/components/ui/card"
import { DataTable } from "@/components/ui/data-table"
import { Input } from "@/components/ui/input"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Skeleton } from "@/components/ui/skeleton"
import { startsAtText } from "@/lib/booking-time"
import {
	BOOKING_STATUSES,
	BOOKING_STATUS_LABELS,
	PAYMENT_METHOD_LABELS,
	bookingPlace,
	useBookings,
	type Booking,
} from "@/queries/bookings"

const ALL = "all"

/**
 * Every booking, latest first (a day's soonest first), searchable by
 * customer, address or number. Clicking one shows who did what to it.
 */
export default function BookingHistory({ businessId }: { businessId?: string }) {
	const [searchQuery, setSearchQuery] = useState("")
	const [status, setStatus] = useState(ALL)
	const [date, setDate] = useState("")
	const [page, setPage] = useState(1)
	const [perPage, setPerPage] = useState(20)
	const [openBooking, setOpenBooking] = useState<Booking | null>(null)

	const search = useDebouncedValue(searchQuery)

	const { data: bookings, isLoading } = useBookings({
		businessId,
		search,
		status: status === ALL ? undefined : status,
		date,
		page,
		perPage,
	})

	const columns: ColumnDef<Booking>[] = [
		{
			id: "reference",
			header: "Booking",
			cell: ({ row }) => (
				<button
					type="button"
					className="cursor-pointer text-left"
					onClick={() => setOpenBooking(row.original)}>
					<p className="font-medium text-primary hover:underline">
						{row.original.reference}
					</p>
					<p className="text-xs text-muted-foreground">
						{startsAtText(row.original.startsAt)}
					</p>
				</button>
			),
		},
		{
			id: "customer",
			header: "Customer",
			cell: ({ row }) => (
				<div>
					<p className="font-medium">{row.original.customerName}</p>
					<p className="text-xs text-muted-foreground">
						{bookingPlace(row.original)} · {row.original.customerPhone}
					</p>
				</div>
			),
		},
		{
			id: "treatments",
			header: "Services",
			cell: ({ row }) => (
				<div className="text-sm">
					<p>
						{row.original.treatments
							.map((treatment) => treatment.name)
							.join(", ")}
					</p>
					{row.original.specialists && row.original.specialists.length > 0 && (
						<p className="text-xs text-muted-foreground">
							With{" "}
							{row.original.specialists
								.map((specialist) => specialist.name)
								.join(" and ")}
						</p>
					)}
				</div>
			),
		},
		{
			id: "total",
			header: "Total",
			cell: ({ row }) => (
				<div className="whitespace-nowrap">
					<p className="tabular-nums">{kes(row.original.total)}</p>
					<p className="text-xs text-muted-foreground">
						{PAYMENT_METHOD_LABELS[row.original.paymentMethod]}
						{row.original.isPaid ? " · Paid" : " · Not paid"}
					</p>
				</div>
			),
		},
		{
			id: "status",
			header: "Status",
			cell: ({ row }) => <BookingStatusBadge status={row.original.status} />,
		},
	]

	return (
		<Card className="overflow-hidden">
			<CardContent className="space-y-4">
				{/* Filters Start */}
				<div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
					{/* Search Start */}
					<Input
						type="search"
						label="Search (customer, address or #)"
						value={searchQuery}
						onChange={(event) => {
							setSearchQuery(event.target.value)
							setPage(1)
						}}
					/>
					{/* Search End */}
					{/* Status Start */}
					<SelectField
						label="Status"
						value={status}
						onValueChange={(value) => {
							setStatus(value)
							setPage(1)
						}}>
						<SelectItem value={ALL}>All statuses</SelectItem>
						{BOOKING_STATUSES.map((option) => (
							<SelectItem
								key={option}
								value={option}>
								{BOOKING_STATUS_LABELS[option]}
							</SelectItem>
						))}
					</SelectField>
					{/* Status End */}
					{/* Date Start */}
					<Input
						type="date"
						label="Day"
						value={date}
						onChange={(event) => {
							setDate(event.target.value)
							setPage(1)
						}}
					/>
					{/* Date End */}
				</div>
				{/* Filters End */}

				{/* Scrolls sideways on small screens */}
				<div className="w-0 min-w-full">
					{isLoading ? (
						<div className="space-y-2">
							{Array.from({ length: 5 }).map((_, index) => (
								<Skeleton
									key={index}
									className="h-10 w-full"
								/>
							))}
						</div>
					) : (
						<DataTable
							columns={columns}
							data={bookings?.data ?? []}
							emptyMessage="No bookings match."
							onShow={setOpenBooking}
							pagination={{
								currentPage: bookings?.meta.current_page ?? 1,
								lastPage: bookings?.meta.last_page ?? 1,
								total: bookings?.meta.total ?? 0,
								pageSize: perPage,
								onPageChange: setPage,
								onPageSizeChange: (size) => {
									setPerPage(size)
									setPage(1)
								},
							}}
						/>
					)}
				</div>
			</CardContent>

			<BookingDetailsSheet
				booking={openBooking}
				onOpenChange={(open) => !open && setOpenBooking(null)}
			/>
		</Card>
	)
}
