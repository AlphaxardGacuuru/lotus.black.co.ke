import {
	Fragment,
	useEffect,
	useEffectEvent,
	useMemo,
	useState,
	type FormEvent,
} from "react"
import { useQueryClient } from "@tanstack/react-query"
import { useNavigate, useSearch } from "@tanstack/react-router"
import {
	ArrowLeft,
	ArrowRight,
	CalendarCheck,
	Check,
	Clock,
	Flower2,
	Home,
	MapPin,
	Phone,
	Store,
	Users,
} from "lucide-react"
import GoogleIcon from "@/components/google-icon"
import { kes } from "@/components/businesses/amounts"
import LegalLinks from "@/components/legal/legal-links"
import TermsConsent from "@/components/legal/terms-consent"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Button } from "@/components/ui/button"
import { Card, CardContent } from "@/components/ui/card"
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
	timeRangeText,
	timeText,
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

/** The booking's steps, in order; each has its own URL (?step=when) so back works. */
const STEPS = [
	{ key: "service", title: "Pick a service" },
	{ key: "when", title: "Pick a time" },
	{ key: "details", title: "Your details" },
	{ key: "confirm", title: "Confirm" },
] as const

type Step = (typeof STEPS)[number]["key"]

/** Fields the server can reject, by the step they're on. */
const DETAIL_FIELDS = ["customerPhone", "address", "notes", "paymentMethod"]

/** "Any" in a treatment's specialist picker. */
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
		// Storage unavailable: they'll pick their treatment again after signing in.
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

/** When a booking starting at `startsAt` and taking `minutes` ends. */
function endsAt(startsAt: string, minutes: number): string {
	return new Date(
		new Date(startsAt).getTime() + minutes * 60 * 1000
	).toISOString()
}

function TreatmentRow({
	treatment,
	chosen,
	disabled,
	onChoose,
}: {
	treatment: PublicTreatment
	chosen: boolean
	disabled: boolean
	onChoose: () => void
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
				aria-label={`Book ${treatment.name}`}
				onClick={onChoose}>
				{chosen && <Check className="size-4" />}
				{chosen ? "Chosen" : "Book"}
			</Button>
		</div>
	)
}

/** Where the customer is in the booking: "Step 2 of 4 · Pick a time" over a bar per step. */
function StepProgress({ step }: { step: Step }) {
	const index = STEPS.findIndex((each) => each.key === step)

	return (
		<div className="space-y-2">
			<p className="text-sm text-muted-foreground">
				Step {index + 1} of {STEPS.length} ·{" "}
				<span className="font-medium text-foreground">
					{STEPS[index].title}
				</span>
			</p>
			<div className="grid grid-cols-4 gap-1.5">
				{STEPS.map((each, eachIndex) => (
					<span
						key={each.key}
						className={cn(
							"h-1.5 rounded-full",
							eachIndex <= index ? "bg-primary" : "bg-muted"
						)}
					/>
				))}
			</div>
		</div>
	)
}

/** A line of the booking summary on the confirm step. */
function SummaryRow({ label, value }: { label: string; value: string }) {
	return (
		<div className="flex justify-between gap-4">
			<dt className="text-muted-foreground">{label}</dt>
			<dd className="text-right">{value}</dd>
		</div>
	)
}

/**
 * A business's booking page, one step at a time: pick a service, then where,
 * who (when the business lets customers choose), a day and a free time, then
 * their details, then confirm. Booking needs an account: the confirm button
 * signs guests in with Google and brings them back to finish.
 */
