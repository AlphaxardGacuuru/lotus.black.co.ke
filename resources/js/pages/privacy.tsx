import LegalDocument, { type LegalSection } from "@/components/legal/legal-document"
import { LEGAL } from "@/lib/legal"

const sections: LegalSection[] = [
	{
		id: "who-we-are",
		title: "Who we are and our role",
		body: (
			<>
				<p>
					{LEGAL.appName} is operated by {LEGAL.operator} in Kenya. We process
					personal data in line with the Data Protection Act, 2019 and its
					regulations. For anything about your data, email{" "}
					<a href={`mailto:${LEGAL.privacyEmail}`}>{LEGAL.privacyEmail}</a>.
				</p>
				<ul>
					<li>
						<strong>Business owners, staff and specialists:</strong> we are the data
						controller for your account data.
					</li>
					<li>
						<strong>Customers:</strong> the Business you book with is the data
						controller for your booking details. We process them on the Business's
						behalf, as its data processor, so it can receive, confirm and carry
						out your booking. We are the data controller for your account. We also act as a controller for a small part of that data where
						we need it to keep the Service secure, prevent abuse and meet our legal
						obligations.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "data-we-collect",
		title: "Data we collect",
		body: (
			<>
				<p>
					<strong>Booking data (customers):</strong> your name, phone number and
					email address (from your Google account and profile), the services you
					booked, the day and time, whether it is at the Business or a home visit and,
					for a home visit, your address, the specialist(s) assigned, any notes you
					add, your chosen payment method (cash or M-Pesa), whether the Business has
					marked the booking paid, the booking's status and who changed it and
					when (including cancellations and no-shows). We never receive your
					payment or M-Pesa details because you pay the Business directly.
				</p>
				<p>
					<strong>Account data (everyone):</strong> your name, email address, password (stored only as a secure hash), phone number, the address you
					last used for a home visit, gender, profile photo, the Businesses and roles
					you belong to, notification settings, who invited you (referrals) and
					when you accepted our Terms. If you continue with Google, we receive your name, email
					address, profile photo and Google account ID.
				</p>
				<p>
					<strong>Business data:</strong> each Business's name, location, phone
					number, description, services, prices, durations, home visit fee,
					opening hours and cancellation policy.
				</p>
				<p>
					<strong>Specialist data:</strong> for staff who work as specialists, the
					services they do, their working hours, their time off and the bookings
					they are assigned to.
				</p>
				<p>
					<strong>Support:</strong> the messages you send in the help chat, any
					files you attach, and our replies.
				</p>
				<p>
					<strong>Usage and device data:</strong> IP address and browser or device
					details (user agent) for log in sessions, and push notification
					subscriptions for the devices where you turn notifications on.
				</p>
				<p>
					Booking notes may include health information, such as an allergy, an
					injury, a skin condition or a pregnancy, which is sensitive personal
					data. We share it only with the Business you book with so it can carry out
					your treatment safely, and only with your consent, which you give by
					adding it. Please do not put more in your notes than the Business needs.
				</p>
			</>
		),
	},
	{
		id: "how-we-use",
		title: "How we use data and our legal bases",
		body: (
			<ul>
				<li>
					<strong>To take and manage bookings</strong> (performance of the contract
					between you and the Business, and of our contract with the Business):
					showing free times, passing your booking to the Business, assigning
					specialists, showing it on the Business's calendar and booking screens,
					sending you confirmations, status updates and reminders, and showing
					your booking on its booking page.
				</li>
				<li>
					<strong>To provide accounts</strong> (performance of our contract with
					you): creating and securing your account, remembering your phone number
					and home visit address for your next booking, managing Businesses, services,
					staff, specialists' hours and bookings, and sending booking
					notifications.
				</li>
				<li>
					<strong>To keep the Service safe</strong> (legitimate interests):
					securing accounts, preventing fraud, fake bookings and abuse, and
					enforcing our Terms.
				</li>
				<li>
					<strong>To support you and improve the Service</strong> (legitimate
					interests): answering your questions in the help chat, fixing errors and
					monitoring performance.
				</li>
				<li>
					<strong>To meet legal obligations:</strong> keeping records of consent
					and responding to lawful requests.
				</li>
				<li>
					<strong>With your consent:</strong> push notifications and optional
					emails. You can withdraw consent at any time in Settings, through the
					unsubscribe link in an email, or in your browser.
				</li>
			</ul>
		),
	},
	{
		id: "who-can-see",
		title: "Who can see your data",
		body: (
			<ul>
				<li>
					The owner, staff and specialists of the Business you book with can see your
					full booking, including your name, phone number, email address, notes
					and, for a home visit, your address. Your specialist needs your address
					to come to you.
				</li>
				<li>
					Anyone with your booking's link can see its status, services, time,
					totals, your first name, address and notes, and your specialist's first
					name, but not your phone number or email address. Keep the link to
					yourself.
				</li>
				<li>
					A Business's public booking page shows its name, location, phone number,
					description, services, cancellation policy and free times to anyone,
					and, where the Business lets customers choose, its specialists' first names
					and photos.
				</li>
			</ul>
		),
	},
	{
		id: "sharing",
		title: "Who we share data with",
		body: (
			<>
				<p>
					We do not sell personal data. Apart from the Business you book with, we
					share data only with service providers who process it for us under
					contract, and only as needed:
				</p>
				<ul>
					<li>Google, for Google sign-in;</li>
					<li>
						Google (Gemini), the AI provider that powers the help chat's assistant
						and the photo suggestions for services, which receives your help chat
						messages and the details of your account and bookings it needs to
						answer you;
					</li>
					<li>Unsplash, which hosts photos Businesses pick for their services;</li>
					<li>Mailgun, to send emails;</li>
					<li>
						browser push services (such as Google, Apple and Mozilla), to deliver
						push notifications;
					</li>
					<li>
						our cloud hosting provider, which hosts the servers that run the
						Service, including the real-time service that updates Business booking
						screens; and
					</li>
					<li>Bunny Fonts, which serves the fonts used by the app.</li>
				</ul>
				<p>
					We may also disclose data when required by law, a court order or a
					lawful request from a public authority, or to protect the rights and
					safety of our users or the public.
				</p>
			</>
		),
	},
	{
		id: "transfers",
		title: "Transfers outside Kenya",
		body: (
			<p>
				Some of our providers store or process data outside Kenya, for example in
				the European Union or the United States. When we transfer data abroad we
				do so in line with Part VI of the Data Protection Act, 2019, relying on
				providers that offer appropriate safeguards for personal data.
			</p>
		),
	},
	{
		id: "retention",
		title: "How long we keep data",
		body: (
			<ul>
				<li>
					Bookings: for as long as the Business's account is open, so the Business can
					keep its records, unless the Business or the law requires them to be
					deleted sooner. Bookings are deleted when the Business is deleted.
				</li>
				<li>
					Account data: for as long as your account is open. When you delete your
					account we delete it, together with any Businesses you own and their
					bookings, except where we must keep something by law.
				</li>
				<li>
					Security and log in records: up to 12 months, unless needed to
					investigate an incident.
				</li>
				<li>Backups are overwritten on a rolling basis.</li>
			</ul>
		),
	},
	{
		id: "security",
		title: "How we protect data",
		body: (
			<p>
				We use encryption in transit (HTTPS), hashed passwords, optional two-factor authentication, role-based access so staff only see their own Businesses,
				unguessable booking links and monitoring to protect data. No system
				is perfectly secure. If a breach is likely to put you at risk, we will
				notify you, the affected Businesses and the Office of the Data Protection
				Commissioner as the law requires.
			</p>
		),
	},
	{
		id: "rights",
		title: "Your rights",
		body: (
			<>
				<p>Under the Data Protection Act, 2019 you have the right to:</p>
				<ul>
					<li>be informed of how your data is used;</li>
					<li>access the personal data held about you;</li>
					<li>have inaccurate or misleading data corrected;</li>
					<li>have your data deleted;</li>
					<li>object to or restrict processing of your data;</li>
					<li>receive your data in a portable format; and</li>
					<li>withdraw consent where it is relied on.</li>
				</ul>
				<p>
					Everyone can update most details, including their phone number and
					address, and delete their account in Settings. Customers can ask the Business they booked from, or
					email us and we will pass the request on or help the Business deal with
					it. For anything else, email{" "}
					<a href={`mailto:${LEGAL.privacyEmail}`}>{LEGAL.privacyEmail}</a>. We
					will respond within the time the law requires. If you are not satisfied,
					you can complain to the Office of the Data Protection Commissioner at{" "}
					<a
						href="https://www.odpc.go.ke"
						target="_blank"
						rel="noreferrer">
						www.odpc.go.ke
					</a>
					.
				</p>
			</>
		),
	},
	{
		id: "cookies",
		title: "Cookies and local storage",
		body: (
			<>
				<p>
					We use only the cookies and browser storage needed to run the Service:
				</p>
				<ul>
					<li>session and security (XSRF) cookies;</li>
					<li>your log in token, saved in your browser's local storage;</li>
					<li>
						your theme (appearance) and sidebar preferences, and which Business you
						last selected;
					</li>
					<li>whether you turned push notifications off on this device; and</li>
					<li>
						a referral code, kept in local storage and briefly in a cookie during
						Google sign-in, that remembers who invited you.
					</li>
				</ul>
				<p>
					We do not use advertising or third-party tracking cookies. You can clear
					cookies and site data in your browser at any time, which will remove
					your saved preferences and log you out.
				</p>
			</>
		),
	},
	{
		id: "children",
		title: "Children",
		body: (
			<p>
				Accounts are only for people aged 18 and over. A parent or guardian can
				book a treatment for a child, and is responsible for it. If you believe a child
				has given us personal data without that permission, contact us and we will
				delete it.
			</p>
		),
	},
	{
		id: "changes",
		title: "Changes to this policy",
		body: (
			<p>
				We may update this policy from time to time. We will post the new version
				here and update the date above. For material changes we will also notify
				account holders in the app or by email.
			</p>
		),
	},
]

export default function Privacy() {
	return (
		<LegalDocument
			title="Privacy Policy"
			intro={
				<p>
					This policy explains what personal data {LEGAL.appName} collects when you
					book with a Business or run one, why, who we share it with and the rights
					you have over it.
				</p>
			}
			sections={sections}
		/>
	)
}
