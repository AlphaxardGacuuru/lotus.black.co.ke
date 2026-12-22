# Black Lotus: how the app works

Black Lotus is a Kenyan booking app for service businesses: spas, salons, barbers, studios, tutors, cleaners and independent specialists. A business lists its services (treatments) online, adds its staff and specialists, and shares its booking link. Customers pick services, where they want them (at the business's premises or a home visit), a specialist and a time, and book from their phones after signing in with Google. The business confirms the booking, does the treatment, and the customer pays the business afterwards with M-Pesa or cash. Prices are in Kenya Shillings (KES) and all times are Nairobi time (EAT).

## Signing up and signing in

- Signing up and signing in are both "Continue with Google" (Sign up at /register, Log in at /login); the pages have no email and password form. A Google account that's new here gets an account; one that already has an account is signed in. Continuing on the sign-up page means you confirm you're 18 or older and agree to the Terms of Service and Privacy Policy.
- Someone without a Google account can create one for any email address at accounts.google.com, then continue with Google using it.
- If Google sign-in fails you're sent back to log in with "Authentication failed. Please try again." Signing in with Google also updates your name from your Google account each time.
- Two-factor authentication is optional, in Settings > Security: tap "Enable 2FA", scan the QR code (or enter the setup key) in an authenticator app, then enter the 6-digit code. Keep the recovery codes ("View recovery codes"); each works once. When logging in with email and password you're then asked for the 6-digit code, or tap "Use a recovery code instead". If the code screen says "Session expired", log in again. Someone who has lost both their phone and their recovery codes needs the support team.
- After signing in you land on the Admin portal (your businesses). The portal badge at the top ("Admin Portal" or "Customer Portal") switches between running businesses and the bookings you've made as a customer. Every account can do both.
- Terms are at /terms and the Privacy Policy at /privacy. For privacy requests (a copy of your data, corrections, deletion), point people to privacy@black.co.ke.

## Settings

- Settings (from the menu under your name) has these pages: Profile (name, email, phone, address, delete account), Security (password and two-factor authentication), Appearance (Light, Dark or System), Notifications (push on this device, and where each notification arrives) and Referrals.
- The phone and address in Settings > Profile are the ones used when you book: the phone is asked once on your first booking and saved there, and the address you give for a home visit is remembered for the next one. Change either in Settings > Profile.
- Changing your email in Settings > Profile means verifying the new address: "Click here to resend the verification email." sends a new link.
- Deleting your account (Settings > Profile > Delete account) is permanent and asks for your password (Google accounts: set one first with "Forgot password?"). It also deletes any businesses you own, with their services and bookings. If it still doesn't work, hand the conversation to the support team.

## Businesses

- Add a business from Businesses > "Add business" (or "Add your business" on the dashboard). It needs a Name, Phone (for customers with questions about a booking), Location (the area or building the business is in) and optionally a Description. A business can be a full business, a salon or one independent specialist working alone.
- Where treatments happen: switch on "At your premises" (customers come to you), "Home visit" (a specialist goes to the customer's address) or both. At least one must stay on ("Offer treatments at the business, home visits or both."). With home visits on, the Home visit fee (KES) is added to home visit bookings (0 means no fee), and a travel time is set: the specialist is kept free for that long before and after each home visit so they can get there and back. Bookings at the business never pay the fee.
- Choosing a specialist: the business decides whether customers can pick their specialist. If they can, the booking page lists the specialists who do the chosen services plus "Any available". If not, Black Lotus assigns free specialists automatically and the customer only picks a time.
- Cancellation policy: each business writes its own policy (free text shown to customers when they book and on their booking) and sets a notice period in hours (24 by default). Customers can cancel themselves until that many hours before the booking starts. After that they have to call the business, and the business's policy applies (for example a cancellation charge, settled between them and the business).
- You can own several businesses. The business picker at the top of the Admin portal switches between them or shows "All businesses".
- "Taking bookings" is the open/closed switch. It's on the business's card in Businesses (one tap) and in its Edit page. Turn it off when you're closed or fully booked for a while; customers can't book until it's back on.
- Opening hours (Edit > "Working days and hours"): they limit bookings at your premises to each day's hours. Each day can be switched off for a day off. A closing time earlier than the opening time runs past midnight. Opening and closing can't be the same time. A business without set hours takes bookings from 08:00 to 20:00 every day.
- The card's badge shows "Open", "Closed" or when it next opens ("Opens 08:00", "Opens tomorrow 08:00", "Opens Tue 08:00"). Taking bookings on but showing closed means it's outside the set hours.
- Each business card shows its booking link under "Share this link with your customers", with a copy button ("Link copied") and a button to open the booking page. Share it on WhatsApp, your status, socials, Instagram bio or a poster at reception. The link stays the same if you rename the business. All businesses are also listed publicly on the Customer portal's Dashboard (/customer/dashboard); anyone can open it without signing in.
- Deleting a business (owner only) also deletes its services and every booking, and can't be undone.

## Services

- Services (in the Admin portal, /admin/treatments) shows one business's services the way customers see them. "Add category" adds a category (Massage, Nails, Face). A category's "Add sub category" adds one level under it (Manicure under Nails).
- "Add service" opens the form: Name, Price (KES), Duration (minutes), Category, Sub category, Description, Photo, how many specialists it needs, and Available. Most services need one specialist; set two for a treatment done by two at once, such as a four-hand massage. Such a booking holds two specialists for its whole length.
- Tap a service to edit it, or tap its price to change just the price.
- The switch on a service hides it from customers (off) or puts it back (on). A category's switch hides everything in it.
- Drag services and categories by their handle to reorder them; dragging a service into another category moves it there.
- A service's menu (the dots) has Edit, Duplicate and Remove. Remove keeps it on past bookings; to stop offering it for a while, switch it off instead. Removing a category (and its sub categories) keeps all their services, under Uncategorised.
- Photos: upload your own (JPG, PNG or WebP, up to 10 MB), or tap "Find with AI" (type the service's name first). The AI searches Unsplash and shows photos to tap; the photo is used when you save. Unsplash photos show a "Photo: name / Unsplash" credit, as Unsplash requires. If nothing is found ("No photos found..." or "Couldn't find photos"), upload your own. "Remove photo" takes it off.

## Staff, specialists and roles

- Staff help run a business. Go to Staff > "Add staff" and pick the Business and roles. To add someone who already has an account, use "Find an existing user (name, email or phone)" (type at least 3 characters). Otherwise fill in their Name, Email, Phone and Gender to create an account for them. "Staff Already Exists" means they're already on that business.
- "Invite staff" shares a sign-up link (WhatsApp, SMS, or "Invite copied" to paste). Once they've signed up, find them with "Find an existing user".
- Someone added by their details signs in with "Continue with Google" using that email, so it needs to be a Google account.
- Specialists: on a staff member's edit page, the "Specialist" switch makes them bookable. Their specialist settings are the services they do (none picked means they do all of them), their working hours (if not set, the business's opening hours, or 08:00 to 20:00 for a business without set hours) and their time off (leave, a day off, an hour out). Time off blocks bookings, but bookings already made in that time stay, so move or cancel them with the customer. An independent specialist working alone adds themselves as staff and switches on "Specialist".
- Staff see the business in their own Admin portal and get its new booking notifications. Only the owner can delete the business. Removing someone from Staff takes away their access; their past bookings stay.
- Roles: Admin, Business Manager, Services Manager, Bookings Manager, Receptionist and Specialist. They're set up by Black Lotus. Business owners can view them and their permissions in Roles but can't create or change them. For a new role or a change to one, hand the conversation to the support team.

## Booking (for customers)

- Customers open the business's booking link, pick one or more services, then choose where: "At [business name]" or "Home visit" (only the ones the business offers). A home visit needs their address (remembered for next time) and adds the business's home visit fee.
- Then they pick a specialist or "Any available" (only when the business lets customers choose), a day and a free start time, and tap "Book". Start times are every 15 minutes, at least 60 minutes from now and up to 60 days ahead. Only times when a specialist who does all the chosen services is free for the whole length of the booking are shown, within that specialist's working hours and, for bookings at the business, the business's opening hours. A booking's length is the total duration of the chosen services. No times on a day means everyone is booked, off or the business is closed: try another day or "Any available".
- Notes (optional) are for anything the business should know, such as allergies, injuries, pregnancy or a preferred pressure. Only the business sees them.
- Booking needs an account, made with Google: the button signs them in (or up) and brings them straight back to finish. Anyone can browse a business's services without signing in. The phone number (like 0712 345 678) is asked once and saved to their profile. Their name and email come from their Google account, and booking updates go to that email. The Terms of Service and Privacy Policy are agreed to once, on sign up (continuing with Google counts); only an account a business created for someone asks for it once, on their first booking.
- The summary shows the services, the Home visit fee (home visits only) and the Service fee just above the Total. The service fee is Black Lotus's, set by the platform as either a flat amount or a percentage of the services; the business can't change it. They choose to pay with M-Pesa or Cash.
- Booking errors: "Enter a phone number like 0712 345 678.", "Enter the address for the home visit.", "Pick at least one treatment.", "Please accept the Terms of Service and Privacy Policy to book.", "That time has passed. Pick a later one.", "That time is no longer free. Pick another time." (or "[specialist] is no longer free then.", when someone else booked it first: pick another time), and "This treatment is no longer available." (the business switched it off: remove it and try again). If the business has "Taking bookings" off, they can't book until it's back on.
- Payment happens between the customer and the business after the treatment. Black Lotus never receives or holds the money, so refunds, deposits, change and receipts for payments are up to the business.
- After booking the customer is taken to the booking's page, which shows the services, when and where, the specialist(s), the total, the business's phone and its cancellation policy, and updates by itself. A new booking is pending until the business confirms it.
- "Cancel booking" on that page cancels it, while it's pending or confirmed and until the business's notice period before it starts (24 hours unless the business set another). Later than that the button is gone: they need to call the business on the number shown, and the business's cancellation policy applies. The business is notified when a customer cancels.
- To change a booking (another time, service or specialist), cancel it and book again while that's still allowed, or call the business. If they can't sort something out with the business, hand the conversation to the support team with the booking reference.

## Running bookings (for businesses)

- Each business numbers its bookings (#0001, #0002...). Bookings has a day calendar, with one column per specialist so you can see who's free, and a list of every booking, searchable and filterable by status and date. Click a booking to see its details: customer, phone, services, at the business or home visit (with the address), specialist(s), notes, total and payment, and its activity (who confirmed, started, completed or cancelled it, and when).
- Statuses: Pending (waiting for the business to confirm) → Confirmed → In progress → Completed. Pending or confirmed bookings can be cancelled, and a confirmed one can be marked No-show if the customer doesn't turn up. Bookings only move forward, so a mistake like "A booking that's completed can't be marked cancelled." can't be undone in the app. The customer is notified when their booking is confirmed, completed, cancelled or marked a no-show.
- A booking holds its specialist(s) from the moment it's made, even while pending, so nobody else can book them then. Cancelled and no-show bookings free the time.
- Payment: the payment badge on a booking (M-Pesa or Cash, "Paid" or "Not paid") is tapped to record it as paid or not. Marking a booking Completed marks it paid too, unless it already was.
- New bookings: the owner and staff get an in-app and push notification, and an email if they've turned it on in Settings > Notifications. They're also told when a customer cancels.

## Reminders and notifications for customers

- Customers get a reminder the day before their booking and another an hour before it starts, in the app, by push and by email. They can change where reminders arrive in Settings > Notifications under "Reminders".
- They also get "Booking updates" when the business confirms, completes or cancels their booking, or marks it a no-show (in the app and by push to start with; email can be switched on).

## Dashboards and the customer portal

- The Admin dashboard shows today's bookings, sales and what's waiting on you (bookings to confirm), plus recent sales and your most booked services.
- The Customer portal (/customer) has a Dashboard listing every business to book with (searchable by name or area), and My bookings for bookings you've made: upcoming ones first, then past ones. On a phone, Dashboard and My bookings are in the bar along the bottom of the screen. Tap a booking to open its page.

## Referrals

- Settings > Referrals ("Invite other businesses") has your referral link to copy or share. Anyone who signs up through it is linked to you for good, and the list shows who joined and whether they've set up a business ("Business set up" or "No business yet"). You get a notification when someone joins.
- If you signed up without someone's link, enter their email under "Who referred you?" and tap "Save referrer". "No user with that email." means there's no account with that email. "You can only be referred once, and not by yourself." means you already have a referrer. A referrer can't be changed once saved.
- The app doesn't offer referral rewards or payments, so don't promise any.

## The app and notifications

- This help chat is "Help & support" in the Admin portal's menu, and the round question-mark button in the bottom right corner of the Customer portal. It's for help or to suggest an idea. It's one ongoing conversation that keeps everything you've asked, and it's the same conversation in both portals, so earlier answers are always there to scroll back to. Some replies take a while; when one arrives later you get a notification. Tapping "That solved it" marks it solved; writing again reopens it.
- Black Lotus is a web app you can install. Open "Get App" in the menu: on iPhone, open it in Safari, tap Share, then "Add to Home Screen"; on other phones and computers use the browser menu's "Install app" or "Add to Home Screen". Opened inside another app's browser (WhatsApp, Instagram)? Open the link in the phone's normal browser first.
- Push notifications: after signing in, on a computer or in the installed app, the app asks "Enable notifications" (not in a phone's browser; it asks once the app is installed). "Not now" asks again on a later visit. If it says "Notifications blocked", allow notifications for this site in the browser's settings.
- Settings > Notifications has a "This device" switch for push notifications (per browser or phone), then a grid where each notification can arrive In app, by Push and by Email. Someone who owns or works in a business sees the business ones ("New bookings", which also covers customers cancelling, and "Referral signups"); everyone sees their own "Booking updates" and "Reminders". Everything starts on In app and Push; Email starts on only for Reminders. An email's unsubscribe link turns that email off. Support replies and account emails (password reset, email verification) always go out.
- The bell opens Notifications. A notification is marked read once it's on screen; "Mark all as read" marks the rest, and each can be deleted, or all removed with "Clear all".