export default function BusinessTreatmentsPage({ id }: { id: string }) {
	const navigate = useNavigate()
	const queryClient = useQueryClient()
	const getInitials = useInitials()
	const { auth } = useApp()
	const { step: requestedStep } = useSearch({ strict: false }) as {
		step?: string
	}
	const { data: business, isLoading, isError } = usePublicBusiness(id)
	const book = useBook(id)
	const { data: lastBooking } = useLastBooking(Boolean(auth))

	const [resumed] = useState(() => resumedDraft(id))
	// Back from Google: the confirm step until the booking they left is sent.
	const [resuming, setResuming] = useState(Boolean(resumed))
	const [treatmentId, setTreatmentId] = useState<string | null>(
		() => resumed?.treatmentIds[0] ?? null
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
	// Until they tap a day, the picker moves on to the first day with free times.
	const [dayChosen, setDayChosen] = useState(Boolean(resumed))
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

	// One service per booking keeps the times simple.
	const chosen =
		(business?.treatments ?? []).find(
			(treatment) => treatment.id === treatmentId
		) ?? null
	const chosenIds = chosen ? [chosen.id] : []
	const duration = chosen?.durationMinutes ?? 0
	const subtotal = chosen?.price ?? 0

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

	// Who the customer picked, keeping only specialists who still do the
	// treatment; none picked goes to whoever's free.
	const picksSpecialist =
		business?.specialistSelection === "customer" &&
		(business?.specialists.length ?? 0) > 0
	const chosenPicks =
		picksSpecialist && chosen
			? (pickChoice[chosen.id] ?? []).filter((pickedId) =>
					specialistsFor(chosen, business?.specialists ?? []).some(
						(specialist) => specialist.id === pickedId
					)
				)
			: []
	const picks: SpecialistPicks =
		chosen && chosenPicks.length > 0 ? { [chosen.id]: chosenPicks } : {}
	const hasPicks = chosenPicks.length > 0
	const pickedNames = (business?.specialists ?? [])
		.filter((specialist) => chosenPicks.includes(specialist.id))
		.map((specialist) => specialist.name)

	/**
	 * The specialist chips changed: "Any" clears the picks, and a
	 * pick past how many the treatment takes replaces the earliest.
	 */
	const pick = (treatment: PublicTreatment, values: string[]) =>
		setPickChoice((choices) => ({
			...choices,
			[treatment.id]:
				values.includes(ANY_SPECIALIST) && chosenPicks.length > 0
					? []
					: values
							.filter((value) => value !== ANY_SPECIALIST)
							.slice(-treatment.specialistsRequired),
		}))

	const availability = useAvailability(
		id,
		business && chosen
			? {
					date,
					visitType,
					treatmentIds: chosenIds,
					specialistIds: picks,
				}
			: null
	)
	const slots = availability.data?.date === date ? availability.data.slots : []
	const slotsLoaded =
		availability.data?.date === date && !availability.isFetching
	// A time picked earlier stays only while it's still free for the choices.
	const chosenSlot = slots.find((slot) => slot.startsAt === startsAt) ?? null

	const setField = (field: keyof Customer, value: string) =>
		setCustomer((current) => ({ ...current, [field]: value }))

	// The phone is asked for only until their profile has one (the booking saves it there).
	const profilePhone = typeof auth?.phone === "string" ? auth.phone : ""
	const asksForPhone = !auth || !profilePhone

	// Terms are agreed once, on sign up (guests agree by continuing with
	// Google). Only an account made for them by a business is asked here.
	const asksForTerms = Boolean(auth) && !auth?.termsAcceptedAt

	const detailsDone =
		(!asksForPhone || customer.customerPhone.trim() !== "") &&
		(visitType !== "home_visit" || customer.address.trim() !== "")

	// A step shows only once the ones before it are done; a refresh or an old
	// link lands on the furthest step they can be on.
	const reachable: Step[] = [
		"service",
		...(chosen ? (["when"] as const) : []),
		...(chosen && chosenSlot ? (["details"] as const) : []),
		...(chosen && chosenSlot && detailsDone ? (["confirm"] as const) : []),
	]
	const wanted: Step = resuming
		? "confirm"
		: (STEPS.find((each) => each.key === requestedStep)?.key ?? "service")
	const step: Step = reachable.includes(wanted)
		? wanted
		: reachable[reachable.length - 1]
	const previousStep = STEPS[STEPS.findIndex((each) => each.key === step) - 1]

	const stepHref = (to: Step) =>
		to === "service"
			? `/customer/businesses/${id}`
			: `/customer/businesses/${id}?step=${to}`

	const goTo = (to: Step) => {
		navigate({ href: stepHref(to) })
		window.scrollTo({ top: 0 })
	}

	const choose = (treatment: PublicTreatment) => {
		if (treatment.id !== treatmentId) {
			setTreatmentId(treatment.id)
			setStartsAt(null)
			setDate(nairobiDate())
			setDayChosen(false)
		}

		goTo("when")
	}

	const dates = useMemo(
		() => upcomingDates(business?.bookableDays ?? 0),
		[business?.bookableDays]
	)

	// Opens on the first day with a free time: a closed day, or one that's
	// full, moves the picker on until they tap a day themselves.
	useEffect(() => {
		if (dayChosen || !business || !chosen) {
			return
		}

		const next = dates[dates.indexOf(date) + 1]

		if (
			next &&
			(!mightBeOpen(business, date, visitType) ||
				(slotsLoaded && slots.length === 0))
		) {
			setDate(next)
		}
	}, [dayChosen, business, chosen, dates, date, visitType, slotsLoaded, slots])

	// Tells SupportButton the bottom bar is showing, so it moves up out of the way.
	const showsBottomBar = Boolean(chosen)

	useEffect(() => {
		if (!showsBottomBar) {
			return
		}

		document.body.dataset.cartBar = ""

		return () => {
			delete document.body.dataset.cartBar
		}
	}, [showsBottomBar])

	// Offer One Tap once there's something to book, until they're signed in.
	useGoogleOneTap(
		!auth &&
			!localStorage.getItem("sanctumToken") &&
			Boolean(chosen) &&
			Boolean(business?.isTakingBookings)
	)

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
			treatmentIds: chosenIds,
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
						goTo("when")
					} else if (DETAIL_FIELDS.some((field) => errors[field])) {
						goTo("details")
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

		if (step === "service") {
			goTo("when")

			return
		}

		if (step === "when") {
			if (!chosenSlot) {
				setErrors({ startsAt: "Pick a time." })

				return
			}

			goTo("details")

			return
		}

		if (step === "details") {
			if (!detailsDone) {
				setErrors({
					...(asksForPhone && !customer.customerPhone.trim()
						? { customerPhone: "Enter your phone number." }
						: {}),
					...(visitType === "home_visit" && !customer.address.trim()
						? { address: "Enter your address." }
						: {}),
				})

				return
			}

			goTo("confirm")

			return
		}

		if (!chosenSlot) {
			goTo("when")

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
		setResuming(false)
		navigate({ href: stepHref("confirm"), replace: true })

		if (chosenSlot) {
			submit(chosenSlot.startsAt)
		} else {
			toast.error("That time was taken", {
				description: "Pick another time to finish booking.",
			})
			goTo("when")
		}
	})

	useEffect(() => {
		if (resuming && business && auth && availability.isFetched) {
			bookResumed()
		}
	}, [resuming, business, auth, availability.isFetched])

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

	const nextLabel =
		step === "service"
			? `Continue with ${chosen?.name}`
			: step === "when"
				? chosenSlot
					? `Continue · ${startsAtText(chosenSlot.startsAt)}`
					: "Pick a time"
				: step === "details"
					? "Review booking"
					: auth
						? `Book · ${kes(total)}`
						: "Continue with Google to book"

	return (
		<>
			<Head title={business.name} />

			<form
				id="booking"
				onSubmit={onSubmit}
				className="space-y-6 pb-24">
				{step === "service" ? (
					<Link
						href="/customer/dashboard"
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="All businesses"
					/>
				) : (
					<Link
						href={stepHref(previousStep.key)}
						variant="outline"
						size="sm"
						icon={<ArrowLeft className="size-4" />}
						text="Back"
					/>
				)}

				{/* Business Start */}
				{step === "service" ? (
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
									{business.offersOnSite
										? "Home visits too"
										: "Home visits only"}
								</span>
							)}
						</div>
						{business.description && (
							<p className="text-sm">{business.description}</p>
						)}
						{!business.isTakingBookings && (
							<p className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm">
								{business.name} isn't taking bookings right now. Check back
								later, or call them.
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
											<dt className="text-muted-foreground">
												{DAY_NAMES[day]}
											</dt>
											<dd className="tabular-nums">
												{hoursText(business.openingHours?.[day])}
											</dd>
										</Fragment>
									))}
								</dl>
							</details>
						)}
					</div>
				) : (
					<div>
						<h1 className="text-xl font-bold">{business.name}</h1>
						{chosen && (
							<p className="text-sm text-muted-foreground">
								{chosen.name} · {durationText(duration)} · {kes(subtotal)}
							</p>
						)}
					</div>
				)}
				{/* Business End */}

				<StepProgress step={step} />

				{/* Services Start */}
				{step === "service" &&
					(categories.length === 0 ? (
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
												chosen={treatment.id === treatmentId}
												disabled={!business.isTakingBookings}
												onChoose={() => choose(treatment)}
											/>
										</Fragment>
									))}
								</Card>
							</section>
						))
					))}
				{/* Services End */}

				{/* When Start */}
				{step === "when" && chosen && (
					<Card>
						<CardContent className="space-y-6">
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

							{picksSpecialist && (
								<div className="space-y-2">
									<div>
										<p className="text-sm font-medium">
											Who would you like? (optional)
										</p>
										<p className="text-sm text-muted-foreground">
											{chosen.specialistsRequired > 1
												? `Pick up to ${chosen.specialistsRequired}, or leave it on Any available.`
												: "Leave it on Any to see the most times."}
										</p>
									</div>
									{/* Specialists Start */}
									<ToggleGroup
										type="multiple"
										variant="outline"
										aria-label={`Specialists for ${chosen.name}`}
										value={hasPicks ? chosenPicks : [ANY_SPECIALIST]}
										onValueChange={(values) => pick(chosen, values)}
										className="flex flex-wrap justify-start gap-2">
										<ToggleGroupItem
											value={ANY_SPECIALIST}
											className={cn(CHIP, CHOSEN_TOGGLE, SPECIALIST_TILE)}>
											<span className="flex size-14 items-center justify-center rounded-full bg-muted text-muted-foreground">
												<Users className="size-6" />
											</span>
											Any
										</ToggleGroupItem>
										{specialistsFor(chosen, business.specialists).map(
											(specialist) => (
												<ToggleGroupItem
													key={specialist.id}
													value={specialist.id}
													className={cn(CHIP, CHOSEN_TOGGLE, SPECIALIST_TILE)}>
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
									{errors[`specialistIds.${chosen.id}`] && (
										<p className="text-sm text-destructive">
											{errors[`specialistIds.${chosen.id}`]}
										</p>
									)}
								</div>
							)}

							<div className="space-y-2">
								<p className="text-sm font-medium">Day</p>
								{/* Day Start */}
								<ToggleGroup
									type="single"
									variant="outline"
									value={date}
									onValueChange={(value) => {
										if (value) {
											setDate(value)
											setDayChosen(true)
										}
									}}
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
											<span className="font-semibold">{dayParts(day).day}</span>
										</ToggleGroupItem>
									))}
								</ToggleGroup>
								{/* Day End */}
							</div>

							<div className="space-y-2">
								<p className="text-sm font-medium">Time</p>
								{availability.isLoading ||
								(availability.isFetching && availability.data?.date !== date) ||
								(!dayChosen &&
									slotsLoaded &&
									slots.length === 0 &&
									date !== dates[dates.length - 1]) ? (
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
										{hasPicks && " or pick Any"}.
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
										{chosenSlot && (
											<p className="text-sm text-muted-foreground">
												{chosen.name} takes {durationText(duration)}:{" "}
												{timeRangeText(
													chosenSlot.startsAt,
													endsAt(chosenSlot.startsAt, duration)
												)}
												.
											</p>
										)}
									</>
								)}
								{errors.startsAt && (
									<p className="text-sm text-destructive">{errors.startsAt}</p>
								)}
							</div>
						</CardContent>
					</Card>
				)}
				{/* When End */}

				{/* Details Start */}
				{step === "details" && (
					<Card>
						<CardContent className="space-y-6">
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
						</CardContent>
					</Card>
				)}
				{/* Details End */}

				{/* Confirm Start */}
				{step === "confirm" && chosen && chosenSlot && (
					<Card>
						<CardContent className="space-y-6">
							<dl className="space-y-2 text-sm">
								<SummaryRow
									label="Service"
									value={
										chosen.subcategory
											? `${chosen.subcategory} · ${chosen.name}`
											: chosen.name
									}
								/>
								<SummaryRow
									label="When"
									value={`${startsAtText(chosenSlot.startsAt)} – ${timeText(endsAt(chosenSlot.startsAt, duration))}`}
								/>
								<SummaryRow
									label="Where"
									value={
										visitType === "home_visit"
											? customer.address
											: `${business.name}, ${business.location}`
									}
								/>
								{picksSpecialist && (
									<SummaryRow
										label="With"
										value={
											pickedNames.length > 0
												? pickedNames.join(", ")
												: "Any available specialist"
										}
									/>
								)}
								<SummaryRow
									label="Pay with"
									value={paymentMethod === "cash" ? "Cash" : "M-Pesa"}
								/>
							</dl>

							<ul className="space-y-1 border-t pt-4 text-sm">
								<li className="flex justify-between gap-2">
									<span>
										{chosen.name}{" "}
										<span className="text-muted-foreground">
											({durationText(duration)})
										</span>
									</span>
									<span className="tabular-nums">{kes(subtotal)}</span>
								</li>
								{visitType === "home_visit" && (
									<li className="flex justify-between gap-2 text-muted-foreground">
										<span>Home visit</span>
										<span className="tabular-nums">
											{homeVisitFee > 0 ? kes(homeVisitFee) : "Free"}
										</span>
									</li>
								)}
								<li className="flex justify-between gap-2 text-muted-foreground">
									<span>Service fee</span>
									<span className="tabular-nums">
										{serviceFee > 0 ? kes(serviceFee) : "Free"}
									</span>
								</li>
								<li className="flex justify-between gap-2 border-t pt-2 font-semibold">
									<span>Total</span>
									<span className="tabular-nums">{kes(total)}</span>
								</li>
							</ul>
							{treatmentErrors.length > 0 && (
								<p className="text-sm text-destructive">{treatmentErrors[0]}</p>
							)}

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
								<p className="text-center text-sm text-muted-foreground">
									Booking as {auth.name} ({auth.email}
									{profilePhone && `, ${profilePhone}`})
								</p>
							) : (
								<div className="space-y-2">
									<p className="text-center text-sm text-muted-foreground">
										Sign in with Google to finish booking. We'll bring you
										straight back to it.
									</p>
									<LegalLinks notice="By continuing, you agree to our" />
								</div>
							)}
						</CardContent>
					</Card>
				)}
				{/* Confirm End */}
			</form>

			{chosen && (
				// Floats above the bottom nav on phones, and clear of the sidebar on wider
				// screens. The help button moves up above it (see SupportButton).
				<div className="pointer-events-none fixed inset-x-0 bottom-28 z-30 px-3 md:bottom-6 md:pl-[calc(var(--sidebar-width)+0.75rem)]">
					<div className="pointer-events-auto mx-auto max-w-3xl rounded-md shadow-lg">
						<Button
							type="submit"
							form="booking"
							size="lg"
							className="w-full"
							disabled={
								!business.isTakingBookings ||
								(step === "when" && !chosenSlot) ||
								(step === "confirm" && (book.isPending || redirecting))
							}>
							{step === "confirm" &&
								(auth ? (
									<CalendarCheck className="size-4" />
								) : redirecting ? (
									<Spinner />
								) : (
									<GoogleIcon />
								))}
							<span className="truncate">{nextLabel}</span>
							{step !== "confirm" && <ArrowRight className="size-4" />}
							{book.isPending && <Spinner />}
						</Button>
					</div>
				</div>
			)}
		</>
	)
}
