import {
	Fragment,
	useEffect,
	useEffectEvent,
	useMemo,
	useState,
	type FormEvent,
} from "react"
import { useQueryClient } from "@tanstack/react-query"
import { useNavigate } from "@tanstack/react-router"
import {
	ArrowLeft,
	CalendarCheck,
	Check,
	Clock,
	Flower2,
	Home,
	MapPin,
	Phone,
	Plus,
	Store,
	Users,
} from "lucide-react"
import GoogleIcon from "@/components/google-icon"
import { kes } from "@/components/businesses/amounts"
import LegalLinks from "@/components/legal/legal-links"
import TermsConsent from "@/components/legal/terms-consent"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Link } from "@/components/ui/link"
import { Skeleton } from "@/components/ui/skeleton"
import { Spinner } from "@/components/ui/spinner"
import { Textarea } from "@/components/ui/textarea"
import { ToggleGroup, ToggleGroupItem } from "@/components/ui/toggle-group"
import { useApp } from "@/contexts/AppContext"
import { useGoogleOneTap } from "@/hooks/use-google-one-tap"
import { useInitials } from "@/hooks/use-initials"
import {
	dayParts,
	durationText,
	nairobiDate,
	startsAtText,
	upcomingDates,
} from "@/lib/booking-time"
import { cn } from "@/lib/utils"
import {
	DAY_NAMES,
	DAYS,
	hoursText,
	type Day,
	type OpeningHours,
} from "@/lib/opening-hours"
import { Head } from "@/lib/spa"
import toast from "@/lib/toast"
import type { VisitType } from "@/queries/bookings"
import { useLastBooking } from "@/queries/customer"
import {
	errorMessage,
	fieldErrors,
	type FieldErrors,
} from "@/queries/businesses"
import {
	CUSTOMER_STORAGE_KEY,
	serviceFeeFor,
	useAvailability,
	useBook,
	usePublicBusiness,
	type PublicBusiness,
	type PublicSpecialist,
	type PublicTreatment,
	type SpecialistPicks,
} from "@/queries/public"
import { withReferral } from "@/queries/referrals"

/** What the booking form asks for; the name and email come from their Google account. */
type Customer = {
	customerPhone: string
	address: string
}

const EMPTY_CUSTOMER: Customer = {
	customerPhone: "",
	address: "",
}

/** "Any available" in a treatment's specialist picker. */
const ANY_SPECIALIST = "any"

/** The chosen option of a toggle takes the primary colour. */
const CHOSEN_TOGGLE =
	"data-[state=on]:bg-primary data-[state=on]:text-primary-foreground data-[state=on]:hover:bg-primary/90 data-[state=on]:hover:text-primary-foreground"

/** A row of separate choices (days, times, specialists), each its own rounded chip. */
const CHIP = "rounded-md! border-l! data-[variant=outline]:border-l! shadow-xs"

/** A specialist choice: a big photo over the first name, so customers can see who they're picking. */
const SPECIALIST_TILE = "h-auto w-20 flex-col gap-1.5 px-1 py-2.5 text-xs"

/** The weekday of a Y-m-d date, as opening hours are keyed. */
function weekdayOf(date: string): Day {
	return DAYS[(new Date(`${date}T12:00:00+03:00`).getUTCDay() + 6) % 7]
}

/** Today's hours in Nairobi, where the businesses are. */
function todaysHours(openingHours: OpeningHours) {
	return openingHours[weekdayOf(nairobiDate())]
}

/** The details from this browser's last booking, so regulars don't retype them. */
function storedCustomer(): Customer {
	try {
		const raw = window.localStorage.getItem(CUSTOMER_STORAGE_KEY)

		const stored = raw ? (JSON.parse(raw) as Partial<Customer>) : {}

		return {
			customerPhone: stored.customerPhone ?? "",
			address: stored.address ?? "",
		}
	} catch {
		return EMPTY_CUSTOMER
	}
}

function storeCustomer(customer: Customer): void {
	try {
		window.localStorage.setItem(CUSTOMER_STORAGE_KEY, JSON.stringify(customer))
	} catch {
		// Storage unavailable: they'll type their details next time.
	}
}

/** A booking waiting while its customer signs in with Google. */
type Draft = {
	treatmentIds: string[]
	customer: Customer
	notes: string
	visitType?: VisitType
	specialistIds?: SpecialistPicks
	date: string
	startsAt: string | null
	paymentMethod: string
	termsAccepted: boolean
}

