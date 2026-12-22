import { useState } from "react"
import {
	DragDropContext,
	Draggable,
	Droppable,
	type DropResult,
} from "@hello-pangea/dnd"
import { FolderPlus, Plus } from "lucide-react"
import HeroHeading from "@/components/hero-heading"
import HeroIcon from "@/components/hero-icon"
import TreatmentCategoryHeader from "@/components/treatments/TreatmentCategoryHeader"
import TreatmentRow from "@/components/treatments/TreatmentRow"
import TreatmentCategoryDialog, {
	type TreatmentCategoryDialogState,
} from "@/components/treatments/TreatmentCategoryDialog"
import TreatmentDialog, {
	type TreatmentDialogState,
} from "@/components/treatments/TreatmentDialog"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { SelectField, SelectItem } from "@/components/ui/select"
import { Skeleton } from "@/components/ui/skeleton"
import toast from "@/lib/toast"
import { cn } from "@/lib/utils"
import { errorMessage, type BusinessOption } from "@/queries/businesses"
import {
	useTreatmentMenu,
	useReorderTreatments,
	type Menu,
	type TreatmentCategory,
	type Treatment,
	type TreatmentReorder,
} from "@/queries/treatments"

/** The droppable holding the items without a category. */
const UNCATEGORISED = "uncategorised"

/** Drag type for a category's subcategories: "SUB:<category id>". */
const SUBCATEGORIES = "SUB:"

/** Every category and subcategory, in order. */
function everyCategory(menu: Menu): TreatmentCategory[] {
	return menu.categories.flatMap((category) => [
		category,
		...(category.subcategories ?? []),
	])
}

/** The menu with the dragged item or category moved where it was dropped. */
function moved(menu: Menu, result: DropResult): Menu | null {
	const { source, destination, type } = result

	if (
		!destination ||
		(source.droppableId === destination.droppableId &&
			source.index === destination.index)
	) {
		return null
	}

	const reordered = <T,>(list: T[]) => {
		const next = [...list]
		const [entry] = next.splice(source.index, 1)
		next.splice(destination.index, 0, entry)

		return next
	}

	if (type === "CATEGORY") {
		return { ...menu, categories: reordered(menu.categories) }
	}

	if (type.startsWith(SUBCATEGORIES)) {
		const parentId = type.slice(SUBCATEGORIES.length)

		return {
			...menu,
			categories: menu.categories.map((category) =>
				category.id === parentId
					? {
							...category,
							subcategories: reordered(category.subcategories ?? []),
						}
					: category
			),
		}
	}

	const listOf = (id: string) =>
		id === UNCATEGORISED
			? menu.uncategorised
			: (everyCategory(menu).find((category) => category.id === id)
					?.treatments ?? [])

	const from = [...listOf(source.droppableId)]
	const [item] = from.splice(source.index, 1)
	const to =
		source.droppableId === destination.droppableId
			? from
			: [...listOf(destination.droppableId)]
	const toCategory = everyCategory(menu).find(
		(category) => category.id === destination.droppableId
	)

	to.splice(destination.index, 0, {
		...item,
		treatmentCategoryId: toCategory?.id ?? null,
		category: toCategory?.name ?? null,
	})

	const withItems = (category: TreatmentCategory): TreatmentCategory => ({
		...category,
		treatments:
			category.id === destination.droppableId
				? to
				: category.id === source.droppableId
					? from
					: category.treatments,
	})

	return {
		categories: menu.categories.map((category) => ({
			...withItems(category),
			subcategories: category.subcategories?.map(withItems),
		})),
		uncategorised:
			destination.droppableId === UNCATEGORISED
				? to
				: source.droppableId === UNCATEGORISED
					? from
					: menu.uncategorised,
	}
}

/** What a drag saves: the new booking of the list it landed in. */
function reorderFor(next: Menu, result: DropResult): TreatmentReorder {
	const destination = result.destination?.droppableId ?? ""

	if (result.type === "CATEGORY") {
		return {
			type: "categories",
			ids: next.categories.map((category) => category.id),
		}
	}

	if (result.type.startsWith(SUBCATEGORIES)) {
		const parentId = result.type.slice(SUBCATEGORIES.length)

		return {
			type: "categories",
			ids: (
				next.categories.find((category) => category.id === parentId)
					?.subcategories ?? []
			).map((subcategory) => subcategory.id),
		}
	}

	return {
		type: "items",
		treatmentCategoryId: destination === UNCATEGORISED ? null : destination,
		ids: (destination === UNCATEGORISED
			? next.uncategorised
			: (everyCategory(next).find((category) => category.id === destination)
					?.treatments ?? [])
		).map((treatment) => treatment.id),
	}
}

