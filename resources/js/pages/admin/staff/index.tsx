import StaffList from "@/components/staff/StaffList"
import { useApp } from "@/contexts/AppContext"
import { businessFilter } from "@/queries/businesses"

export default function StaffIndexPage() {
	const { selectedBusinessId } = useApp()
	const businessId = businessFilter(selectedBusinessId)

	return <StaffList businessId={businessId} />
}

StaffIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Staff", href: "/admin/staff" },
	],
}
