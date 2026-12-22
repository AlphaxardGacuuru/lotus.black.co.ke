import { Copy } from "lucide-react"
import { Button } from "@/components/ui/button"
import { Input } from "@/components/ui/input"
import { Label } from "@/components/ui/label"
import { Switch } from "@/components/ui/switch"
import {
	DAY_NAMES,
	DAYS,
	DEFAULT_HOURS,
	type Day,
	type DayHours,
	type OpeningHours,
} from "@/lib/opening-hours"
import type { FieldErrors } from "@/queries/businesses"

type Props = {
	value: OpeningHours | null
	onChange: (value: OpeningHours | null) => void
	errors: FieldErrors
	/** The request field its errors come back under; a specialist's is "workingHours". */
	field?: string
	/** What the switch says when on and when off. */
	hint?: { on: string; off: string }
}

const BUSINESS_HINT = {
	on: "Customers can only book within these hours, while Taking bookings is on.",
	off: "Off: bookings run 08:00 to 20:00 every day, while Taking bookings is on.",
}

/**
 * Working days and hours. Off means no set hours: the business's defaults (or,
 * for a specialist, the business's hours); on, bookings fit within each day's.
 */
export default function OpeningHoursField({
	value,
	onChange,
	errors,
	field = "openingHours",
	hint = BUSINESS_HINT,
}: Props) {
	const setDay = (day: Day, hours: DayHours | null) =>
		value && onChange({ ...value, [day]: hours })

	const firstWorkingDay = value
		? DAYS.find((day) => value[day] !== null)
		: undefined

	return (
		<div className="space-y-4">
			<div className="flex items-center justify-between gap-4 rounded-lg border p-3">
				<div>
					<Label htmlFor={`${field}-has-hours`}>Working days and hours</Label>
					<p className="text-xs text-muted-foreground">
						{value ? hint.on : hint.off}
					</p>
				</div>
				{/* Has Hours Start */}
				<Switch
					id={`${field}-has-hours`}
					checked={!!value}
					onCheckedChange={(on) => onChange(on ? DEFAULT_HOURS : null)}
				/>
				{/* Has Hours End */}
			</div>

			{value && (
				<div className="space-y-3">
					{DAYS.map((day) => {
						const hours = value[day]

						return (
							<div
								key={day}
								className="grid grid-cols-[7rem_auto] items-center gap-3 sm:grid-cols-[7rem_auto_1fr]">
								<div className="flex items-center gap-2">
									{/* Day Start */}
									<Switch
										id={`${field}-day-${day}`}
										checked={!!hours}
										onCheckedChange={(on) =>
											setDay(day, on ? { open: "08:00", close: "20:00" } : null)
										}
									/>
									{/* Day End */}
									<Label htmlFor={`${field}-day-${day}`}>
										{DAY_NAMES[day]}
									</Label>
								</div>
								{hours ? (
									<div className="col-span-2 grid grid-cols-2 gap-2 sm:col-span-1 sm:w-70">
										{/* Opens Start */}
										<Input
											type="time"
											label="Opens (e.g. 08:00)"
											className="pr-2"
											value={hours.open}
											onChange={(event) =>
												setDay(day, { ...hours, open: event.target.value })
											}
											error={errors[`${field}.${day}.open`]}
										/>
										{/* Opens End */}
										{/* Closes Start */}
										<Input
											type="time"
											label="Closes (e.g. 20:00)"
											className="pr-2"
											value={hours.close}
											onChange={(event) =>
												setDay(day, { ...hours, close: event.target.value })
											}
											error={errors[`${field}.${day}.close`]}
										/>
										{/* Closes End */}
									</div>
								) : (
									<p className="text-sm text-muted-foreground">Closed</p>
								)}
							</div>
						)
					})}
					<p className="text-xs text-muted-foreground">
						Closing earlier than opening (18:00 to 02:00) runs past midnight.
					</p>
					{firstWorkingDay && (
						<Button
							type="button"
							size="sm"
							onClick={() =>
								onChange(
									Object.fromEntries(
										DAYS.map((day) => [
											day,
											value[day] ? { ...value[firstWorkingDay]! } : null,
										])
									) as OpeningHours
								)
							}>
							<Copy className="size-4" />
							Use {DAY_NAMES[firstWorkingDay]}'s hours on every working day
						</Button>
					)}
				</div>
			)}
		</div>
	)
}