function ItemList({
	droppableId,
	items,
	onEdit,
	emptyText,
	className,
}: {
	droppableId: string
	items: Treatment[]
	onEdit: (treatment: Treatment) => void
	emptyText: string
	className?: string
}) {
	return (
		<Droppable
			droppableId={droppableId}
			type="ITEM">
			{(provided, snapshot) => (
				<div
					ref={provided.innerRef}
					{...provided.droppableProps}
					className={cn(
						"min-h-12 divide-y rounded-lg transition-colors",
						snapshot.isDraggingOver && "bg-primary/5",
						className
					)}>
					{items.map((treatment, index) => (
						<Draggable
							key={treatment.id}
							draggableId={treatment.id}
							index={index}>
							{(draggable, draggableSnapshot) => (
								<div
									ref={draggable.innerRef}
									{...draggable.draggableProps}>
									<TreatmentRow
										treatment={treatment}
										dragHandleProps={draggable.dragHandleProps}
										isDragging={draggableSnapshot.isDragging}
										onEdit={onEdit}
									/>
								</div>
							)}
						</Draggable>
					))}
					{provided.placeholder}
					{items.length === 0 && !snapshot.isDraggingOver && (
						<p className="py-3 text-sm text-muted-foreground">{emptyText}</p>
					)}
				</div>
			)}
		</Droppable>
	)
}

/**
 * A category's subcategories (Rice, Spaghetti under Main course), each with
 * its services, dragged into order inside the category's card.
 */
function Subcategories({
	category,
	onAdd,
	onEdit,
}: {
	category: TreatmentCategory
	onAdd: (treatmentCategoryId: string) => void
	onEdit: (treatment: Treatment) => void
}) {
	const subcategories = category.subcategories ?? []

	if (subcategories.length === 0) {
		return null
	}

	return (
		<Droppable
			droppableId={`${SUBCATEGORIES}${category.id}`}
			type={`${SUBCATEGORIES}${category.id}`}>
			{(provided) => (
				<div
					ref={provided.innerRef}
					{...provided.droppableProps}>
					{subcategories.map((subcategory, index) => (
						<Draggable
							key={subcategory.id}
							draggableId={subcategory.id}
							index={index}>
							{(draggable, snapshot) => (
								<div
									ref={draggable.innerRef}
									{...draggable.draggableProps}
									className="pb-3">
									<div
										className={cn(
											"rounded-lg border bg-muted/30 p-3",
											snapshot.isDragging &&
												"bg-card shadow-lg ring-1 ring-primary/40",
											!subcategory.isAvailable && "opacity-70"
										)}>
										<TreatmentCategoryHeader
											treatmentCategory={subcategory}
											dragHandleProps={draggable.dragHandleProps}
											onAdd={onAdd}
										/>
										<ItemList
											droppableId={subcategory.id}
											items={subcategory.treatments}
											onEdit={onEdit}
											emptyText="Nothing here yet. Drag a service in or tap Add service."
											className="mt-3 border bg-card px-3"
										/>
									</div>
								</div>
							)}
						</Draggable>
					))}
					{provided.placeholder}
				</div>
			)}
		</Droppable>
	)
}

type Props = {
	businessId: string
	businesses: BusinessOption[]
	onBusinessChange: (businessId: string) => void
	/** Opens the add category dialog straight away (after adding a business). */
	startAdding?: boolean
}

/**
 * A business's services as customers see them: a card per category in order,
 * services in order inside them. Everything is dragged into place and edited
 * without leaving the page.
 */
