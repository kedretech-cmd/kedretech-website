# Admin guide

Sign in at **/admin/login**. What you see in the sidebar depends on your role.

## Handling a new order

1. A new order shows a red badge on **Orders**, a bell notification, and (if configured) a Telegram/e-mail alert.
2. Open it. On the left is the **conversation** with the customer; on the right are the controls.
3. Press **Accept** (sends an automatic “accepted” message and e-mail) or **Reject** (you must give a reason, which the customer sees).
4. Ask questions or send the quote in the conversation. Attach files with the paperclip. Enter sends, Shift+Enter adds a line.
5. As work moves on, use **Update status**: pick the status, slide the progress bar, optionally write a message to the
   customer and tick “E-mail the customer”. Every update appears in the customer’s timeline.
6. Use **Waiting for customer** when you need something from them. When they reply, the order returns to *In progress* automatically.
7. **Internal notes** are for your team only and are never shown to customers.
8. **Call / WhatsApp / Telegram / E-mail** buttons open a direct conversation outside the site.

## Statuses

| Status | Meaning for the customer |
|---|---|
| Pending | Received, not yet looked at |
| Under review | You are reading it / preparing a quote |
| Accepted | Quote agreed, work will start |
| In progress | Work is happening |
| Waiting for customer | You need their input |
| Completed | Delivered (progress becomes 100 %) |
| Cancelled | Rejected or stopped (reason required) |

## Inbox

**Inbox** lists one conversation per order, newest activity first. Filter **Unread**, or search by name, order number,
e-mail, project title or words inside messages. On phones, tap a conversation to open it and use the back button to return.

## Replying to contact inquiries

1. Open **Inquiries** and choose a message. The left side is a conversation: type your reply and press Enter or **Send**.
2. The sender sees it on their private conversation page (they land there right after sending the form) and in their
   dashboard if they were signed in. They can answer you there; their replies show a red badge on **Inquiries**.
3. Free hosting can’t send e-mail, so use **Send them the conversation link → WhatsApp / Telegram / SMS** to let them
   know you replied. Older inquiries (sent before v1.1) need **Create conversation link** first.

## Re-sending a customer’s tracking link

On any order, **Customer’s tracking link** shows the private link with WhatsApp / Telegram / SMS buttons. If a customer
thinks someone else has their link, press **Replace with a new link** — the old one stops working.

## Featured blog posts

In the article editor, switch on **Featured on the home page** and add a **Featured image** (1600 × 900 px works best).
The home page shows up to three articles: featured ones first, then the newest.

## Customers and guests

- Guests order without an account and follow the order through a private link. If they later register in the same
  browser, or press *Add to my account* on the tracking page, the order moves into their account.
- **Customers → (name)**: edit details, see all orders (including guest orders with the same e-mail), suspend/reactivate,
  or **Create password reset link** (valid 24 hours, single use) to send privately when e-mail isn’t available.

## Website content

- **Services, Portfolio, Blog, Testimonials, FAQs**: create, edit, hide (unpublish) or delete. Images are resized and
  converted to WebP automatically.
- Text fields for portfolio details and blog articles accept simple formatting: `## Heading`, `**bold**`, `*italic*`,
  `- list`, `[link](https://…)`. HTML is shown as text, never run.
- **Settings** controls company information, logo, contact details, social links, SEO texts, the home page wording,
  statistics, the About page, the footer and the budget options on the order form.

## Things only you can fill in (staff-only reminders on the site)

The **Owner checklist** on the admin dashboard lists everything still missing and links straight to it.
- **Client logos:** Admin → Client logos (only real clients who agreed to be shown).
- **Blog “More info” links:** in the article editor, one per line: `Label | https://…` or `Label | /services/…`.

- **Testimonials:** while none are published, staff see a reminder on the home page. Add real quotes (with permission) in Admin → Testimonials.
- **Prices:** services without a price show “Request a quote · Free quote”. Add a “Starting from” price in Admin → Services → Edit.
- **Street address:** Admin → Settings → Contact → Street address. Until then the site shows “Addis Ababa, Ethiopia” plus your service area.
- **Social links:** Facebook and TikTok appear as soon as you paste their full profile links in Admin → Settings → Social media.
- **Portfolio:** the preview illustrations are placeholders — upload real screenshots in Admin → Portfolio → Edit (lowest order number = cover) and delete the illustration.

## Staff and permissions

- **Staff accounts**: add people with a temporary password; they change it under *My profile*.
- **Roles & permissions**: tick what each role may do. Built-in roles: Administrator (everything), Manager (everything
  except staff and settings), Support (orders, messages, customers, inquiries), Content editor (services, portfolio,
  blog, testimonials, FAQs). You can add your own roles.
- The last active administrator can’t be demoted or suspended, and nobody can change their own role.

## Reports and exports

**Reports** shows monthly orders, completed projects, customer growth, most-requested services, status distribution,
conversion and average first-reply time. CSV exports (Excel-ready, UTF-8) are available for orders, monthly summary,
services and customers. Exports are recorded in the activity log.

## Deleting an order

Only roles with *Delete orders* can do this. Type the order number and your password. The order, its conversation and
all uploaded files are removed permanently and the deletion is logged. Prefer **Cancelled** when you only want to close it.
