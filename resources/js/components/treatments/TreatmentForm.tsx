import { useState } from "react"
import type { FormEvent } from "react"
import { Trash2 } from "lucide-react"
import { formatAmount, rawAmount } from "@/components/businesses/amounts"
import PhotoCredit from "@/components/treatments/PhotoCredit"
import PhotoSuggestions from "@/components/treatments/PhotoSuggestions"
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar"
import { Button } from "@/components/ui/button"
import { Checkbox } from "@/components/ui/checkbox"
import FileUploader from "@/components/ui/file-uploader"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Spinner } from "@/components/ui/spinner"
import { Switch } from "@/components/ui/switch"
import { Textarea } from "@/components/ui/textarea"
import { useInitials } from "@/hooks/use-initials"
import { useSpecialists, type FieldErrors } from "@/queries/businesses"
import type {
	TreatmentCategory,
	Treatment,
	TreatmentPayload,
	PhotoSuggestionResults,
	SuggestedPhoto,
} from "@/queries/treatments"

/** The selects' value for "none" (an item's value can't be empty). */
const NONE = "__none__"

/**
 * The category and sub category a category id stands for: Massage and
 * Deep tissue for Deep tissue's id, Massage and none for Massage's.
 */
function placement(
	categories: TreatmentCategory[],
	id: string | null | undefined
): { categoryId: string | null; subcategoryId: string | null } {
	const category = categories.find(
		(category) =>
			category.id === id ||
			category.subcategories?.some((subcategory) => subcategory.id === id)
	)

	return {
		categoryId: category?.id ?? null,
		subcategoryId: category && category.id !== id ? (id ?? null) : null,
	}
}

type Props = {
	/** The service being edited; leave out to add one. */
	treatment?: Treatment
	businessId: string
	/** The business's categories, each with its sub categories, in order. */
	categories: TreatmentCategory[]
	/** The category or sub category a new service goes in, when added from one. */
	defaultCategoryId?: string | null
	submitting: boolean
	errors: FieldErrors
	/** `addAnother` is true when the owner wants the form back empty. */
	onSubmit: (payload: TreatmentPayload, addAnother: boolean) => void
}

