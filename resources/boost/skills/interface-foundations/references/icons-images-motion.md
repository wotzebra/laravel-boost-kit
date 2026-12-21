# Icons, images and motion

## Icons

- Use the icon set of the project. One family, one style. Do not mix sets, and do not draw an icon when the set has one.
- An icon shows one idea with a familiar picture. Use the standard picture for a standard action: a trash can to delete, a magnifying glass to search, a plus to add, a pencil to edit, an x to close, three dots for more.
- One picture has one meaning in the whole app, and one action has one picture.
- An icon without text is only for actions everyone knows. In doubt, add the label.
- All icons have the same size, stroke width and level of detail. Match the stroke to the weight of the text next to it.
- Size an icon relative to its text (`1em`, `1.25em`) and align it to the text optically. A shape that is heavier on one side (a download arrow, a play triangle) needs a nudge to look centered.
- Use the outline version next to text and in navigation. Use the filled version for the selected or active state.
- A small icon that is hard to read gets an enclosing shape (a circle or a square). A slash through an icon means "off" or "not available".
- Icons are SVG and take their color from the text (`currentColor`), so they follow the theme and the state of the control.
- Avoid text in an icon. Letters must be translated and follow the reading direction.
- Draw people without gender, and avoid pictures that are only understood in one culture.
- An icon next to its label is decoration: `aria-hidden="true"`. An icon on its own is a control or carries meaning: it needs an accessible name. See [accessibility.md](accessibility.md).
- In a right-to-left locale, some icons mirror. See [layout-and-typography.md](layout-and-typography.md).
- Check the license of an icon set before using an icon as a logo or an app icon.

## Favicon and app icon

- One idea, few shapes, a simple background. The icon is recognized at a glance at 16 pixels.
- No thin lines and no fine detail. They disappear at small sizes. Make a simpler version for the smallest size when needed.
- No text, apart from one letter when that is the mark. No photos, and no copy of the interface.
- The same design everywhere the app appears: the browser tab, the home screen, a mail.
- It stays visible on a light and on a dark background.
- The favicon of a browser tab fills its square. It is not cropped, and room around the mark only makes it smaller.
- The icon for a home screen (`apple-touch-icon`, a maskable icon in the web app manifest) is cropped by the phone to its own shape. Give it an opaque background, keep the mark in the center with room around it, and do not round the corners yourself.

## Images

| Kind of image | Format |
|---|---|
| Icons, logos, flat illustrations | SVG |
| Photos | A modern format (WebP or AVIF) with JPEG as fallback |
| Graphics with sharp edges or transparency that can not be SVG | PNG, with a palette of 8 bits when the image has few colors |

- Serve an image at the size it is shown, for every pixel density: `srcset` and `sizes`, or the conversions of the media library the project uses. A screen with a density of 2 or 3 needs two or three times the pixels.
- Give every `img` its `width` and `height`, so the page does not jump while loading.
- Never stretch an image. Crop it (`object-fit: cover`) and keep the subject visible at every width.
- Export in sRGB with the color profile embedded.
- An image with meaning has alternative text. A decorative one has `alt=""`.
- Show a range of people in photos and illustrations: ages, backgrounds, bodies, abilities. Do not confirm a stereotype (the doctor is not always a man). Show places and things that people recognize as their own.
- Check images on a real phone and a real large screen. An image that looks right in the design can be blurry or cropped wrong elsewhere.

## Motion

### When to animate

- Motion has a job: it shows where something came from, that an action worked, or what changed. No motion for its own sake.
- Do not animate what people do all day. A button they press a hundred times does not bounce.
- Motion is never the only way to tell something. The same information is in text or in the state of the page.

### How

- Short and exact: about 150 to 300 milliseconds for a transition in the interface. A change of the whole page may take a little longer.
- Motion follows the action and makes sense. A panel that slid in from the right leaves to the right.
- Never make people wait for an animation. They can act while it runs, and an action cancels it.
- Start an attention cue small (a dim, a tint, a small move), and make it stronger only when needed.
- Keep the surroundings of a task calm: no moving background, no looping animation next to a form or a text.
- Keep motion out of the edges of the screen. It pulls the eye away.
- Animate `transform` and `opacity`. They stay smooth. Aim for 60 frames per second.

### Reduced motion

Under `prefers-reduced-motion: reduce` (Tailwind: `motion-reduce:` and `motion-safe:`):

- Remove motion that starts on its own or repeats: parallax, auto-scroll, looping and background animation.
- Replace movement, zoom and scale by a fade, or by no transition.
- Remove bounce and spring effects.
- Do not animate into or out of a blur.
- Keep what is needed to understand a change: a short fade is fine.
- JavaScript animation follows the same setting: check `matchMedia('(prefers-reduced-motion: reduce)')`.

### Video and sound

- Nothing plays on its own with sound. A video that starts by itself is muted, has visible controls and can be paused.
- The next video does not start on its own. The person chooses to continue.
- A sound is short, can be turned off and is never the only signal.
- When a live connection drops (Livewire polling, Echo, a websocket), mark the data as out of date. Do not leave it looking live.
