import { useState, type FormEvent } from "react"
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query"
import { CalendarOff, Trash2 } from "lucide-react"
import ConfirmButton from "@/components/businesses/ConfirmButton"
import { Button } from "@/components/ui/button"
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card"
import { Input } from "@/components/ui/input"
import { Spinner } from "@/components/ui/spinner"
import Axios from "@/lib/axios"
import { startsAtText } from "@/lib/booking-time"
import toast from "@/lib/toast"
import {
	errorMessage,
	fieldErrors,
	type FieldErrors,
	type MutationResponse,
} from "@/queries/businesses"

type TimeOff = {
	id: string
	startsAt: string
	endsAt: string
	reason: string | null
}

/** "2027-01-05T09:00" typed in a datetime input, as Nairobi time. */
const nairobi = (local: string) => `${local}:00+03:00`

/**
 * A specialist's leave, sick days and other time they can't be booked:
 * what's coming up, adding more and removing it.
 */
export default function SpecialistTimeOff({ staffId }: { staffId: string }) {
	const queryClient = useQueryClient()
	const [startsAt, setStartsAt] = useState("")
	const [endsAt, setEndsAt] = useState("")
	const [reason, setReason] = useState("")
	const [errors, setErrors] = useState<FieldErrors>({})

	const queryKey = ["staff", staffId, "time-offs"]

	const { data: timeOffs = [] } = useQuery({
		queryKey,
		queryFn: () =>
			Axios.get<{ data: TimeOff[] }>(`api/staff/${staffId}/time-offs`).then(
				(res) => res.data.data
			),
	})

	const onSaved = (response: MutationResponse<TimeOff>) => {
		toast.success(response.message)
		queryClient.invalidateQueries({ queryKey })
		// The time is free again, or taken, on the booking page.
		queryClient.invalidateQueries({ queryKey: ["public"] })
	}

	const addTimeOff = useMutation({
		mutationFn: () =>
			Axios.post<MutationResponse<TimeOff>>(`api/staff/${staffId}/time-offs`, {
				startsAt: nairobi(startsAt),
				endsAt: nairobi(endsAt),
				reason,
			}).then((res) => res.data),
		onSuccess: (response) => {
			onSaved(response)
			setStartsAt("")
			setEndsAt("")
			setReason("")
		},
		onError: (error) => {
			setErrors(fieldErrors(error))
			toast.error("Couldn't add the time off", {
				description: errorMessage(error, "Please check the dates."),
			})
		},
	})

	const removeTimeOff = useMutation({
		mutationFn: (id: string) =>
			Axios.delete<MutationResponse<TimeOff>>(
				`api/staff/${staffId}/time-offs/${id}`
			).then((res) => res.data),
		onSuccess: onSaved,
		onError: (error) =>
			toast.error("Couldn't remove the time off", {
				description: errorMessage(error, "Please try again."),
			}),
	})

	const onSubmit = (event: FormEvent) => {
		event.preventDefault()
		setErrors({})
		addTimeOff.mutate()
	}

	return (
		<Card className="mx-auto max-w-3xl">
			<CardHeader>
				<CardTitle className="flex items-center gap-2">
					<CalendarOff className="size-5 text-primary" />
					Time off
				</CardTitle>
				<p className="text-sm text-muted-foreground">
					Customers can't book them during their time off. Bookings already made
					then stay, so move or cancel them yourself.
				</p>
			</CardHeader>
			<CardContent className="space-y-6">
				{timeOffs.length > 0 && (
					<ul className="divide-y rounded-lg border">
						{timeOffs.map((timeOff) => (
							<li
								key={timeOff.id}
								className="flex items-center justify-between gap-3 p-3 text-sm">
								<div>
									<p className="font-medium">
										{startsAtText(timeOff.startsAt)} –{" "}
										{startsAtText(timeOff.endsAt)}
									</p>
									{timeOff.reason && (
										<p className="text-muted-foreground">{timeOff.reason}</p>
									)}
								</div>
								<ConfirmButton
									title="Remove this time off?"
									description="Customers can book them then again."
									confirmText="Remove"
									size="icon"
									aria-label="Remove time off"
									disabled={removeTimeOff.isPending}
									onConfirm={() => removeTimeOff.mutate(timeOff.id)}>
									<Trash2 className="size-4" />
								</ConfirmButton>
							</li>
						))}
					</ul>
				)}

				<form
					onSubmit={onSubmit}
					className="space-y-4">
					<div className="grid gap-4 sm:grid-cols-2">
						{/* Starts At Start */}
						<Input
							label="From"
							type="datetime-local"
							value={startsAt}
							onChange={(event) => setStartsAt(event.target.value)}
							error={errors.startsAt}
							required
						/>
						{/* Starts At End */}
						{/* Ends At Start */}
						<Input
							label="Until"
							type="datetime-local"
							value={endsAt}
							min={startsAt || undefined}
							onChange={(event) => setEndsAt(event.target.value)}
							error={errors.endsAt}
							required
						/>
						{/* Ends At End */}
					</div>
					{/* Reason Start */}
					<Input
						label="Reason (optional, e.g. annual leave)"
						value={reason}
						onChange={(event) => setReason(event.target.value)}
						error={errors.reason}
					/>
					{/* Reason End */}
					<div className="flex justify-end">
						<Button
							type="submit"
							disabled={addTimeOff.isPending || !startsAt || !endsAt}>
							Add time off
							{addTimeOff.isPending && <Spinner />}
						</Button>
					</div>
				</form>
			</CardContent>
		</Card>
	)
}