/** What a service is called, what it costs, how long it takes, its photo and whether it can be booked. */
export default function TreatmentForm({
	treatment,
	businessId,
	categories,
	defaultCategoryId,
	submitting,
	errors,
	onSubmit,
}: Props) {
	const [name, setName] = useState(treatment?.name ?? "")
	const initial = placement(
		categories,
		treatment ? treatment.treatmentCategoryId : defaultCategoryId
	)
	const [categoryId, setCategoryId] = useState(initial.categoryId)
	const [subcategoryId, setSubcategoryId] = useState(initial.subcategoryId)
	const category = categories.find((category) => category.id === categoryId)
	const subcategories = category?.subcategories ?? []
	const [description, setDescription] = useState(treatment?.description ?? "")
	const [price, setPrice] = useState(String(treatment?.price ?? ""))
	const [durationMinutes, setDurationMinutes] = useState(
		String(treatment?.durationMinutes ?? 60)
	)
	const [specialistsRequired, setSpecialistsRequired] = useState(
		String(treatment?.specialistsRequired ?? 1)
	)
	const [specialistIds, setSpecialistIds] = useState<string[]>(
		treatment?.specialistIds ?? []
	)
	// The business's specialists, for picking who does it.
	const { data: specialists = [] } = useSpecialists(businessId)
	const getInitials = useInitials()
	const [isAvailable, setIsAvailable] = useState(treatment?.isAvailable ?? true)
	const [keepImage, setKeepImage] = useState(!!treatment?.image)
	const [imageUploadId, setImageUploadId] = useState<number | null>(null)
	// The photo picked from the AI's suggestions, used when the service is saved.
	const [pickedPhoto, setPickedPhoto] = useState<SuggestedPhoto | null>(null)
	const [photoSuggestions, setPhotoSuggestions] =
		useState<PhotoSuggestionResults | null>(null)
	const [uploading, setUploading] = useState(false)

	const payload = (): TreatmentPayload => ({
		businessId,
		name: name.trim(),
		treatmentCategoryId: subcategoryId ?? categoryId,
		description,
		price: Number(price || 0),
		durationMinutes: Number(durationMinutes || 0),
		specialistsRequired: Number(specialistsRequired || 1),
		// Only current specialists: anyone who stopped being one drops off.
		specialistIds: specialistIds.filter((id) =>
			specialists.some((specialist) => specialist.id === id)
		),
		isAvailable,
		imageUploadId: pickedPhoto ? null : imageUploadId,
		suggestedPhotoId: pickedPhoto?.id ?? null,
		removeImage:
			!!treatment?.image && !keepImage && !imageUploadId && !pickedPhoto,
	})

	const onFormSubmit = (event: FormEvent) => {
		event.preventDefault()
		onSubmit(payload(), false)
	}

	const disabled =
		submitting ||
		uploading ||
		!name.trim() ||
		!price ||
		!Number(durationMinutes) ||
		!Number(specialistsRequired)

	return (
		<form
			onSubmit={onFormSubmit}
			className="space-y-4">
			<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
				{/* Name Start */}
				<div className="sm:col-span-2">
					<Input
						label="Name (e.g. Deep tissue massage)"
						value={name}
						onChange={(event) => setName(event.target.value)}
						error={errors.name}
						autoFocus={!treatment}
						required
					/>
				</div>
				{/* Name End */}
				{/* Price Start */}
				<Input
					label="Price (KES)"
					inputMode="decimal"
					value={formatAmount(price)}
					onChange={(event) => setPrice(rawAmount(event.target.value))}
					error={errors.price}
					required
				/>
				{/* Price End */}
				{/* Duration Start */}
				<Input
					label="Duration (minutes)"
					type="number"
					inputMode="numeric"
					min={5}
					max={600}
					step={5}
					value={durationMinutes}
					onChange={(event) => setDurationMinutes(event.target.value)}
					error={errors.durationMinutes}
					helperText="How long the specialist is booked for."
					required
				/>
				{/* Duration End */}
				{/* Specialists Required Start */}
				<div className="sm:col-span-2">
					<Input
						label="Specialists at once (e.g. 2 for a four-hand massage)"
						type="number"
						inputMode="numeric"
						min={1}
						max={20}
						value={specialistsRequired}
						onChange={(event) => setSpecialistsRequired(event.target.value)}
						error={errors.specialistsRequired}
						helperText="Booked together for the whole service, at the price above. Customers pick who."
						required
					/>
				</div>
				{/* Specialists Required End */}
			</div>
			<div className="space-y-3">
				<div>
					<p className="text-sm font-medium">Who does it</p>
					<p className="text-sm text-muted-foreground">
						{specialistIds.length === 0
							? "None ticked: any specialist can do it."
							: Number(specialistsRequired) > specialistIds.length
								? `It takes ${specialistsRequired} at once: tick at least ${specialistsRequired}.`
								: "Only the ones ticked are booked for it."}
					</p>
				</div>
				{specialists.length ? (
					<div className="grid gap-3 sm:grid-cols-2">
						{specialists.map((specialist) => (
							<label
								key={specialist.id}
								className="flex items-center gap-2 text-sm">
								{/* Specialist Start */}
								<Checkbox
									checked={specialistIds.includes(specialist.id)}
									onCheckedChange={(checked) =>
										setSpecialistIds((current) =>
											checked === true
												? [...current, specialist.id]
												: current.filter((id) => id !== specialist.id)
										)
									}
								/>
								{/* Specialist End */}
								<Avatar className="size-6">
									<AvatarImage
										src={specialist.avatar ?? undefined}
										alt={specialist.name}
									/>
									<AvatarFallback className="text-[0.6rem]">
										{getInitials(specialist.name)}
									</AvatarFallback>
								</Avatar>
								{specialist.name}
							</label>
						))}
					</div>
				) : (
					<p className="text-sm text-muted-foreground">
						No specialists yet. Mark staff as specialists in Staff.
					</p>
				)}
				{errors.specialistIds && (
					<p className="text-sm text-destructive">{errors.specialistIds}</p>
				)}
			</div>
			{/* Category Start */}
			<SelectField
				label="Category"
				value={categoryId ?? NONE}
				onValueChange={(value) => {
					setCategoryId(value === NONE ? null : value)
					setSubcategoryId(null)
				}}
				error={errors.treatmentCategoryId}
				helperText={
					categories.length
						? undefined
						: "Add categories with the Add category button."
				}>
				<SelectItem value={NONE}>No category</SelectItem>
				{categories.map((category) => (
					<SelectItem
						key={category.id}
						value={category.id}>
						{category.name}
					</SelectItem>
				))}
			</SelectField>
			{/* Category End */}
			{/* Sub Category Start */}
			<SelectField
				label="Sub category (e.g. Massage, for Massage · Deep tissue)"
				value={subcategoryId ?? NONE}
				onValueChange={(value) =>
					setSubcategoryId(value === NONE ? null : value)
				}
				disabled={subcategories.length === 0}
				helperText={
					subcategories.length
						? undefined
						: categoryId
							? "This category has no sub categories. Add one with its Add sub category button."
							: "Pick a category first."
				}>
				<SelectItem value={NONE}>None</SelectItem>
				{subcategories.map((subcategory) => (
					<SelectItem
						key={subcategory.id}
						value={subcategory.id}>
						{subcategory.name}
					</SelectItem>
				))}
			</SelectField>
			{/* Sub Category End */}
			{/* Description Start */}
			<Textarea
				label="Description"
				value={description}
				rows={2}
				onChange={(event) => setDescription(event.target.value)}
				error={errors.description}
				helperText="What it involves, what it's good for, products used..."
			/>
			{/* Description End */}
			{/* Image Start */}
			<div className="space-y-2">
				<Label>Photo (optional)</Label>
				{pickedPhoto || (keepImage && treatment?.image) ? (
					<div className="flex items-center gap-3">
						<img
							src={pickedPhoto?.thumbnail ?? treatment?.image ?? ""}
							alt={name}
							className="size-20 rounded-lg object-cover"
						/>
						<Button
							type="button"
							variant="destructive"
							size="sm"
							onClick={() => {
								setPickedPhoto(null)
								setImageUploadId(null)
								setKeepImage(false)
							}}>
							<Trash2 className="size-4" />
							Remove photo
						</Button>
						<PhotoCredit
							credit={
								pickedPhoto
									? {
											name: pickedPhoto.photographer,
											url: "https://unsplash.com",
										}
									: treatment?.imageCredit
							}
						/>
					</div>
				) : (
					<>
						<PhotoSuggestions
							treatment={{
								name,
								category: category?.name,
								subcategory: subcategories.find(
									(subcategory) => subcategory.id === subcategoryId
								)?.name,
								description,
							}}
							results={photoSuggestions}
							onResults={setPhotoSuggestions}
							onPicked={(photo) => {
								setPickedPhoto(photo)
								setKeepImage(false)
							}}
						/>
						<FileUploader
							imagesOnly
							maxFiles={1}
							labelIdle='Or drop your own photo, or <span class="filepond--label-action">Browse</span>'
							onChange={(ids) => setImageUploadId(ids[0] ?? null)}
							onBusyChange={setUploading}
						/>
					</>
				)}
				{errors.imageUploadId && (
					<p className="text-xs text-destructive">{errors.imageUploadId}</p>
				)}
				<p className="text-xs text-muted-foreground">
					Services with a photo get booked more.
				</p>
			</div>
			{/* Image End */}
			<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
				<div>
					<Label htmlFor="treatment-is-available">Available</Label>
					<p className="text-xs text-muted-foreground">
						Customers can only book available services.
					</p>
				</div>
				{/* Is Available Start */}
				<Switch
					id="treatment-is-available"
					checked={isAvailable}
					onCheckedChange={setIsAvailable}
				/>
				{/* Is Available End */}
			</div>

			<div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
				{!treatment && (
					<Button
						type="button"
						disabled={disabled}
						onClick={() => onSubmit(payload(), true)}>
						Save and add another
					</Button>
				)}
				<Button
					type="submit"
					disabled={disabled}>
					{submitting ? "Saving..." : treatment ? "Save changes" : "Save"}
					{submitting && <Spinner />}
				</Button>
			</div>
		</form>
	)
}