const draftKey = (businessId: string) => `booking:${businessId}`

/** The booking this tab left for Google sign-in, when Google sent it back here. */
function resumedDraft(businessId: string): Draft | null {
	try {
		const raw = new URLSearchParams(window.location.search).has("checkout")
			? window.sessionStorage.getItem(draftKey(businessId))
			: null

		return raw ? (JSON.parse(raw) as Draft) : null
	} catch {
		return null
	}
}

function storeDraft(businessId: string, draft: Draft): void {
	try {
		window.sessionStorage.setItem(draftKey(businessId), JSON.stringify(draft))
	} catch {
		// Storage unavailable: they'll pick their treatments again after signing in.
	}
}

function clearDraft(businessId: string): void {
	try {
		window.sessionStorage.removeItem(draftKey(businessId))
	} catch {
		// Nothing was stored.
	}
}

/** The specialists who do the treatment: the ones linked to it, or everyone when none are. */
function specialistsFor(
	treatment: PublicTreatment,
	specialists: PublicSpecialist[]
): PublicSpecialist[] {
	return treatment.specialistIds.length === 0
		? specialists
		: specialists.filter((specialist) =>
				treatment.specialistIds.includes(specialist.id)
			)
}

/** Whether the business could be open on the date for this kind of visit. */
function mightBeOpen(
	business: PublicBusiness,
	date: string,
	visitType: VisitType
): boolean {
	return (
		visitType === "home_visit" ||
		!business.openingHours ||
		business.openingHours[weekdayOf(date)] !== null
	)
}

/** Free times by part of the day. */
function slotGroups(slots: { startsAt: string; time: string }[]) {
	return [
		{ name: "Morning", slots: slots.filter((slot) => slot.time < "12:00") },
		{
			name: "Afternoon",
			slots: slots.filter(
				(slot) => slot.time >= "12:00" && slot.time < "17:00"
			),
		},
		{ name: "Evening", slots: slots.filter((slot) => slot.time >= "17:00") },
	].filter((group) => group.slots.length > 0)
}

function TreatmentRow({
	treatment,
	chosen,
	disabled,
	onToggle,
}: {
	treatment: PublicTreatment
	chosen: boolean
	disabled: boolean
	onToggle: () => void
}) {
	return (
		<div
			className={cn("flex items-center gap-3 p-4", chosen && "bg-primary/5")}>
			{treatment.image ? (
				<img
					src={treatment.image}
					alt={treatment.name}
					loading="lazy"
					className="size-20 shrink-0 rounded-lg object-cover"
				/>
			) : (
				<span className="flex size-20 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
					<Flower2 className="size-7" />
				</span>
			)}
			<div className="min-w-0 flex-1">
				<p className="font-medium">{treatment.name}</p>
				{treatment.description && (
					<p className="text-sm text-muted-foreground">
						{treatment.description}
					</p>
				)}
				<p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
					<span className="font-semibold tabular-nums">
						{kes(treatment.price)}
					</span>
					<span className="flex items-center gap-1 text-muted-foreground">
						<Clock className="size-3.5" />
						{durationText(treatment.durationMinutes)}
					</span>
					{treatment.specialistsRequired > 1 && (
						<span className="flex items-center gap-1 text-muted-foreground">
							<Users className="size-3.5" />
							{treatment.specialistsRequired} specialists
						</span>
					)}
				</p>
			</div>
			<Button
				type="button"
				size="sm"
				variant={chosen ? "secondary" : "default"}
				disabled={disabled}
				aria-pressed={chosen}
				aria-label={
					chosen ? `Remove ${treatment.name}` : `Add ${treatment.name}`
				}
				onClick={onToggle}>
				{chosen ? <Check className="size-4" /> : <Plus className="size-4" />}
				{chosen ? "Added" : "Add"}
			</Button>
		</div>
	)
}

/**
 * A business's booking page: pick treatments, where, who does each (when the business
 * lets customers choose), a day and a free time, then book. Booking needs
 * an account: Google's One Tap offers one while the customer chooses, and
 * otherwise the book button signs them in with Google and brings them back
 * to finish.
 */
