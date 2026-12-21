# Color, dark mode and translucent surfaces

## One meaning per color

- A color has one job in the whole app. The color of interactive elements is not used for static text. The colors of status (success, warning, danger) are not used as decoration.
- Use the brand color sparingly: for the primary action and for status, not on every control. Too much of it weakens the brand and hides what matters. Let the brand show in the content, not in the controls.
- Use only one filled, colored button per view: the primary action.
- Put color on bold text and larger areas. Color on thin text and tiny elements is hard to see.
- Color means different things in different cultures. Red is danger in one place and good fortune in another. When color carries information, check that it means the same in every locale of the app, and never let color carry it alone.

## Colors are tokens with a purpose

- Name a color after its purpose, not after how it looks: `background`, `surface`, `text`, `text-muted`, `border`, `accent`, `danger`. Use the tokens the project already has (Tailwind theme, CSS variables).
- Do not write a hex value in a view or a component. Add a token when one is missing, and ask the user first when it is a new color for the design.
- Use a token only for its purpose. The border color is not a text color, and the muted text color is not a background.
- Every token has a value for each theme the project has.

## Light and dark

Only when the project has a dark theme. Do not add one unasked.

- The theme follows the system (`prefers-color-scheme`). Do not add a separate switch unless the design asks for one. When there is a switch, "System" is its default.
- The theme can change while the page is open. Nothing is computed once in JavaScript and left behind.
- A dark theme is not the light theme inverted. Backgrounds get dimmer and foregrounds brighter, and each color is chosen on its own.
- In a dark theme, a surface that lies on top (a card, a popover, a modal) is lighter than what is under it. Shadows are barely visible on dark.
- The contrast minimums of [accessibility.md](accessibility.md) hold in every theme. Aim for 7:1 for small text on custom colors.
- An image with a white background glows in a dark theme. Give it a transparent background, or dim it slightly.
- An icon or illustration can need a second version for dark: an outline that was needed on white can go, a dark detail that vanishes needs a light edge.
- Set `color-scheme` in CSS, so form controls and scrollbars of the browser follow the theme.
- Check both themes, also with `prefers-contrast: more`.

## Translucent surfaces and layers

- Blur and translucency belong to the layer of controls that floats above content: a sticky header, a toolbar, a sheet. Not to the content itself. Use them sparingly.
- The more text a surface holds, the more opaque it is. A thin, translucent surface is only for places where seeing what is behind matters.
- Text on a translucent surface meets the contrast minimum over the worst content that can scroll under it. Over bright photos or video, put a dark layer under the controls that is strong enough for the brightest frame. White text straight on a photo needs a black layer of about 55%. Check it with the contrast script.
- The default surface already meets the contrast minimum. On top of that, make the surface solid under `prefers-reduced-transparency: reduce`. Not every browser knows this query, so it can never be the only safeguard.
- Layers show hierarchy: a modal lies above the page, and the page behind it is dimmed. Use few levels, and do not stack modals, popovers and overlays.
- No shadow, glow or blur behind running text, and no shadow on small controls. It makes them harder to read.

## Screens differ

- Look at colors on more than one screen, and in a bright and a dim room. Outdoors colors look darker and duller, in the dark brighter and more saturated.
- Export images in sRGB with the color profile embedded.
- Watch how a photo or illustration changes the colors next to it. A control must not disappear against the artwork behind it.
