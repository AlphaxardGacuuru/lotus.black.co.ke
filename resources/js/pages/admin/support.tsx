import { SupportPage } from "@/components/support/support-page"

/** The business owner's help chat with Black Lotus. */
export default function AdminSupportPage() {
	return <SupportPage />
}

AdminSupportPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin/dashboard" },
		{ title: "Help & support", href: "/admin/support" },
	],
}
