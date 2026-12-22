import { Badge } from "@/components/ui/badge"
import { cn } from "@/lib/utils"
import { bookingStatusLabel, type BookingStatus } from "@/queries/bookings"

const STATUS_CLASSES: Record<BookingStatus, string> = {
	pending: "bg-amber-500/10 text-amber-700 dark:text-amber-400",
	confirmed: "bg-sky-500/10 text-sky-700 dark:text-sky-400",
	in_progress: "bg-violet-500/10 text-violet-700 dark:text-violet-400",
	completed: "bg-emerald-500/10 text-emerald-700 dark:text-emerald-400",
	cancelled: "bg-red-500/10 text-red-700 dark:text-red-400",
	no_show: "bg-muted text-muted-foreground",
}

export default function BookingStatusBadge({
	status,
	className,
}: {
	status: BookingStatus
	className?: string
}) {
	return (
		<Badge
			variant="outline"
			className={cn("border-transparent", STATUS_CLASSES[status], className)}>
			{bookingStatusLabel(status)}
		</Badge>
	)
}