export default function BusinessTreatmentsPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const queryClient = useQueryClient()
	const getInitials = useInitials()
	const { auth } = useApp()
	const { data: business, isLoading, isError } = usePublicBusiness(id)
	const book = useBook(id)
	const { data: lastBooking } = useLastBooking(Boolean(auth))

	const [resumed] = useState(() => resumedDraft(id))
	const [treatmentIds, setTreatmentIds] = useState<string[]>(
		() => resumed?.treatmentIds ?? []
	)
	const [customer, setCustomer] = useState<Customer>(
		() => resumed?.customer ?? storedCustomer()
	)
	const [notes, setNotes] = useState(resumed?.notes ?? "")
	const [visitChoice, setVisitChoice] = useState<VisitType | null>(
		resumed?.visitType ?? null
	)
	const [pickChoice, setPickChoice] = useState<SpecialistPicks>(
		() => resumed?.specialistIds ?? {}
	)
	const [date, setDate] = useState(() => resumed?.date ?? nairobiDate())
	const [startsAt, setStartsAt] = useState<string | null>(
		resumed?.startsAt ?? null
	)
	const [paymentMethod, setPaymentMethod] = useState(
		resumed?.paymentMethod ?? "mpesa"
	)
	const [errors, setErrors] = useState<FieldErrors>({})
	const [termsAccepted, setTermsAccepted] = useState(
		resumed?.termsAccepted ?? false
	)
	const [redirecting, setRedirecting] = useState(false)

	// The server sends the treatments in the owner's order; a Map keeps it.
	const categories = useMemo(
		() => [
			...(business?.treatments ?? [])
				.reduce(
					(groups, treatment) =>
						groups.set(treatment.category ?? "Services", [
							...(groups.get(treatment.category ?? "Services") ?? []),
							treatment,
						]),
					new Map<string, PublicTreatment[]>()
				)
				.entries(),
		],
		[business]
	)

	// In the business's order, which is the order they run in.
	const chosen = (business?.treatments ?? []).filter((treatment) =>
		treatmentIds.includes(treatment.id)
	)
	const chosenIds = chosen.map((treatment) => treatment.id)
	const duration = chosen.reduce(
		(total, treatment) => total + treatment.durationMinutes,
		0
	)
	const subtotal = chosen.reduce(
		(total, treatment) => total + treatment.price,
		0
	)

	// Their choice when the business offers both, else what the business does.
	const visitTypes: VisitType[] = [
		...(business?.offersOnSite ? (["on_site"] as const) : []),
		...(business?.offersHomeVisits ? (["home_visit"] as const) : []),
	]
	const visitType: VisitType =
		visitChoice && visitTypes.includes(visitChoice)
			? visitChoice
			: (visitTypes[0] ?? "on_site")
	const homeVisitFee =
		visitType === "home_visit" ? (business?.homeVisitFee ?? 0) : 0
	const serviceFee = serviceFeeFor(business?.serviceFee, subtotal)
	const total = subtotal + homeVisitFee + serviceFee

	// Who the customer picked for each chosen treatment, keeping only
	// specialists who still do it; none picked goes to whoever's free.
	const picksSpecialist =
		business?.specialistSelection === "customer" &&
		(business?.specialists.length ?? 0) > 0
	const picks: SpecialistPicks = picksSpecialist
		? Object.fromEntries(
				chosen
					.map((treatment): [string, string[]] => [
						treatment.id,
						(pickChoice[treatment.id] ?? []).filter((id) =>
							specialistsFor(treatment, business?.specialists ?? []).some(
								(specialist) => specialist.id === id
							)
						),
					])
					.filter(([, ids]) => ids.length > 0)
			)
		: {}
	const hasPicks = Object.keys(picks).length > 0

	/**
	 * A treatment's chips changed: "Any available" clears its picks, and a
	 * pick past how many it takes replaces the earliest.
	 */
	const pick = (treatment: PublicTreatment, values: string[]) => {
		const current = picks[treatment.id] ?? []

		setPickChoice((choices) => ({
			...choices,
			[treatment.id]:
				values.includes(ANY_SPECIALIST) && current.length > 0
					? []
					: values
							.filter((value) => value !== ANY_SPECIALIST)
							.slice(-treatment.specialistsRequired),
		}))
	}

	const availability = useAvailability(
		id,
		business && chosenIds.length > 0
			? {
					date,
					visitType,
					treatmentIds: chosenIds,
					specialistIds: picks,
				}
			: null
	)
	const slots = availability.data?.date === date ? availability.data.slots : []
	// A time picked earlier stays only while it's still free for the choices.
	const chosenSlot = slots.find((slot) => slot.startsAt === startsAt) ?? null

	const toggleTreatment = (treatmentId: string) =>
		setTreatmentIds((current) =>
			current.includes(treatmentId)
				? current.filter((id) => id !== treatmentId)
				: [...current, treatmentId]
		)

	const setField = (field: keyof Customer, value: string) =>
		setCustomer((current) => ({ ...current, [field]: value }))

	// Tells SupportButton the summary bar is showing, so it moves up out of the way.
	const showsSummaryBar = chosen.length > 0

	useEffect(() => {
		if (!showsSummaryBar) {
			return
		}

		document.body.dataset.cartBar = ""

		return () => {
			delete document.body.dataset.cartBar
		}
	}, [showsSummaryBar])

	// Offer One Tap once there's something to book, until they're signed in.
	useGoogleOneTap(
		!auth &&
			!localStorage.getItem("sanctumToken") &&
			chosen.length > 0 &&
			Boolean(business?.isTakingBookings)
	)

	// The phone is asked for only until their profile has one (the booking saves it there).
	const profilePhone = typeof auth?.phone === "string" ? auth.phone : ""
	const asksForPhone = !auth || !profilePhone

	// Terms are agreed once, on sign up (guests agree by continuing with
	// Google). Only an account made for them by a business is asked here.
	const asksForTerms = Boolean(auth) && !auth?.termsAcceptedAt

	// Signed in: fill in whatever's blank from their profile, then their last booking.
	useEffect(() => {
		if (!auth) {
			return
		}

		const profileAddress = typeof auth.address === "string" ? auth.address : ""

		setCustomer((current) => ({
			customerPhone:
				current.customerPhone ||
				profilePhone ||
				lastBooking?.customerPhone ||
				"",
			address: current.address || profileAddress || lastBooking?.address || "",
		}))
	}, [auth, lastBooking, profilePhone])

	const signInToBook = () => {
		storeDraft(id, {
			treatmentIds,
			customer,
			notes,
			visitType,
			specialistIds: picks,
			date,
			startsAt: chosenSlot?.startsAt ?? null,
			paymentMethod,
			// Continuing with Google is agreeing to the terms under the button.
			termsAccepted: true,
		})
		setRedirecting(true)

		const returnTo = `/customer/businesses/${id}?checkout=1`

		window.location.assign(
			withReferral(
				`/login/google/redirect?redirect=${encodeURIComponent(returnTo)}`
			)
		)
	}

	const submit = (at: string) => {
		setErrors({})

		book.mutate(
			{
				...customer,
				visitType,
				notes,
				paymentMethod,
				startsAt: at,
				treatmentIds: chosenIds,
				specialistIds: picks,
				terms: termsAccepted,
			},
			{
				onSuccess: (response) => {
					storeCustomer(customer)
					// A phone or address given here is now on their profile.
					queryClient.invalidateQueries({ queryKey: ["auth"] })
					navigate({ href: `/customer/bookings/${response.data.id}` })
				},
				onError: (error) => {
					const errors = fieldErrors(error)

					setErrors(errors)

					// Someone else took the time: show what's still free.
					if (errors.startsAt) {
						setStartsAt(null)
						availability.refetch()
					}

					toast.error("Couldn't book", {
						description: errorMessage(error, "Please check your details."),
					})
				},
			}
		)
	}

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()

		if (!chosenSlot) {
			setErrors({ startsAt: "Pick a time." })

			return
		}

		if (asksForTerms && !termsAccepted) {
			setErrors({
				terms: "Please accept the Terms of Service and Privacy Policy to book.",
			})

			return
		}

		if (!auth) {
			signInToBook()

			return
		}

		submit(chosenSlot.startsAt)
	}

	// Back from Google with the booking they left: book it straight away
	// once its time is confirmed still free.
	const bookResumed = useEffectEvent(() => {
		clearDraft(id)
		window.history.replaceState(
			window.history.state,
			"",
			`/customer/businesses/${id}`
		)

		if (chosenSlot) {
			submit(chosenSlot.startsAt)
		} else {
			toast.error("That time was taken", {
				description: "Pick another time to finish booking.",
			})
		}
	})

	useEffect(() => {
		if (resumed && business && auth && availability.isFetched) {
			bookResumed()
		}
	}, [resumed, business, auth, availability.isFetched])

	// Back without signing in: show them the booking they were making.
	useEffect(() => {
		if (resumed && business) {
			document.getElementById("book")?.scrollIntoView()
		}
	}, [resumed, business])

	if (isError) {
		return (
			<Card>
				<CardContent className="py-12 text-center text-muted-foreground">
					We couldn't find this business. Check the link you were sent, or{" "}
					<a
						href="/customer/dashboard"
						className="text-primary underline">
						see all businesses
					</a>
					.
				</CardContent>
			</Card>
		)
	}

	if (isLoading || !business) {
		return (
			<div className="space-y-4">
				<Skeleton className="h-24 w-full rounded-xl" />
				<Skeleton className="h-64 w-full rounded-xl" />
			</div>
		)
	}

	const treatmentErrors = Object.entries(errors)
		.filter(([field]) => field.startsWith("treatmentIds"))
		.map(([, message]) => message)

	const dates = upcomingDates(business.bookableDays)

	return (
		<>
			<Head title={business.name} />

			<div className="space-y-6 pb-24">
				<Link
					href="/customer/dashboard"
					variant="outline"
					size="sm"
					icon={<ArrowLeft className="size-4" />}
					text="All businesses"
				/>

				{/* Business Start */}
				<div className="space-y-2">
					<h1 className="text-2xl font-bold">{business.name}</h1>
					<div className="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground">
						<span className="flex items-center gap-1">
							<MapPin className="size-4" />
							{business.location}
						</span>
						<a
							href={`tel:${business.phone}`}
							className="flex items-center gap-1 text-primary hover:underline">
							<Phone className="size-4" />
							{business.phone}
						</a>
						{business.offersHomeVisits && (
							<span className="flex items-center gap-1">
								<Home className="size-4" />
								{business.offersOnSite ? "Home visits too" : "Home visits only"}
							</span>
						)}
					</div>
					{business.description && (
						<p className="text-sm">{business.description}</p>
					)}
					{!business.isTakingBookings && (
						<p className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
							{business.name} isn't taking bookings right now. Check back later,
							or call them.
						</p>
					)}
					{business.openingHours && (
						<details className="text-sm">
							<summary className="flex cursor-pointer items-center gap-1 text-muted-foreground">
								<Clock className="size-4" />
								Today {hoursText(todaysHours(business.openingHours))}
							</summary>
							<dl className="mt-2 grid max-w-xs grid-cols-2 gap-x-4 gap-y-1">
								{DAYS.map((day) => (
									<Fragment key={day}>
										<dt className="text-muted-foreground">{DAY_NAMES[day]}</dt>
										<dd className="tabular-nums">
											{hoursText(business.openingHours?.[day])}
										</dd>
									</Fragment>
								))}
							</dl>
						</details>
					)}
				</div>
				{/* Business End */}

				{/* Services Start */}
				{categories.length === 0 ? (
					<Card>
						<CardContent className="py-10 text-center text-muted-foreground">
							No services to book right now.
						</CardContent>
					</Card>
				) : (
					categories.map(([category, treatments]) => (
						<section
							key={category}
							className="space-y-2">
							<h2 className="text-lg font-bold tracking-wide text-foreground uppercase">
								{category}
							</h2>
							<Card className="gap-0 overflow-hidden py-0">
								{treatments.map((treatment, index) => (
									<Fragment key={treatment.id}>
										{/* A subcategory's heading (Deep tissue under Massage), before its first treatment. */}
										{treatment.subcategory &&
											treatment.subcategory !==
												treatments[index - 1]?.subcategory && (
												<p className="px-4 pt-3 pb-1 text-sm font-semibold text-primary">
													{treatment.subcategory}
												</p>
											)}
										<TreatmentRow
											treatment={treatment}
											chosen={treatmentIds.includes(treatment.id)}
											disabled={!business.isTakingBookings}
											onToggle={() => toggleTreatment(treatment.id)}
										/>
									</Fragment>
								))}
							</Card>
						</section>
					))
				)}
				{/* Services End */}

				{/* Booking Start */}
				{chosen.length > 0 && (
					<Card id="book">
						<CardHeader>
							<CardTitle>Your booking</CardTitle>
						</CardHeader>
						<CardContent>
							<form
								onSubmit={onSubmit}
								className="space-y-6">
								<ul className="space-y-1 text-sm">
									{chosen.map((treatment) => (
										<li
											key={treatment.id}
											className="flex justify-between gap-2">
											<span>
												{treatment.subcategory
													? `${treatment.subcategory} · ${treatment.name}`
													: treatment.name}{" "}
												<span className="text-muted-foreground">
													({durationText(treatment.durationMinutes)})
												</span>
											</span>
											<span className="tabular-nums">
												{kes(treatment.price)}
											</span>
										</li>
									))}
									{visitType === "home_visit" && (
										<li className="flex justify-between gap-2 border-t pt-2 text-muted-foreground">
											<span>Home visit</span>
											<span className="tabular-nums">
												{homeVisitFee > 0 ? kes(homeVisitFee) : "Free"}
											</span>
										</li>
									)}
									<li
										className={cn(
											"flex justify-between gap-2 text-muted-foreground",
											visitType === "on_site" && "border-t pt-2"
										)}>
										<span>Service fee</span>
										<span className="tabular-nums">
											{serviceFee > 0 ? kes(serviceFee) : "Free"}
										</span>
									</li>
									<li className="flex justify-between gap-2 border-t pt-2 font-semibold">
										<span>Total · {durationText(duration)}</span>
										<span className="tabular-nums">{kes(total)}</span>
									</li>
								</ul>
								{treatmentErrors.length > 0 && (
									<p className="text-sm text-destructive">
										{treatmentErrors[0]}
									</p>
								)}

								{visitTypes.length > 1 ? (
									<div className="space-y-2">
										<p className="text-sm font-medium">Where?</p>
										{/* Visit Type Start */}
										<ToggleGroup
											type="single"
											variant="outline"
											value={visitType}
											onValueChange={(value) =>
												value && setVisitChoice(value as VisitType)
											}
											className="w-full">
											<ToggleGroupItem
												value="on_site"
												className={cn("flex-1", CHOSEN_TOGGLE)}>
												<Store className="size-4" />
												At {business.name}
											</ToggleGroupItem>
											<ToggleGroupItem
												value="home_visit"
												className={cn("flex-1", CHOSEN_TOGGLE)}>
												<Home className="size-4" />
												Home visit
											</ToggleGroupItem>
										</ToggleGroup>
										{/* Visit Type End */}
										{errors.visitType && (
											<p className="text-sm text-destructive">
												{errors.visitType}
											</p>
										)}
									</div>
								) : (
									<p className="text-sm text-muted-foreground">
										{visitType === "home_visit"
											? `${business.name} comes to you: home visits only.`
											: `At ${business.name}, ${business.location}.`}
									</p>
								)}

								{visitType === "home_visit" && (
									<>
										{/* Address Start */}
										<Input
											label="Address (e.g. Kileleshwa, Othaya Rd, Hse 4)"
											autoComplete="street-address"
											value={customer.address}
											onChange={(event) =>
												setField("address", event.target.value)
											}
											error={errors.address}
											helperText="Where the specialist comes to. Saved to your profile for next time."
											required
										/>
										{/* Address End */}
									</>
								)}

								{picksSpecialist && (
									<div className="space-y-4">
										<div>
											<p className="text-sm font-medium">Who would you like?</p>
											<p className="text-sm text-muted-foreground">
												Pick who does each service, or leave it on Any
												available.
											</p>
										</div>
										{chosen.map((treatment) => (
											<div
												key={treatment.id}
												className="space-y-2">
												<p className="text-sm">
													{treatment.name}
													{treatment.specialistsRequired > 1 && (
														<span className="text-muted-foreground">
															{" "}
															· pick up to {treatment.specialistsRequired}
														</span>
													)}
												</p>
												{/* Specialists Start */}
												<ToggleGroup
													type="multiple"
													variant="outline"
													aria-label={`Specialists for ${treatment.name}`}
													value={
														picks[treatment.id]?.length
															? picks[treatment.id]
															: [ANY_SPECIALIST]
													}
													onValueChange={(values) => pick(treatment, values)}
													className="flex flex-wrap justify-start gap-2">
													<ToggleGroupItem
														value={ANY_SPECIALIST}
														className={cn(
															CHIP,
															CHOSEN_TOGGLE,
															SPECIALIST_TILE
														)}>
														<span className="flex size-14 items-center justify-center rounded-full bg-muted text-muted-foreground">
															<Users className="size-6" />
														</span>
														Any available
													</ToggleGroupItem>
													{specialistsFor(treatment, business.specialists).map(
														(specialist) => (
															<ToggleGroupItem
																key={specialist.id}
																value={specialist.id}
																className={cn(
																	CHIP,
																	CHOSEN_TOGGLE,
																	SPECIALIST_TILE
																)}>
																<Avatar className="size-14">
																	<AvatarImage
																		src={specialist.avatar ?? undefined}
																		alt={specialist.name}
																		className="object-cover"
																	/>
																	<AvatarFallback className="text-base text-muted-foreground">
																		{getInitials(specialist.name)}
																	</AvatarFallback>
																</Avatar>
																<span className="w-full truncate">
																	{specialist.name.split(" ")[0]}
																</span>
															</ToggleGroupItem>
														)
													)}
												</ToggleGroup>
												{/* Specialists End */}
												{errors[`specialistIds.${treatment.id}`] && (
													<p className="text-sm text-destructive">
														{errors[`specialistIds.${treatment.id}`]}
													</p>
												)}
											</div>
										))}
									</div>
								)}

								<div className="space-y-2">
									<p className="text-sm font-medium">Day</p>
									{/* Day Start */}
									<ToggleGroup
										type="single"
										variant="outline"
										value={date}
										onValueChange={(value) => value && setDate(value)}
										className="-mx-1 flex justify-start gap-2 overflow-x-auto px-1 pb-2">
										{dates.map((day) => (
											<ToggleGroupItem
												key={day}
												value={day}
												disabled={!mightBeOpen(business, day, visitType)}
												aria-label={`${dayParts(day).weekday} ${dayParts(day).day}`}
												className={cn(
													CHIP,
													CHOSEN_TOGGLE,
													"h-auto min-w-16 flex-col gap-0 py-2"
												)}>
												<span className="text-xs">
													{day === dates[0] ? "Today" : dayParts(day).weekday}
												</span>
												<span className="font-semibold">
													{dayParts(day).day}
												</span>
											</ToggleGroupItem>
										))}
									</ToggleGroup>
									{/* Day End */}
								</div>

								<div className="space-y-2">
									<p className="text-sm font-medium">Time</p>
									{availability.isLoading ||
									(availability.isFetching &&
										availability.data?.date !== date) ? (
										<div className="grid grid-cols-4 gap-2 sm:grid-cols-6">
											{Array.from({ length: 8 }, (_, index) => (
												<Skeleton
													key={index}
													className="h-9"
												/>
											))}
										</div>
									) : slots.length === 0 ? (
										<p className="rounded-lg border border-dashed p-4 text-center text-sm text-muted-foreground">
											No free times on this day
											{hasPicks && " with the specialists you picked"}. Try
											another day
											{hasPicks && " or Any available"}.
										</p>
									) : (
										<>
											{/* Time Start */}
											<ToggleGroup
												type="single"
												variant="outline"
												value={chosenSlot?.startsAt ?? ""}
												onValueChange={(value) => {
													setStartsAt(value || null)
													setErrors((current) => ({ ...current, startsAt: "" }))
												}}
												className="flex flex-col items-stretch gap-3">
												{slotGroups(slots).map((group) => (
													<div
														key={group.name}
														className="space-y-1">
														<p className="text-xs text-muted-foreground">
															{group.name}
														</p>
														<div className="grid grid-cols-4 gap-2 sm:grid-cols-6">
															{group.slots.map((slot) => (
																<ToggleGroupItem
																	key={slot.startsAt}
																	value={slot.startsAt}
																	className={cn(
																		CHIP,
																		CHOSEN_TOGGLE,
																		"tabular-nums"
																	)}>
																	{slot.time}
																</ToggleGroupItem>
															))}
														</div>
													</div>
												))}
											</ToggleGroup>
											{/* Time End */}
										</>
									)}
									{errors.startsAt && (
										<p className="text-sm text-destructive">
											{errors.startsAt}
										</p>
									)}
								</div>

								{asksForPhone && (
									<>
										{/* Phone Start */}
										<Input
											label="Phone (e.g. 0712 345 678)"
											type="tel"
											inputMode="tel"
											autoComplete="tel"
											value={customer.customerPhone}
											onChange={(event) =>
												setField("customerPhone", event.target.value)
											}
											error={errors.customerPhone}
											helperText="So the business can reach you. Saved to your profile for next time."
											required
										/>
										{/* Phone End */}
									</>
								)}

								{/* Notes Start */}
								<Textarea
									label="Notes (optional, e.g. allergies, areas to focus on)"
									value={notes}
									rows={2}
									onChange={(event) => setNotes(event.target.value)}
									error={errors.notes}
								/>
								{/* Notes End */}

								<div className="space-y-2">
									<p className="text-sm font-medium">
										Pay after your treatment with
									</p>
									{/* Payment Method Start */}
									<ToggleGroup
										type="single"
										variant="outline"
										value={paymentMethod}
										onValueChange={(value) => value && setPaymentMethod(value)}
										className="w-full">
										<ToggleGroupItem
											value="mpesa"
											className={cn("flex-1", CHOSEN_TOGGLE)}>
											M-Pesa
										</ToggleGroupItem>
										<ToggleGroupItem
											value="cash"
											className={cn("flex-1", CHOSEN_TOGGLE)}>
											Cash
										</ToggleGroupItem>
									</ToggleGroup>
									{/* Payment Method End */}
									{errors.paymentMethod && (
										<p className="text-sm text-destructive">
											{errors.paymentMethod}
										</p>
									)}
								</div>

								<div className="rounded-lg bg-muted p-3 text-sm">
									<p className="font-medium">Cancellation policy</p>
									<p className="text-muted-foreground">
										{business.cancellationNoticeHours > 0
											? `Cancel free up to ${business.cancellationNoticeHours} ${business.cancellationNoticeHours === 1 ? "hour" : "hours"} before your booking.`
											: "Cancel free any time before your booking starts."}{" "}
										{business.cancellationPolicy}
									</p>
								</div>

								{asksForTerms && (
									<>
										{/* Terms Start */}
										<TermsConsent
											id="booking-terms"
											checked={termsAccepted}
											onCheckedChange={(checked) => {
												setTermsAccepted(checked)
												setErrors((current) => ({ ...current, terms: "" }))
											}}
											error={errors.terms}
										/>
										{/* Terms End */}
									</>
								)}

								{auth ? (
									<div className="space-y-2">
										<p className="text-center text-sm text-muted-foreground">
											Booking as {auth.name} ({auth.email}
											{profilePhone && `, ${profilePhone}`})
										</p>
										<Button
											type="submit"
											size="lg"
											className="w-full"
											disabled={book.isPending || !business.isTakingBookings}>
											<CalendarCheck className="size-4" />
											{chosenSlot
												? `Book ${startsAtText(chosenSlot.startsAt)} · ${kes(total)}`
												: "Book"}
											{book.isPending && <Spinner />}
										</Button>
									</div>
								) : (
									<div className="space-y-2">
										<Button
											type="submit"
											size="lg"
											className="w-full"
											disabled={redirecting || !business.isTakingBookings}>
											{redirecting ? <Spinner /> : <GoogleIcon />}
											Continue with Google to book
										</Button>
										<p className="text-center text-sm text-muted-foreground">
											Sign in to finish booking. We'll bring you straight back
											to it.
										</p>
										<LegalLinks notice="By continuing, you agree to our" />
									</div>
								)}
							</form>
						</CardContent>
					</Card>
				)}
				{/* Booking End */}
			</div>

			{chosen.length > 0 && (
				// Floats above the bottom nav on phones, and clear of the sidebar on wider
				// screens. The help button moves up above it (see SupportButton).
				<div className="pointer-events-none fixed inset-x-0 bottom-28 z-30 px-3 md:bottom-6 md:pl-[calc(var(--sidebar-width)+0.75rem)]">
					<div className="pointer-events-auto mx-auto max-w-3xl rounded-md shadow-lg">
						<Button
							type="button"
							size="lg"
							className="w-full"
							onClick={() =>
								document
									.getElementById("book")
									?.scrollIntoView({ behavior: "smooth" })
							}>
							<CalendarCheck className="size-4" />
							{chosen.length} {chosen.length === 1 ? "service" : "services"} ·{" "}
							{durationText(duration)} · {kes(total)}
						</Button>
					</div>
				</div>
			)}
		</>
	)
}
