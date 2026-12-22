import { cn } from "@/lib/utils"
import type { SVGAttributes } from "react"

/** An open lotus: Black Lotus's mark. Five solid currentColor petals on
 *  their own, with nothing behind them. */
export default function AppLogoMark({
	className,
	...props
}: SVGAttributes<SVGElement>) {
	return (
		<svg
			xmlns="http://www.w3.org/2000/svg"
			viewBox="2 1.5 60 60"
			className={cn("size-8", className)}
			{...props}>
			<path
				fill="currentColor"
				d="M32 52C40 40 39 20 32 6C25 20 24 40 32 52ZM29.5 53C29 41 21 29 12 22C11.5 35 18 48 29.5 53ZM34.5 53C46 48 52.5 35 52 22C43 29 35 41 34.5 53ZM27 57C18 57 8 52 2 42C11 40 20 46 27 57ZM37 57C44 46 53 40 62 42C56 52 46 57 37 57Z"
			/>
		</svg>
	)
}
