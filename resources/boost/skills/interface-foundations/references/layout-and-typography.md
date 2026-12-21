# Layout, typography and right-to-left

## Hierarchy

- Order content by importance. People read from the top down and from the start of the line, so the most important item sits at the top and at the start.
- Align what belongs together. People read aligned items as related, and an indented item as part of the item above it.
- Group related items with space first. Use a container or a line only when space is not enough.
- Show less at first. Put what is rarely needed behind a "Show more", a menu, a tab or a next step. Too many choices at once slow people down.
- Keep controls and content apart. A person sees at a glance what is content and what can be operated.
- The primary action of a view has one place and one look, on every page.
- Do not put a control or critical information where it is easily missed: at the very bottom of a long page without a hint, or outside the first screen of a modal.

## Adapting to the screen

- One layout that adapts, not a separate page per device. Build the narrowest screen first.
- Choose the layout by the space that is available, not by the device. Use breakpoints or container queries. Never read the user agent.
- The same functions exist at every width. A narrow screen may show less at once or move items into a menu. It never loses a function.
- A change of width keeps the layout familiar. Navigation may move from a bar to a menu, but items keep their order and their names.
- Test the narrowest (320px) and the widest layout first. Problems show at the extremes.
- On a very wide screen, limit the width of the content and keep it centered. A line of running text is 45 to 75 characters long (`max-width: 65ch`).
- Keep content away from the edges and out from under fixed bars. On phones with a notch or a home indicator, a fixed header or footer uses `env(safe-area-inset-*)`. Those values are only filled in when the viewport meta tag has `viewport-fit=cover`.
- A background image fills its area without changing its aspect ratio: `object-fit: cover` on an `img`, `background-size: cover` on a CSS background. Keep the important part of the image away from the edges, as they get cropped.
- Use consistent spacing from one scale (the Tailwind spacing scale or the project tokens). Uneven spacing stops a grid from looking like a grid.
- In a row that scrolls sideways, show part of the next item, so people see there is more.
- Text length differs per language. German and Dutch run longer than English. Never size a button or a column to the English text.
- Dates, times, numbers and currency follow the locale of the person. Format them with the locale, never by hand.

## Typography

- Use as few typefaces as possible: one for text, and at most one for headings. Many typefaces blur the hierarchy.
- Show importance with size, weight and color, in that order. Keep the set of sizes small and take them from the theme.
- A brand font is for headings. For body text and small text, use a font that is made to be read at small sizes, when the brand font is not.
- A custom font is legible at every size it is used, has a real bold and covers the characters of every locale of the app.
- Body text is at least `1rem`. The smallest text is `0.75rem`. See [accessibility.md](accessibility.md).
- Avoid weights lighter than regular for text.
- Line height: about 1.5 for running text, tighter for headings. Give long text and wide columns more line height. Never use a tight line height for three lines or more.
- When text is enlarged, all text grows. Give the room to the content that matters: navigation and toolbars may wrap or fold into a menu to make space.
- Do not cut off text. Let it wrap. Truncate with an ellipsis only where the full text is one action away (a detail page, a tooltip that also works on focus and touch).
- At large text sizes, put the text above secondary items (icon, timestamp, badge) when they no longer fit next to each other.
- Left-align running text in left-to-right languages. Do not justify, and center only short text.

## Right-to-left

Arabic, Hebrew, Persian and Urdu are written from right to left.

### In new components

Direction-neutral CSS costs nothing when a component is new, and saves a rewrite later.

- Use logical properties instead of left and right: `margin-inline-start`, `padding-inline-end`, `inset-inline-start`, `text-align: start`.
- In Tailwind these are `ms-*`, `me-*`, `ps-*`, `pe-*`, `text-start` and `text-end`, from version 3.3. For position, use `start-*` and `end-*` in versions 3.3 to 4.1, and `inset-s-*` and `inset-e-*` from 4.2. Check the Tailwind version of the project first: in an older version these classes produce nothing.
- Let flex and grid do the ordering. They follow the direction on their own.
- In an existing file, follow what the file does. Do not mix `ml-*` and `ms-*` on the same elements, and do not convert a file unasked.

### When the app has a right-to-left locale

- Set `dir="rtl"` on the `html` element for that locale. The whole layout mirrors.
- Text aligns with the direction of the interface. A paragraph of three lines or more aligns with its own language (`dir="auto"` on user content).
- All items of one list align the same way, also an item in another script.
- Never reverse the digits of a number. A phone number, an amount and a card number read the same in every language.

| Mirror | Do not mirror |
|---|---|
| Back, next and previous arrows | Logos and brand marks |
| Progress bars, sliders, steppers, rating stars | A checkmark and other universal symbols |
| The order of items that show a sequence | Photos, illustrations and artwork |
| Icons that show text or reading direction (alignment, lists) | Icons of real objects (a clock, a pencil, a camera) |
| Icons that show movement forward or backward | A control that points to a real direction ("to the right") |
| The position of a badge on an icon | The digits of a number |

- An icon that contains a letter needs a version per script, or a version without text.
- Arabic and Hebrew have no capitals and look smaller next to Latin text in capitals. Make them about 2px larger when both stand side by side.
- The numerals in use differ per country, not only per language. Use the number formatter of the locale.
