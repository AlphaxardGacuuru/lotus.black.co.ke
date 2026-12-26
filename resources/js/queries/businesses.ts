import { isAxiosError } from "axios"
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import Axios from "@/lib/axios"
import type { OpeningHours } from "@/lib/opening-hours"
import type { PageMeta } from "@/queries/super"

export type Paginated<T> = { data: T[]; meta: PageMeta }

/** Laravel's `{status, message, data}` mutation response. */
export type MutationResponse<T> = {
	status: boolean
	message: string
	data: T
}

/** The 422 body's first validation errors, keyed by field. */
export type FieldErrors = Record<string, string>

/** The response message for a failed request, else a fallback. */
export function errorMessage(error: unknown, fallback: string): string {
	if (isAxiosError<{ message?: string }>(error)) {
		return error.response?.data?.message ?? fallback
	}

	return fallback
}

/** `{field: first message}` from a 422 validation response. */
export function fieldErrors(error: unknown): FieldErrors {
	if (!isAxiosError<{ errors?: Record<string, string[]> }>(error)) {
		return {}
	}

	const errors = error.response?.data?.errors ?? {}

	return Object.fromEntries(
		Object.entries(errors).map(([field, messages]) => [field, messages[0]])
	)
}

export type Business = {
	id: string
	userId: string
	ownerName?: string | null
	name: string
	slug: string
	/** The booking page customers book from. */
	url: string
	location: string
	phone: string
	description: string | null
	offersOnSite: boolean
	offersHomeVisits: boolean
	homeVisitFee: number
	/** Kept free before and after each home visit. */
	homeVisitTravelMinutes: number
	/** Customers pick their specialist, or the business's free ones are assigned. */
	specialistSelection: "customer" | "assigned"
	/** Shown to customers before they book. */
	cancellationPolicy: string | null
	/** Customers can cancel themselves until this many hours before. */
	cancellationNoticeHours: number
	/** The owner's "taking bookings" switch. */
	isOpen: boolean
	/** Working days and hours; null for none set (the switch decides). */
	openingHours: OpeningHours | null
	/** The switch is on and it's within today's hours. */
	isOpenNow: boolean
	/** When it next opens by its hours, if it's closed now. */
	opensAt: string | null
	treatmentsCount?: number
	openBookingsCount?: number
	createdAt: string
}

export type BusinessOption = Pick<Business, "id" | "name" | "slug">

/** The body the business create and edit forms send. */
export type BusinessPayload = {
	name: string
	location: string
	phone: string
	description: string
	offersOnSite: boolean
	offersHomeVisits: boolean
	homeVisitFee: number
	/** Kept free before and after each home visit. */
	homeVisitTravelMinutes: number
	/** Customers pick their specialist, or the business's free ones are assigned. */
	specialistSelection: "customer" | "assigned"
	/** Shown to customers before they book. */
	cancellationPolicy: string
	/** Customers can cancel themselves until this many hours before. */
	cancellationNoticeHours: number
	isOpen: boolean
	openingHours: OpeningHours | null
}

/**
 * The business id filter for list requests: the business picked in the
 * header, else every business (the server limits it to the user's own).
 */
export function businessFilter(selectedBusinessId: string): string | undefined {
	return selectedBusinessId && selectedBusinessId !== "All" ? selectedBusinessId : undefined
}

// ─── Queries ─────────────────────────────────────────────────────────────────

export type BusinessListParams = {
	businessId?: string
	name?: string
	page?: number
	perPage?: number
}

export function useBusinesses(params: BusinessListParams) {
	return useQuery({
		queryKey: ["businesses", "list", params],
		queryFn: () =>
			Axios.get<Paginated<Business>>("api/businesses", {
				params: {
					...params,
					name: params.name || undefined,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}

export function useBusinessOptions({ enabled = true }: { enabled?: boolean } = {}) {
	return useQuery({
		queryKey: ["businesses", "options"],
		queryFn: () =>
			Axios.get<{ data: BusinessOption[] }>("api/businesses", {
				params: { idAndName: true },
			}).then((res) => res.data.data),
		staleTime: 60 * 1000,
		enabled,
	})
}

export function useBusiness(id: string | undefined) {
	return useQuery({
		queryKey: ["businesses", "show", id],
		queryFn: () =>
			Axios.get<{ data: Business }>(`api/businesses/${id}`).then((res) => res.data.data),
		enabled: !!id,
	})
}

/** Refresh every business list, the header picker and the auth user. */
function useInvalidateBusinesses() {
	const queryClient = useQueryClient()

	return () => {
		queryClient.invalidateQueries({ queryKey: ["businesses"] })
		queryClient.invalidateQueries({ queryKey: ["auth"] })
	}
}

export function useCreateBusiness() {
	const invalidate = useInvalidateBusinesses()

	return useMutation({
		mutationFn: (payload: BusinessPayload) =>
			Axios.post<MutationResponse<Business>>("api/businesses", payload).then(
				(res) => res.data
			),
		onSuccess: invalidate,
	})
}

export function useUpdateBusiness(id: string) {
	const invalidate = useInvalidateBusinesses()

	return useMutation({
		mutationFn: (payload: Partial<BusinessPayload>) =>
			Axios.put<MutationResponse<Business>>(`api/businesses/${id}`, payload).then(
				(res) => res.data
			),
		onSuccess: invalidate,
	})
}

export function useDeleteBusiness() {
	const queryClient = useQueryClient()

	return useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<{ id: string }>>(`api/businesses/${id}`).then(
				(res) => res.data
			),
		onSuccess: (_response, id) => {
			// Forget the deleted business instead of refetching it (404).
			queryClient.removeQueries({ queryKey: ["businesses", "show", id] })
			queryClient.invalidateQueries({ queryKey: ["businesses"] })
			queryClient.invalidateQueries({ queryKey: ["treatments"] })
			queryClient.invalidateQueries({ queryKey: ["bookings"] })
			queryClient.invalidateQueries({ queryKey: ["auth"] })
		},
	})
}

// ─── Staff ───────────────────────────────────────────────────────────────────

export type BusinessStaff = {
	id: string
	userId: string
	name: string
	avatar: string | null
	email: string
	phone: string | null
	businessId: string
	/** Booked for treatments. */
	isSpecialist: boolean
	/** The services they're ticked for; services nobody is ticked for are done by anyone. */
	treatmentIds: string[]
	/** Their own hours, or null for the business's. */
	workingHours: OpeningHours | null
	roleNames: string[]
	createdAt: string
}

/** The specialists on a business (every business the user manages without one), for the calendar's columns. */
export function useSpecialists(businessId: string | undefined) {
	return useQuery({
		queryKey: ["staff", "specialists", businessId ?? "all"],
		queryFn: () =>
			Axios.get<Paginated<BusinessStaff>>("api/staff", {
				params: { businessId, isSpecialist: 1, perPage: 100 },
			}).then((res) => res.data.data),
	})
}

export function useBusinessStaff(
	businessId: string | undefined,
	name: string,
	page = 1,
	roleId?: string,
	perPage = 20
) {
	return useQuery({
		queryKey: ["staff", businessId ?? "all", name, page, roleId, perPage],
		queryFn: () =>
			Axios.get<Paginated<BusinessStaff>>("api/staff", {
				params: {
					businessId,
					name: name || undefined,
					page,
					roleId,
					perPage,
				},
			}).then((res) => res.data),
		placeholderData: (previous) => previous,
	})
}
