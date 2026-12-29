# Bella Tavola: Restaurant Website and Reservation System

**Role:** Design and full-stack development  
**Stack:** PHP 8, MySQL, JavaScript, HTML5, CSS3

## The problem
Small restaurants lose bookings to missed phone calls and out-of-date websites, and rarely have a developer on call to update the menu. They also serve international guests who expect a site in their own language.

## The solution
I designed and built a bilingual (English / Italian) restaurant website with an online reservation system and an admin panel the restaurant staff can run themselves, with no coding.

## Key features
- **Reservations that respect real-world limits:** time slots follow the opening hours for each day, a table limit per slot is enforced inside a database transaction, so two guests can't take the last seats, and duplicate bookings are blocked.
- **Staff control:** confirm or cancel a booking in one click, which also emails the guest in the language they booked in.
- **A menu the owner controls:** add dishes, upload photos, hide sold-out items, and choose which dishes appear on the home page, all without touching code.
- **Bilingual by design:** every page, form message, email and database record exists in both languages.

## Design decisions
- A warm "modern trattoria" look: espresso and cream backgrounds, tomato red and antique gold accents, Playfair Display headlines with Lato body text.
- Mobile-first layouts, because most restaurant visitors are on phones.
- Accessibility basics throughout: keyboard navigation, a skip link, visible focus states, labelled forms, and reduced-motion support.

## Engineering highlights
- Security was built in from the start: prepared statements, output escaping, CSRF protection, hashed passwords, brute-force lockout, safe image uploads and server-side validation of every input.
- Settings that change between servers are separated from the code, so the same project runs on a local machine and a live host without edits.
- Clean separation of concerns: shared includes for layout, helpers and translations; small action files for form handling; a single source of truth for opening hours.

## Result
A complete, deployable restaurant platform that a non-technical owner can manage day to day, built as a reusable base for future client projects.

*Add: live link, GitHub link, and 3 to 4 screenshots (home, menu, reservation form, admin dashboard).*