export default function TreatmentBoard({
	businessId,
	businesses,
	onBusinessChange,
	startAdding = false,
}: Props) {
	const { data: menu, isLoading } = useTreatmentMenu(businessId)
	const reorderTreatments = useReorderTreatments(businessId)
	const [search, setSearch] = useState("")
	const [categoryDialog, setCategoryDialog] = useState<TreatmentCategoryDialogState>(
		startAdding ? { parent: null } : null
	)
	const [itemDialog, setItemDialog] = useState<TreatmentDialogState>(null)

	const categories = menu?.categories ?? []
	const uncategorised = menu?.uncategorised ?? []
	const allItems = [
		...(menu ? everyCategory(menu) : []).flatMap(
			(category) => category.treatments
		),
		...uncategorised,
	]
	const addItemTo = (treatmentCategoryId: string) =>
		setItemDialog({ mode: "create", treatmentCategoryId })
	const switchedOff = allItems.filter((treatment) => !treatment.isAvailable).length
	const query = search.trim().toLowerCase()
	const matches = allItems.filter((treatment) =>
		treatment.name.toLowerCase().includes(query)
	)

	const edit = (treatment: Treatment) => setItemDialog({ mode: "edit", treatment })

	const onDragEnd = (result: DropResult) => {
		const next = menu && moved(menu, result)

		if (!next) {
			return
		}

		reorderTreatments.mutate(
			{ menu: next, change: reorderFor(next, result) },
			{
				onError: (error) =>
					toast.error("Couldn't move that", {
						description: errorMessage(error, "Please try again."),
					}),
			}
		)
	}

	return (
		<div className="space-y-6">
			{/* Total Start */}
			<Card className="overflow-hidden">
				<CardContent className="flex items-center justify-between gap-4">
					<div className="flex gap-8">
						<HeroHeading
							heading="Services"
							data={allItems.length}
						/>
						<HeroHeading
							heading="Switched off"
							data={switchedOff}
						/>
					</div>
					<HeroIcon icon="UtensilsCrossed" />
				</CardContent>
			</Card>
			{/* Total End */}

			<Card className="overflow-hidden">
				<CardHeader className="pb-4">
					<div className="flex flex-wrap items-center justify-between gap-3">
						<CardTitle>Services</CardTitle>
						<div className="flex gap-2">
							<Button
								size="sm"
								onClick={() => setCategoryDialog({ parent: null })}>
								<FolderPlus className="size-4" />
								Add category
							</Button>
							<Button
								size="sm"
								onClick={() => setItemDialog({ mode: "create" })}>
								<Plus className="size-4" />
								Add service
							</Button>
						</div>
					</div>
				</CardHeader>
				<CardContent>
					<div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
						{businesses.length > 1 && (
							<>
								{/* Business Start */}
								<SelectField
									label="Business"
									value={businessId}
									onValueChange={onBusinessChange}>
									{businesses.map((business) => (
										<SelectItem
											key={business.id}
											value={business.id}>
											{business.name}
										</SelectItem>
									))}
								</SelectField>
								{/* Business End */}
							</>
						)}
						{/* Search Start */}
						<Input
							type="search"
							label="Search services"
							value={search}
							onChange={(event) => setSearch(event.target.value)}
						/>
						{/* Search End */}
					</div>
				</CardContent>
			</Card>

			{isLoading ? (
				<div className="space-y-4">
					{Array.from({ length: 3 }).map((_, index) => (
						<Skeleton
							key={index}
							className="h-40 w-full rounded-xl"
						/>
					))}
				</div>
			) : query ? (
				<Card>
					<CardContent>
						{matches.length ? (
							<div className="divide-y">
								{matches.map((treatment) => (
									<TreatmentRow
										key={treatment.id}
										treatment={treatment}
										onEdit={edit}
									/>
								))}
							</div>
						) : (
							<p className="py-8 text-center text-sm text-muted-foreground">
								No service matches "{search.trim()}".
							</p>
						)}
					</CardContent>
				</Card>
			) : allItems.length === 0 && categories.length === 0 ? (
				<Card>
					<CardContent className="space-y-2 py-10 text-center">
						<p className="text-sm text-muted-foreground">
							No services yet. Add a category such as Massages or Facials,
							then the services you offer.
						</p>
					</CardContent>
				</Card>
			) : (
				<DragDropContext onDragEnd={onDragEnd}>
					<Droppable
						droppableId="categories"
						type="CATEGORY">
						{(provided) => (
							<div
								ref={provided.innerRef}
								{...provided.droppableProps}>
								{categories.map((category, index) => (
									<Draggable
										key={category.id}
										draggableId={category.id}
										index={index}>
										{(draggable, snapshot) => (
											// Spacing as padding, not margin, so the drag
											// library measures each card correctly.
											<div
												ref={draggable.innerRef}
												{...draggable.draggableProps}
												className="pb-6">
												<Card
													className={cn(
														"gap-3",
														snapshot.isDragging &&
															"shadow-lg ring-1 ring-primary/40",
														!category.isAvailable && "opacity-70"
													)}>
													<CardHeader>
														<TreatmentCategoryHeader
															treatmentCategory={category}
															dragHandleProps={draggable.dragHandleProps}
															onAdd={addItemTo}
															onAddSubcategory={() =>
																setCategoryDialog({ parent: category })
															}
														/>
													</CardHeader>
													<CardContent className="space-y-3">
														<ItemList
															droppableId={category.id}
															items={category.treatments}
															onEdit={edit}
															emptyText={
																category.subcategories?.length
																	? ""
																	: "Nothing here yet. Drag a service in or tap Add service."
															}
														/>
														<Subcategories
															category={category}
															onAdd={addItemTo}
															onEdit={edit}
														/>
													</CardContent>
												</Card>
											</div>
										)}
									</Draggable>
								))}
								{provided.placeholder}
							</div>
						)}
					</Droppable>
					{uncategorised.length > 0 && (
						<Card className="gap-3">
							<CardHeader>
								<div className="flex items-center justify-between gap-2">
									<p className="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
										Uncategorised
									</p>
									<Button
										size="sm"
										aria-label="Add service without a category"
										onClick={() => setItemDialog({ mode: "create" })}>
										<Plus className="size-4" />
										<span className="hidden sm:inline">Add service</span>
									</Button>
								</div>
							</CardHeader>
							<CardContent>
								<ItemList
									droppableId={UNCATEGORISED}
									items={uncategorised}
									onEdit={edit}
									emptyText=""
								/>
							</CardContent>
						</Card>
					)}
				</DragDropContext>
			)}

			<TreatmentCategoryDialog
				state={categoryDialog}
				businessId={businessId}
				onClose={() => setCategoryDialog(null)}
			/>
			<TreatmentDialog
				state={itemDialog}
				businessId={businessId}
				categories={categories}
				onClose={() => setItemDialog(null)}
			/>
		</div>
	)
}
