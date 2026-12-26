import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { MutationResponse, Paginated } from "@/queries/businesses"

export type Treatment = {
	id: string
	businessId: string
	businessName?: string | null
	treatmentCategoryId: string | null
	category: string | null
	name: string
	description: string | null
	image: string | null
	/** The photographer of a photo picked from Unsplash. */
	imageCredit: ImageCredit | null
	price: number
	durationMinutes: number
	/** How many specialists it takes at once (two for a four-hand massage). */
	specialistsRequired: number
	/** The specialists (staff ids) who do it; empty when any of them do. */
	specialistIds?: string[]
	position: number
	isAvailable: boolean
	createdAt: string
}

/** Unsplash's terms: a photo from there credits its photographer. */
export type ImageCredit = { name: string; url: string }

export type TreatmentCategory = {
	id: string
	businessId: string
	/** The category it sits under, for a subcategory (one level deep). */
	parentId: string | null
	name: string
	position: number
	isAvailable: boolean
	treatments: Treatment[]
	/** Only on top-level categories. */
	subcategories?: TreatmentCategory[]
}

/** A business's whole menu, as the owner arranged it. */
export type Menu = {
	categories: TreatmentCategory[]
	uncategorised: Treatment[]
}

export type TreatmentListParams = {
	businessId?: string
	search?: string
	page?: number
	perPage?: number
}

/** Every menu query starts with this, so any change refreshes them all. */
const TREATMENTS_KEY = "treatments"

const treatmentMenuKey = (businessId: string | undefined) => [
	TREATMENTS_KEY,
	"menu",
	businessId,
]

export function useTreatments(params: TreatmentListParams) {
	return useQuery({
		queryKey: [TREATMENTS_KEY, "list", params],
		queryFn: () =>
			Axios.get<Paginated<Treatment>>("api/treatments", {
				params: {
					...params,
					search: params.search || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useTreatmentMenu(businessId: string | undefined) {
	return useQuery({
		queryKey: treatmentMenuKey(businessId),
		queryFn: () =>
			Axios.get<{ data: TreatmentCategory[]; uncategorised: Treatment[] }>(
				"api/treatment-categories",
				{ params: { businessId } }
			).then(
				(res): Menu => ({
					categories: res.data.data,
					uncategorised: res.data.uncategorised,
				})
			),
		enabled: !!businessId,
	})
}

/** The body the add and edit forms send. */
export type TreatmentPayload = {
	businessId: string
	name: string
	/** A category or subcategory, or null for none. */
	treatmentCategoryId: string | null
	description: string
	price: number
	durationMinutes: number
	specialistsRequired: number
	/** The specialists (staff ids) who do it; empty for any of them. */
	specialistIds: string[]
	isAvailable: boolean
	/** A photo uploaded through FileUploader, for the item to claim. */
	imageUploadId?: number | null
	/** A photo picked from the AI's suggestions ("unsplash:abc123"). */
	suggestedPhotoId?: string | null
	removeImage?: boolean
}

export function useCreateTreatment() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: TreatmentPayload) =>
			Axios.post<MutationResponse<Treatment>>("api/treatments", payload).then(
				(res) => res.data
			),
		onSuccess: () => {
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] })
			// Staff show the services they do.
			queryClient.invalidateQueries({ queryKey: ["staff"] })
		},
	})
}

export function useUpdateTreatment() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({
			id,
			...payload
		}: Partial<TreatmentPayload> & { id: string }) =>
			Axios.put<MutationResponse<Treatment>>(
				`api/treatments/${id}`,
				payload
			).then((res) => res.data),
		onSuccess: () => {
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] })
			// Staff show the services they do.
			queryClient.invalidateQueries({ queryKey: ["staff"] })
		},
	})
}

export function useDuplicateTreatment() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.post<MutationResponse<Treatment>>(
				`api/treatments/${id}/duplicate`
			).then((res) => res.data),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] }),
	})
}

export function useDeleteTreatment() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(
				`api/treatments/${id}`
			).then((res) => res.data),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] }),
	})
}

export function useCreateTreatmentCategory() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (payload: {
			businessId: string
			name: string
			parentId?: string | null
		}) =>
			Axios.post<MutationResponse<TreatmentCategory>>(
				"api/treatment-categories",
				payload
			).then((res) => res.data),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] }),
	})
}

export function useUpdateTreatmentCategory() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({
			id,
			...payload
		}: {
			id: string
			name?: string
			isAvailable?: boolean
		}) =>
			Axios.put<MutationResponse<TreatmentCategory>>(
				`api/treatment-categories/${id}`,
				payload
			).then((res) => res.data),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] }),
	})
}

export function useDeleteTreatmentCategory() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(
				`api/treatment-categories/${id}`
			).then((res) => res.data),
		onSuccess: () =>
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] }),
	})
}

/**
 * A drag's result: the categories in their new order, or the items of the
 * list an item was dropped in (null for no category).
 */
export type TreatmentReorder =
	| { type: "categories"; ids: string[] }
	| { type: "items"; treatmentCategoryId: string | null; ids: string[] }

/**
 * Saves a drag. The menu shows its new order straight away and goes back
 * if the save fails.
 */
export function useReorderTreatments(businessId: string | undefined) {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: ({ change }: { change: TreatmentReorder; menu: Menu }) =>
			change.type === "categories"
				? Axios.put("api/treatment-categories/reorder", {
						businessId,
						ids: change.ids,
					})
				: Axios.put("api/treatments/reorder", {
						businessId,
						treatmentCategoryId: change.treatmentCategoryId,
						ids: change.ids,
					}),
		onMutate: async ({ menu }) => {
			await queryClient.cancelQueries({ queryKey: treatmentMenuKey(businessId) })
			const previous = queryClient.getQueryData<Menu>(treatmentMenuKey(businessId))
			queryClient.setQueryData(treatmentMenuKey(businessId), menu)

			return { previous }
		},
		onError: (_error, _variables, context) =>
			queryClient.setQueryData(treatmentMenuKey(businessId), context?.previous),
		onSettled: () =>
			queryClient.invalidateQueries({ queryKey: [TREATMENTS_KEY] }),
	})
}

/** A photo from Unsplash, suggested for a service. */
export type SuggestedPhoto = {
	/** "unsplash:abc123". */
	id: string
	thumbnail: string
	photographer: string
}

/** The AI's searches for a service and the photos they found. */
export type PhotoSuggestionResults = {
	queries: string[]
	photos: SuggestedPhoto[]
}

/** The AI's searches for the service and the photos they found. */
export function useSuggestPhotos() {
	return useMutation({
		mutationFn: (treatment: {
			name: string
			category?: string | null
			subcategory?: string | null
			description?: string | null
		}) =>
			Axios.post<{ data: PhotoSuggestionResults }>(
				"api/treatments/photos/suggest",
				treatment
			).then((res) => res.data.data),
	})
}
