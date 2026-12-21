# Writing interface text

The words are part of the interface. This covers every text a person reads: labels, buttons, headings, help texts, validation messages, policy messages, flash messages, empty states, mails and notifications.

## Where text lives

- Store text the way the project does. When the project uses translation files, text you add or change goes there: no literal text in a view, a component, a controller, a notification or a mail. Do not move existing literal text into translation files unasked.
- Write the text in every locale of the project. When you can not write a locale well, leave the key out of that locale, so the fallback locale shows, and tell the user which translations are still needed.
- Do not build a sentence from pieces (`__('You have') . $count . __('messages')`). Word order differs per language. Use one key with placeholders, and `trans_choice` for plurals.
- Do not reuse one key for two places because the English text happens to be the same. Other languages may need two texts.
- Give validation attributes a readable name in `lang/*/validation.php`, so a message never shows "user id" or "starts at".

## Voice

- Before writing, read the texts that exist. Match their voice, their form of address (in Dutch: "je" or "u", in French: "tu" or "vous") and their terms.
- Use one word for one thing. When the app says "invoice", it does not say "bill" elsewhere. Keep to the terms of the project.
- Match the tone to the moment. A payment that failed is direct and calm. A finished task can be light. Never joke in an error.
- Address the person as "you". Do not write "the user".
- Leave out "my" and "your" where they add nothing: "Favorites", not "Your favorites". When they are used, use one perspective everywhere.
- Avoid "we". It is unclear who that is. Write "Unable to load the content. Try again.", not "We're having trouble loading this content".

## Clear

- Use plain words that the audience knows. No jargon, no internal terms, no codes.
- Use as few words as the meaning allows. Read the text aloud when in doubt.
- One idea per sentence, the most important information first.
- Define a technical term that can not be avoided, the first time it appears.
- No idioms, sayings or wordplay. They do not translate and they exclude people who do not know them.
- Be careful with humor. It is personal, wears off with repetition and can offend.
- Choose a capitalization style per kind of element and keep it. Follow the style of the project. When there is none, use sentence case.

## Buttons and links

- A button starts with a verb and says what happens: "Send invoice", "Delete account". Not "OK", "Yes" or "Submit" when a more specific word exists.
- A link says where it goes: "Read more about payment terms". Never "Click here" or a bare "Read more". A screen reader lists links without their surrounding text.
- In a flow of steps: start with "Get started", continue with "Continue" or "Next" (the same word every time), end with "Done".
- Do not name the input device. "Select", not "click" or "tap", as the same page is used with a mouse, a finger and a keyboard.
- A button that leaves a task says where it goes: "Back to overview", not "Close", when both could be meant.

## Forms

- Every field has a label that names it.
- Use a hint to show the expected form: an example ("name@example.com") or a description. Put a hint that must stay readable under the field, not in the placeholder: a placeholder disappears when typing starts.
- A setting has a practical label. When the label is not enough, one sentence says what happens when it is on. The off state then speaks for itself.
- When a text sends someone to a setting, link to it. Do not describe where it is.

## Error messages

Prevent the error first: a clear label, a hint, the right input type, a limit shown before it is reached.

When an error does happen:

- It stands next to what caused it.
- It does not blame, and it does not scold.
- It says how to fix the problem.
- It is specific. Never "Invalid input" or "Something went wrong" alone.
- No "Oops" or "Uh-oh". It sounds insincere.

| Instead of | Write |
|---|---|
| That password is too short | Choose a password of at least 8 characters |
| Invalid date | Enter the date as day-month-year, for example 31-12-2026 |
| Don't use symbols in the username | Use only letters and digits in the username |
| Error 422 | The end date must be after the start date |
| You are not authorized | Only the owner of this project can delete it |

When the same error keeps happening and words do not fix it, change the interaction, not the text.

Denial messages of policies follow the same rules: they say why, and when possible what the person can do. See the `authorization-policies` skill for where they live.

## Empty states

- An empty screen says what will appear here and offers the next step with a button or a link: "No invoices yet. Create your first invoice."
- Tell apart "nothing yet", "nothing found for this search" and "you have no access". Each needs its own text.
- Do not put information in an empty state that people need later. It disappears with the first item.

## Messages and notifications

- Choose the channel by urgency: in the page for something about the current task, a notification or mail for something that can wait, an interruption (a modal) only for something that needs a decision now.
- A notification or mail carries the full message. A person does not need to open the app to learn what it says. The exception is sensitive content (health, money, a private message, anything personal): then the mail says what it is about and links to it.
- The subject of a mail says what it is about and what is expected.

## Inclusive language

- Leave gender out. Write "Subscribers can add their recipes", not "A subscriber can add his or her recipes". This also helps translation into languages with grammatical gender.
- Ask for gender or a title only when the feature needs it. When it is needed, offer more than two options, an option to describe it yourself and an option not to say.
- Put the person before a condition ("people with low vision"), and do not use a disability as a word for something bad ("blind to", "crippled by").
- Do not assume a background. A security question about a first car or a college assumes a life not everyone has. The same holds for family ("father and mother"), names (one first name and one last name) and addresses.
- Examples, sample data and placeholders show a range of names and people.
- Do not assume wealth, education or knowledge of the domain. Give a clear path for someone new: a step-by-step start that can also be skipped.
