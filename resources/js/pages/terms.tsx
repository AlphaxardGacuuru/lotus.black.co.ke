import LegalDocument, { type LegalSection } from "@/components/legal/legal-document"
import { LEGAL } from "@/lib/legal"

const sections: LegalSection[] = [
	{
		id: "about",
		title: "About these terms",
		body: (
			<>
				<p>
					These Terms of Service ("Terms") are a binding agreement between you and{" "}
					{LEGAL.operator} ("we", "us"), the operator of {LEGAL.appName} at{" "}
					<a href={LEGAL.website}>{LEGAL.website}</a> and its apps (the "Service").
					By making a booking, creating an account, continuing with Google or
					otherwise using the Service, you accept these Terms and our{" "}
					<a href="/privacy">Privacy Policy</a>. If you do not agree, do not use the
					Service.
				</p>
				<p>
					These Terms are governed by the laws of Kenya, including the Consumer
					Protection Act, 2012, the Data Protection Act, 2019 and the Computer
					Misuse and Cybercrimes Act, 2018. Nothing in these Terms takes away rights
					you have under those laws that cannot be waived.
				</p>
			</>
		),
	},
	{
		id: "service",
		title: "What Black Lotus is",
		body: (
			<>
				<p>
					{LEGAL.appName} is a technology platform. It lets service businesses, such as
					spas, salons and independent specialists ("Businesses"), list their services and take bookings, and lets
					customers book appointments with them through a Business's booking page.
				</p>
				<p>
					We do not provide treatments or employ specialists. When you book, the
					contract for the treatment is between you and the Business. The Business sets its
					services, prices, durations, home visit fee and cancellation policy,
					chooses or assigns your specialist, carries out your treatment and takes
					your payment. We are not a party to that contract, but we provide the
					tools that make it possible and we expect Businesses to follow the{" "}
					<a href="#businesses">Rules for Businesses</a>.
				</p>
			</>
		),
	},
	{
		id: "booking",
		title: "Booking as a customer",
		body: (
			<>
				<ul>
					<li>
						You need an account, made by continuing with Google, to book. Give your
						real name and a phone number the Business can reach you on. For a home visit,
						give an accurate address where the specialist can safely treat you.
					</li>
					<li>
						Making a booking is a request for an appointment with the Business. It stays
						pending until the Business confirms it, and the Business may decline or cancel it
						(for example if a specialist is unwell). You can follow its status on
						your booking page.
					</li>
					<li>
						Arrive on time, or be ready at your address for a home visit. If you do
						not turn up, the Business may mark your booking as a no-show and its
						cancellation policy may apply.
					</li>
					<li>
						Each Business sets its own cancellation policy and notice period, shown
						before you book and on your booking page. You can cancel a booking
						yourself in the app until the notice period before it starts. After
						that, contact the Business using the phone number on your booking page, and
						the Business's policy applies.
					</li>
					<li>
						Do not make fake or prank bookings, bookings you do not intend to keep,
						or bookings that hold a specialist's time just to block others.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "payment",
		title: "Prices, fees and payment",
		body: (
			<>
				<p>
					Prices, the Business's home visit fee (for home visits) and our service fee
					are shown in Kenya Shillings (KES) before you book, and your booking
					total includes them. The Business is responsible for its prices and for any
					taxes that apply to them.
				</p>
				<p>
					You pay the Business after your treatment, in cash or by M-Pesa, as you chose
					when booking. Payments do not go through {LEGAL.appName} and we never
					receive or hold your money. Any refund, deposit, cancellation charge,
					change or receipt for a payment is a matter between you and the Business.
				</p>
			</>
		),
	},
	{
		id: "health",
		title: "Your health and safety",
		body: (
			<>
				<p>
					Each Business is solely responsible for the treatments it provides, including
					the skill and qualifications of its specialists, hygiene, the products it
					uses, and the safety of its premises and of home visits.
				</p>
				<p>
					Treatments are not medical care. If you are pregnant, have an allergy, a
					skin condition, an injury or any other health condition, tell the Business
					before your treatment (you can add it to your booking's notes) and ask
					your doctor if you are unsure whether a treatment is right for you.
					Service descriptions are written by the Business and we do not check them.
				</p>
			</>
		),
	},
	{
		id: "problems",
		title: "If something goes wrong with a booking",
		body: (
			<>
				<p>
					If your specialist is late or does not come, the treatment is not what you
					booked, or you are unhappy with it, contact the Business first using the phone
					number on your booking page. The Business is responsible for putting it right.
				</p>
				<p>
					If you cannot resolve it with the Business, email us at{" "}
					<a href={`mailto:${LEGAL.supportEmail}`}>{LEGAL.supportEmail}</a> with
					your booking reference. We will look into it and may contact the Business,
					and we may suspend or remove Businesses that break these Terms. This does
					not affect your rights against the Business under the Consumer Protection
					Act, 2012 or any other law, or your right to report a health or safety
					concern to your county public health office. If you are ever in danger
					during a treatment or home visit, contact the police first.
				</p>
			</>
		),
	},
	{
		id: "accounts",
		title: "Business accounts",
		body: (
			<>
				<p>
					Anyone who books, or runs or works in a Business ("Business owners", "staff" and
					"specialists"), needs an account. You must be at least 18 years old to
					create one.
				</p>
				<ul>
					<li>Give accurate information and keep it up to date.</li>
					<li>
						Keep your password and devices secure, and turn on two-factor
						authentication if you can. You are responsible for activity on your
						account. Tell us at once at{" "}
						<a href={`mailto:${LEGAL.supportEmail}`}>{LEGAL.supportEmail}</a> if
						you think it has been compromised.
					</li>
					<li>
						Business owners are responsible for the staff and specialists they add to
						their Businesses, for the access they give them, and for removing access
						when someone leaves.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "businesses",
		title: "Rules for Businesses",
		body: (
			<>
				<p>If you list a Business on {LEGAL.appName}, you agree that you will:</p>
				<ul>
					<li>
						operate lawfully and hold, and keep valid, every licence and permit
						your business needs, such as your county single business permit and
						public health licence;
					</li>
					<li>
						comply with health and safety laws, including the Public Health Act,
						use only trained and, where the law requires it, qualified specialists,
						and keep your premises, equipment and products clean and safe;
					</li>
					<li>
						keep your services, prices, durations, home visit fee, opening hours,
						specialists' availability, cancellation policy and contact details
						accurate and up to date, and honour the prices shown when a booking was
						made;
					</li>
					<li>
						give customers accurate information about the products you use and any
						risks of a treatment when they ask, and take note of the health
						information they share with you;
					</li>
					<li>
						confirm or decline bookings promptly, keep the appointments you confirm,
						or tell the customer as soon as you can and cancel if you cannot, treat
						customers respectfully and safely, especially on home visits, and handle
						complaints and refunds fairly;
					</li>
					<li>
						apply your cancellation policy as you have published it;
					</li>
					<li>
						issue receipts and pay any taxes due on your earnings to the Kenya
						Revenue Authority; and
					</li>
					<li>
						handle your customers' personal data lawfully, as described under{" "}
						<a href="#customer-data">Customer data</a>.
					</li>
				</ul>
				<p>
					You agree to compensate us for claims, fines and losses brought against
					us arising from your treatments, your specialists, your home visits, your
					dealings with your customers, or your breach of these Terms or the law.
				</p>
			</>
		),
	},
	{
		id: "content",
		title: "Your content",
		body: (
			<p>
				Businesses keep ownership of the names, descriptions and other content they
				add to the Service. You grant us a non-exclusive, royalty-free licence to
				host, display and share that content on and in connection with the Service
				(for example on your public Business page) for as long as it is on the
				Service. You confirm you have the right to use it and that it is accurate
				and not misleading.
			</p>
		),
	},
	{
		id: "customer-data",
		title: "Customer data",
		body: (
			<>
				<p>
					Each Business is the data controller for the personal data of the
					customers who book with it, and we process that data on the Business's
					behalf to run the Service, as explained in our{" "}
					<a href="/privacy">Privacy Policy</a>. As a Business, you must:
				</p>
				<ul>
					<li>
						use customer names, phone numbers, emails, addresses and booking notes
						only to provide and follow up on their bookings, and not for marketing
						without their consent;
					</li>
					<li>
						treat any health information customers share (for example in their
						notes) as sensitive, and share it only with the specialists who need it;
					</li>
					<li>
						not sell, share or copy customer data outside the Service, except where
						the law requires;
					</li>
					<li>
						give access only to staff who need it, and keep the devices you use
						secure; and
					</li>
					<li>
						comply with the Data Protection Act, 2019, including registering with
						the Office of the Data Protection Commissioner where the law requires
						it and responding to customers who ask about their data.
					</li>
				</ul>
			</>
		),
	},
	{
		id: "acceptable-use",
		title: "Acceptable use",
		body: (
			<>
				<p>You must not use the Service to:</p>
				<ul>
					<li>
						offer any service that is illegal, unsafe or that you are not licensed
						or qualified to provide, including sexual services;
					</li>
					<li>mislead customers, or post false or offensive content;</li>
					<li>harass, threaten or discriminate against anyone;</li>
					<li>send spam, or commit a scam or fraud; or</li>
					<li>
						introduce malware, or try to break, overload, scrape or gain
						unauthorised access to the Service or other accounts.
					</li>
				</ul>
				<p>
					We may remove content and restrict, suspend or close accounts and
					Businesses that break these rules or the law, and we may report illegal
					activity to the authorities.
				</p>
			</>
		),
	},
	{
		id: "fees",
		title: "Fees",
		body: (
			<p>
				Customers pay a service fee on each booking, either a fixed amount or a
				percentage of the treatments, which is shown separately above the total
				before they book. If we introduce fees for Businesses, we will tell you the
				price and terms in advance, and you can choose whether to continue.
			</p>
		),
	},
	{
		id: "termination",
		title: "Suspension and closing your account",
		body: (
			<>
				<p>
					You can delete your account at any time from Settings. Deleting a Business
					owner's account permanently deletes the Businesses it owns, with their
					services and booking history, so keep any records you need (for example for
					tax purposes) before you delete it.
				</p>
				<p>
					We may suspend or close an account or Business if you break these Terms,
					if required by law, or to protect customers, Businesses or the Service.
					Where reasonable, we will tell you why and give you a chance to respond.
				</p>
			</>
		),
	},
	{
		id: "liability",
		title: "Disclaimers and liability",
		body: (
			<>
				<p>
					The Service is provided "as is" and "as available". We work to keep it
					running and secure, but we do not promise it will be uninterrupted or
					error free, or that a booking will reach a Business at a particular time.
				</p>
				<p>
					Because we do not provide treatments, employ specialists or take payments,
					we are not responsible for any treatment, its safety or results, a
					specialist's conduct, a home visit, payment, or anything else a Business does
					or fails to do. Businesses and their specialists are independent businesses and
					people, not our employees or agents.
				</p>
				<p>
					To the extent the law allows, we are not liable for indirect or
					consequential loss, loss of profits, or loss of data, and our total
					liability to you for any claim is limited to the amount you paid us in
					the 12 months before the claim. Nothing in these Terms limits liability
					for fraud, for death or personal injury caused by our negligence, or any
					liability that cannot be limited under Kenyan law.
				</p>
			</>
		),
	},
	{
		id: "changes",
		title: "Changes to the Service and these Terms",
		body: (
			<p>
				We may update these Terms to reflect changes to the Service or the law. We
				will post the new version here, update the date above and, for material
				changes, notify account holders in the app or by email before they take
				effect. If you keep using the Service after that, you accept the updated
				Terms.
			</p>
		),
	},
	{
		id: "law",
		title: "Governing law and disputes",
		body: (
			<p>
				These Terms are governed by the laws of Kenya. If you have a complaint
				about the Service, contact us first and we will try to resolve it within
				30 days. Any dispute we cannot resolve will be decided by the courts of
				Kenya.
			</p>
		),
	},
	{
		id: "contact",
		title: "Contact us",
		body: (
			<p>
				Questions about these Terms: email{" "}
				<a href={`mailto:${LEGAL.supportEmail}`}>{LEGAL.supportEmail}</a>.
			</p>
		),
	},
]

export default function Terms() {
	return (
		<LegalDocument
			title="Terms of Service"
			intro={
				<p>
					Please read these Terms carefully. They explain your rights and
					obligations when you book an appointment with a Business, or run a Business, on{" "}
					{LEGAL.appName}.
				</p>
			}
			sections={sections}
		/>
	)
}
