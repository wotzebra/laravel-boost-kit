# Privacy and humane design

How a feature treats the time, attention and data of people. Most of this is decided in the brief and the design, not in the code. So the rule for you is:

- When you build one of the features below, build it this way.
- When the brief or the design asks for the opposite (a pre-ticked marketing checkbox, an endless feed, a cancel flow that is harder than the sign-up), do not decide on your own. Tell the user what the conflict is and what the alternative would be, before you build it.
- Do not add a feature nobody asked for (a data export, a notification center) because it is named here. Propose it.

## Data: ask little, say why

- Ask only for the data the feature needs. Every field in a form and every column with personal data has a use that you can name. A field that is "nice to have" is optional, or is not there.
- Ask at the moment the data is needed, not at sign-up "for later".
- Say what data is collected and why, in one plain sentence at the place where it is asked: "Your phone number is only used to text you about your delivery."
- A person can see the data the app holds about them, and can find where.
- A person can delete their account and their data, and can find where. Deleting is permanent. When the project uses soft deletes on personal data, tell the user: a soft-deleted record is not deleted.
- Process on the device what does not need the server (a preview, a filter, a crop).

## Permissions of the browser

Location, camera, microphone, notifications, clipboard.

- Never ask on page load. Ask when the person uses the feature that needs it, so the reason is obvious.
- A no in the prompt of the browser is final: the browser does not show the prompt again until the person changes the settings of the site. So the prompt can be spent only once.
- Check the state first (`navigator.permissions.query`, `Notification.permission`). Only open the prompt when the answer is still open.
- Before the prompt, the page may explain why. That explanation has a "Continue" button that opens the real prompt and a "Not now" that is just as easy to choose. It does not look like the prompt of the browser, and it has no "Allow" button of its own.
- Write the reason as one active sentence that says what is used and what for. Not "for a better experience".
- The app keeps working when the answer is no. Offer the alternative (type an address instead of sharing a location), and say how to turn the permission on in the browser for someone who changes their mind.

## Consent

- Declining is as easy as accepting: the same size, the same number of clicks, the same visual weight.
- No checkbox is ticked in advance for marketing, sharing data or anything the task does not need.
- Nothing is withheld to force a yes, and nothing is given as a reward for it, unless the feature can truly not work without it.
- One consent per purpose. Do not bundle the newsletter with the terms.
- Consent texts and cookie choices have legal weight. Do not write or change them on your own. Ask the user.

## Accounts and sign-in

- Use the authentication of Laravel and its packages (Fortify, Sanctum, Passport, Socialite). Never build your own.
- Passwords are hashed, and secrets and sensitive fields are encrypted. Nothing sensitive in plain text: not in the database, not in logs, not in a mail.
- Offer more than a password when the project can: a passkey or a second factor.
- Password fields allow pasting and work with a password manager (`autocomplete="current-password"` and `"new-password"`).
- A device can be shared. Show who is signed in, and make signing out easy to find.

## The seven principles of Humane by Design

### Transparent: honest about what happens

- Before someone signs up, pays or subscribes, the page says exactly what they get, what it costs, when it renews and how to stop.
- Links and buttons look like what they are and do what they say. An advertisement does not look like content.
- No wording that shames a refusal ("No, I don't want to save money").
- No false urgency: no countdown or "only 2 left" that is not true.
- No extra costs that first appear in the last step.
- Easy exit: unsubscribing from a mail takes one click and no login. Cancelling a subscription and deleting an account happen online, in as few steps as starting did.

### Respectful: careful with time and attention

- The way a message is delivered matches its urgency. Only something that needs action now may interrupt. The rest waits in the page, in a digest or in a mail.
- People choose what they are notified about, through which channel and when. Each kind of notification can be turned off on its own, and the defaults are quiet.
- A mail about a comment or a message contains the full text. Nobody is made to open the app to read it. The exception is sensitive content: then the mail says what it is about and links to it.
- No badge, dot or counter that is there to draw attention when there is no news.
- Do not interrupt a task for something unrelated: no newsletter popup in the middle of a form.

### Finite: an experience with an end

- A list has an end. Use pagination or a "Load more" button, not endless scrolling.
- When everything is seen, say so: "You're all caught up."
- The next video or item does not start by itself. The person chooses to continue.

### Intentional: friction where it protects

- An action that is destructive, can not be undone or reaches other people (delete, publish, send to all customers, pay) has a step that makes the person stop and read: a confirmation that names what will happen, or an undo.
- Use the confirmation only there. A confirmation on everything is clicked away without reading.
- Slow down what can be abused: rate limit invitations, messages, sign-ups and password resets (`throttle` middleware, the `RateLimiter`).
- Choose defaults for the long term of the person, not for a number on a dashboard.

### Empowering: the person stays in control

- When the app sorts, filters or recommends on its own, people can see why and can choose another order.
- What a person shares is private until they choose otherwise.
- The interface stays out of the way until it is needed: no tour that can not be skipped, no feature announcements over the work.
- Output of AI is marked as such, can be reviewed and corrected, and has no effect that can not be undone before a person approved it.

### Resilient: built for when things go wrong

- Design the unhappy paths as carefully as the happy one: empty, loading, slow, failed, offline, no access, too much data, a very long name.
- For every feature that connects people (messages, invitations, comments, sharing, a public profile), ask how it could be used against someone. Give people control over who can see and reach them, and a way to block and to report.
- Numbers show what people do, not why. A metric that goes up is not proof that a feature is good for them.

### Inclusive: for the full range of people

- Build for people with a disability first. What works for them works better for everyone. See [accessibility.md](accessibility.md).
- People keep control over how they read and use the page: zoom, text size, contrast, motion. Never switch one of these off.
