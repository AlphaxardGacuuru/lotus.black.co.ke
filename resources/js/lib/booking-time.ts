/** Businesses are in Nairobi, so bookings are shown in Nairobi time wherever the viewer is. */
export const TIME_ZONE = "Africa/Nairobi"

/** "1 h 30 min", "45 min", "2 h". */
export function durationText(minutes: number): string {
	const hours = Math.floor(minutes / 60)
	const rest = minutes % 60

	return (
		[hours > 0 && `${hours} h`, rest > 0 && `${rest} min`]
			.filter(Boolean)
			.join(" ") || "0 min"
	)
}

/** "2027-01-05": the Nairobi date of an instant (today without one). */
export function nairobiDate(date: Date | string = new Date()): string {
	return new Date(date).toLocaleDateString("en-CA", { timeZone: TIME_ZONE })
}

/** The Nairobi date `days` after a Y-m-d date. */
export function addDays(date: string, days: number): string {
	const [year, month, day] = date.split("-").map(Number)

	return new Date(Date.UTC(year, month - 1, day + days))
		.toISOString()
		.slice(0, 10)
}

/** The bookable dates from today, `count` of them. */
export function upcomingDates(count: number): string[] {
	const today = nairobiDate()

	return Array.from({ length: count }, (_, index) => addDays(today, index))
}

/** "Tue" and "5 Jan" for a Y-m-d date, for a day picker. */
export function dayParts(date: string): { weekday: string; day: string } {
	const noon = new Date(`${date}T12:00:00+03:00`)

	return {
		weekday: noon.toLocaleDateString("en-KE", {
			weekday: "short",
			timeZone: TIME_ZONE,
		}),
		day: noon.toLocaleDateString("en-KE", {
			day: "numeric",
			month: "short",
			timeZone: TIME_ZONE,
		}),
	}
}

/** "14:00" in Nairobi. */
export function timeText(at: string): string {
	return new Date(at).toLocaleTimeString("en-KE", {
		hour: "2-digit",
		minute: "2-digit",
		hour12: false,
		timeZone: TIME_ZONE,
	})
}

/** "Tue 5 Jan, 14:00" in Nairobi, or "Today, 14:00" / "Tomorrow, 14:00". */
export function startsAtText(at: string): string {
	const date = nairobiDate(at)
	const today = nairobiDate()
	const day =
		date === today
			? "Today"
			: date === addDays(today, 1)
				? "Tomorrow"
				: new Date(at).toLocaleDateString("en-KE", {
						weekday: "short",
						day: "numeric",
						month: "short",
						timeZone: TIME_ZONE,
					})

	return `${day}, ${timeText(at)}`
}

/** "14:00 – 15:30" in Nairobi. */
export function timeRangeText(startsAt: string, endsAt: string): string {
	return `${timeText(startsAt)} – ${timeText(endsAt)}`
}
