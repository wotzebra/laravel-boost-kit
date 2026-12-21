# Accessibility

An accessible interface has three qualities:

- **Intuitive:** it uses familiar, consistent interactions.
- **Perceivable:** no information depends on one sense. What is shown by color is also in text, what is said in sound is also on screen.
- **Adaptable:** it follows the settings of the person: text size, zoom, contrast, motion, color scheme.

Disability is a spectrum, and everyone is on it at times: a broken arm, bright sun on a screen, a noisy train. Building for it helps every user.

## Seeing

### Text size and zoom

- Set font sizes in `rem`, never in `px`. The browser font size of the person then scales all text.
- Body text is at least `1rem` (16px). No text is smaller than `0.75rem` (12px). A thin or light font needs a larger size than a regular one.
- Do not use font weights below 400 for text that must be read.
- The page stays usable at 200% zoom. Nothing overlaps, nothing is cut off and nothing is lost.
- Never disable zoom: no `user-scalable=no` and no `maximum-scale` in the viewport meta tag.
- Do not give a fixed height to an element that holds text. Let rows, buttons and cards grow when the text gets larger or longer.
- When space gets tight, stack elements that stood side by side, and use fewer columns.
- When text grows, icons that carry meaning grow with it: size them in `em` or `rem`.

### Contrast

| What | Minimum contrast with the background |
|---|---|
| Text smaller than 24px (or smaller than 18.66px when bold) | 4.5:1 |
| Text of 24px and larger, or bold text of 18.66px and larger | 3:1 |
| Icons, borders of inputs, focus indicators, the parts of a chart | 3:1 |
| Small text on custom colors, as a target | 7:1 |

- Check every theme on its own. A pair that passes in the light theme can fail in the dark one.
- Placeholder text and disabled-looking text that people still need to read also follow these values.
- Under `prefers-contrast: more` (Tailwind: `contrast-more:`), give borders and secondary text a stronger color when the default is close to the minimum.
- Check text on an image or a gradient at its worst spot. Put a solid or dimmed layer behind text when the image is busy.

### Color is never the only signal

- Red and green are hard to tell apart for many people, and other pairs (such as blue and orange) for some.
- An error has an icon and a text, not only a red border.
- A required field says so in text or with a symbol that is explained.
- A link in running text is underlined.
- A status has a label ("Paid", "Overdue"), not only a colored dot.
- Chart series differ in shape, pattern or direct label, not only in color.

### Screen readers

- Use the HTML element that matches the job. A `div` with a click handler is not a button.
- Every page has one `h1` and headings that go down one level at a time.
- Use landmarks: `header`, `nav`, `main`, `footer`. Give two `nav` elements each an `aria-label`.
- Every image with meaning has an `alt` that says what the image tells in this context. A decorative image has `alt=""`.
- A control that only shows an icon has an accessible name (`aria-label`, or visually hidden text). The name says the action ("Delete invoice 2024-031"), not the picture ("Trash can").
- A status message that appears without a page load and does not take the focus (a toast, a result count, a summary of errors above a form) is announced: `role="status"` for information, `role="alert"` for an error. The element is already in the page before its text changes, otherwise nothing is read out. Keep the region small: never a whole Livewire component. An error of a single field does not need it. It is read through the focus and `aria-describedby` (see Forms).
- The `html` element has the right `lang`, and a passage in another language has its own `lang`.
- Hide what is hidden for everyone: `hidden` or `display: none`. Do not leave closed menus and off-screen panels reachable.

## Hearing

- Video with speech has captions. Audio has a transcript.
- Information that is only visible in a video is also described in text or in an audio description.
- A sound is never the only signal. A success or error sound comes with a visible message.

## Moving and touching

### Target size

| Control | Size |
|---|---|
| Default for anything that can be touched | 44 by 44 CSS pixels |
| Compact control in a dense desktop screen (a table, a toolbar), as the minimum | 28 by 28 |

- A link inside a sentence is exempt: it has the height of its line.
- The target can be larger than what is drawn. Give a small icon padding until the clickable area has the size.
- Keep about 12px between controls that have a visible border or background, and about 24px between controls that do not (icon buttons, text links), measured from what is visible.
- Do not let the hover or focus state of one control cover another control.

### Gestures and pointer

- Use the simplest interaction for an action that is used often: a click or a tap.
- Every gesture has an alternative. Swipe to delete also has a delete button. Drag to reorder also has "move up" and "move down", or works with the keyboard.
- Nothing is only reachable on hover. A tooltip, a menu or a row action that appears on hover also appears on focus and on tap.
- Do not require precise or fast movements, long presses or two fingers.

## Keyboard

- Every action works with the keyboard alone: Tab and Shift+Tab to move, Enter and Space to activate, arrow keys inside a widget (tabs, menus, radio groups), Escape to close.
- The focus order follows the visual order. Do not use a positive `tabindex`.
- The focus indicator is always visible. Never remove an outline without a replacement that has a contrast of 3:1. Style it with `:focus-visible`.
- A modal keeps the focus inside while it is open, closes with Escape and gives the focus back to the control that opened it. Prefer the modal of the component library, or the `dialog` element opened with `showModal()`. A `dialog` that is opened with the `open` attribute does none of this.
- After a Livewire or Vue update, the focus stays on a sensible element. It is not lost because the element was replaced.
- Do not override shortcuts of the browser or the operating system.
- A page with a long navigation has a "Skip to content" link as its first focusable element.

## Thinking and attention

- Keep interactions simple and the same everywhere. The same action looks and behaves the same on every page.
- Split a long task into steps with one decision per screen.
- Do not put a time limit on reading. A message that needs attention (an error, a warning, something to act on) stays until the person closes it. Only a plain confirmation may disappear on its own.
- A limit that exists for security stays: the lifetime of a session, a reset link, a one-time code. Do not lengthen or remove it. Say in the interface how long it is valid, and warn before a session ends when work could be lost.
- Ask for confirmation before an action that is hard to undo, and name what will happen ("Delete 3 invoices"). Better: make it possible to undo.
- Nothing plays on its own with sound. Whatever moves by itself (a muted video, a carousel) has a visible control to pause and stop it.
- Nothing flashes. Content never flashes more than three times per second.
- Keep fast, blinking and looping animation out of the interface. See [icons-images-motion.md](icons-images-motion.md) for the motion rules.

## Forms

- Every field has a visible `label` that is linked to it. A placeholder is not a label.
- Related fields (a group of radios, an address) sit in a `fieldset` with a `legend`.
- Use the right `type`, `inputmode` and `autocomplete`, so the right keyboard shows and the browser can fill in what it knows.
- An error message is linked to its field with `aria-describedby`, and the field has `aria-invalid="true"`.
- After a failed submit, everything the person typed is still there, and the focus goes to the first field with an error or to a summary of the errors.
- Do not block pasting, in any field.
