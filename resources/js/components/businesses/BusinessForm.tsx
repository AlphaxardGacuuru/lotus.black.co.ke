import { useState } from "react"
import type { FormEvent } from "react"
import { CalendarCheck, CalendarX2, Clock, Flower2 } from "lucide-react"
import OpeningHoursField from "@/components/businesses/OpeningHoursField"
import SectionHeader from "@/components/businesses/SectionHeader"
import { formatAmount, rawAmount } from "@/components/businesses/amounts"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import type { FieldErrors, Business, BusinessPayload } from "@/queries/businesses"

type Props = {
	/** The business being edited; leave out to add one. */
	business?: Business
	submitText: string
	submittingText: string
	submitting: boolean
	errors: FieldErrors
	onSubmit: (payload: BusinessPayload) => void
}

/** Name, where it is, how customers reach it, how they book, and the cancellation policy. */
export default function BusinessForm({
	business,
	submitText,
	submittingText,
	submitting,
	errors,
	onSubmit,
}: Props) {
	const [name, setName] = useState(business?.name ?? "")
	const [location, setLocation] = useState(business?.location ?? "")
	const [phone, setPhone] = useState(business?.phone ?? "")
	const [description, setDescription] = useState(business?.description ?? "")
	const [offersOnSite, setOffersOnSite] = useState(business?.offersOnSite ?? true)
	const [offersHomeVisits, setOffersHomeVisits] = useState(
		business?.offersHomeVisits ?? false
	)
	const [homeVisitFee, setHomeVisitFee] = useState(
		String(business?.homeVisitFee ?? "0")
	)
	const [homeVisitTravelMinutes, setHomeVisitTravelMinutes] = useState(
		String(business?.homeVisitTravelMinutes ?? 30)
	)
	const [specialistSelection, setSpecialistSelection] = useState(
		business?.specialistSelection ?? "customer"
	)
	const [cancellationPolicy, setCancellationPolicy] = useState(
		business?.cancellationPolicy ?? ""
	)
	const [cancellationNoticeHours, setCancellationNoticeHours] = useState(
		String(business?.cancellationNoticeHours ?? 24)
	)
	const [isOpen, setIsOpen] = useState(business?.isOpen ?? true)
	const [openingHours, setOpeningHours] = useState(business?.openingHours ?? null)

	const onFormSubmit = (event: FormEvent) => {
		event.preventDefault()

		onSubmit({
			name: name.trim(),
			location: location.trim(),
			phone: phone.trim(),
			description,
			offersOnSite,
			offersHomeVisits,
			homeVisitFee: Number(homeVisitFee || 0),
			homeVisitTravelMinutes: Number(homeVisitTravelMinutes || 0),
			specialistSelection,
			cancellationPolicy,
			cancellationNoticeHours: Number(cancellationNoticeHours || 0),
			isOpen,
			openingHours,
		})
	}

	return (
		<form
			onSubmit={onFormSubmit}
			className="space-y-6">
			<div className="space-y-4">
				<SectionHeader
					icon={Flower2}
					title="Business"
				/>
				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
					{/* Name Start */}
					<Input
						label="Name"
						value={name}
						onChange={(event) => setName(event.target.value)}
						error={errors.name}
						helperText="Customers see this on your booking page."
						required
					/>
					{/* Name End */}
					{/* Phone Start */}
					<Input
						label="Phone"
						type="tel"
						inputMode="tel"
						value={phone}
						onChange={(event) => setPhone(event.target.value)}
						error={errors.phone}
						helperText="For customers with questions about a booking."
						required
					/>
					{/* Phone End */}
				</div>
				{/* Location Start */}
				<Input
					label="Location (e.g. Westlands, The Mall, 2nd floor)"
					value={location}
					onChange={(event) => setLocation(event.target.value)}
					error={errors.location}
					helperText="Where customers come to you, for bookings on site."
					required
				/>
				{/* Location End */}
				{/* Description Start */}
				<Textarea
					label="Description"
					value={description}
					rows={3}
					onChange={(event) => setDescription(event.target.value)}
					error={errors.description}
					helperText="Your specialities, products you use, anything customers should know."
				/>
				{/* Description End */}
			</div>

			<div className="space-y-4">
				<SectionHeader
					icon={CalendarCheck}
					title="Bookings"
				/>
				{/* A business offers at least one: the last one on can't be switched off. */}
				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
					<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
						<div>
							<Label htmlFor="business-offers-on-site">At your premises</Label>
							<p className="text-xs text-muted-foreground">
								Customers come to you for treatments.
							</p>
						</div>
						{/* Offers On Site Start */}
						<Switch
							id="business-offers-on-site"
							checked={offersOnSite}
							disabled={offersOnSite && !offersHomeVisits}
							onCheckedChange={setOffersOnSite}
						/>
						{/* Offers On Site End */}
					</div>
					<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
						<div>
							<Label htmlFor="business-offers-home-visits">Home visits</Label>
							<p className="text-xs text-muted-foreground">
								Your specialists go to the customer.
							</p>
						</div>
						{/* Offers Home Visits Start */}
						<Switch
							id="business-offers-home-visits"
							checked={offersHomeVisits}
							disabled={offersHomeVisits && !offersOnSite}
							onCheckedChange={setOffersHomeVisits}
						/>
						{/* Offers Home Visits End */}
					</div>
				</div>
				{errors.offersOnSite && (
					<p className="text-sm text-destructive">{errors.offersOnSite}</p>
				)}
				{offersHomeVisits && (
					// Lined up with the inputs themselves, not their hints underneath.
					<div className="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
						{/* Home Visit Fee Start */}
						<Input
							label="Home visit fee (KES)"
							inputMode="decimal"
							value={formatAmount(homeVisitFee)}
							onChange={(event) =>
								setHomeVisitFee(rawAmount(event.target.value))
							}
							error={errors.homeVisitFee}
							helperText="Added to home visits. 0 for free."
						/>
						{/* Home Visit Fee End */}
						{/* Travel Minutes Start */}
						<Input
							label="Travel time (minutes)"
							type="number"
							inputMode="numeric"
							min={0}
							max={240}
							value={homeVisitTravelMinutes}
							onChange={(event) =>
								setHomeVisitTravelMinutes(event.target.value)
							}
							error={errors.homeVisitTravelMinutes}
							helperText="Kept free before and after each home visit, to get there and back."
						/>
						{/* Travel Minutes End */}
					</div>
				)}
				<div className="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
					{/* Specialist Selection Start */}
					<SelectField
						label="Specialists"
						value={specialistSelection}
						onValueChange={(value) =>
							setSpecialistSelection(value as BusinessPayload["specialistSelection"])
						}
						error={errors.specialistSelection}
						helperText={
							specialistSelection === "customer"
								? "Customers pick a specialist, or any available one."
								: "Free specialists are assigned to each booking for you."
						}>
						<SelectItem value="customer">
							Customers pick their specialist
						</SelectItem>
						<SelectItem value="assigned">We assign specialists</SelectItem>
					</SelectField>
					{/* Specialist Selection End */}
					<div className="flex min-h-14 items-center justify-between gap-4 rounded-lg border px-3 py-2">
						<div>
							<Label htmlFor="business-is-open">Taking bookings</Label>
							<p className="text-xs text-muted-foreground">
								Turn off to stop new bookings, say while you're closed for a
								while.
							</p>
						</div>
						{/* Is Open Start */}
						<Switch
							id="business-is-open"
							checked={isOpen}
							onCheckedChange={setIsOpen}
						/>
						{/* Is Open End */}
					</div>
				</div>
			</div>

			<div className="space-y-4">
				<SectionHeader
					icon={CalendarX2}
					title="Cancellations"
				/>
				{/* Notice Hours Start */}
				<Input
					label="Free cancellation until (hours before)"
					type="number"
					inputMode="numeric"
					min={0}
					max={336}
					value={cancellationNoticeHours}
					onChange={(event) => setCancellationNoticeHours(event.target.value)}
					error={errors.cancellationNoticeHours}
					helperText="Customers can cancel themselves until then. Later, they call you."
				/>
				{/* Notice Hours End */}
				{/* Cancellation Policy Start */}
				<Textarea
					label="Cancellation policy (e.g. late cancellations and no-shows pay half)"
					value={cancellationPolicy}
					rows={3}
					onChange={(event) => setCancellationPolicy(event.target.value)}
					error={errors.cancellationPolicy}
					helperText="Shown to customers before they book and on their booking."
				/>
				{/* Cancellation Policy End */}
			</div>

			<div className="space-y-4">
				<SectionHeader
					icon={Clock}
					title="Opening hours"
				/>
				<OpeningHoursField
					value={openingHours}
					onChange={setOpeningHours}
					errors={errors}
				/>
			</div>

			<div className="flex justify-end">
				<Button
					type="submit"
					className="w-full sm:w-auto"
					disabled={
						submitting || !name.trim() || !location.trim() || !phone.trim()
					}>
					{submitting ? submittingText : submitText}
					{submitting && <Spinner />}
				</Button>
			</div>
		</form>
	)
}
