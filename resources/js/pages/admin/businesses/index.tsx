import BusinessList from "@/components/businesses/BusinessList"

export default function BusinessesIndexPage() {
	return <BusinessList />
}

BusinessesIndexPage.layout = {
	breadcrumbs: [
		{ title: "Dashboard", href: "/admin" },
		{ title: "Businesses", href: "/admin/businesses" },
	],
}
