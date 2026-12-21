---
name: interface-foundations
description: Builds and reviews user interfaces so they are accessible, legible, clearly worded and respectful of the people who use them. Based on the foundations of Apple's Human Interface Guidelines and the Humane by Design principles, translated to web apps. Use when creating or changing anything a person sees or reads, such as a Blade view, a Livewire, Vue or Filament component, a form, a mail or notification, CSS or Tailwind classes, colors, icons, images, animations, and interface text like labels, validation messages, error messages, empty states and translation files. Also use when a feature collects personal data, asks for consent, sends notifications or shows a feed. Do not use for API-only endpoints, console commands or code that has no output for people.
---

# Interface foundations

Rules for everything a person sees, reads or operates. They come from two sources:

- **Apple's Human Interface Guidelines, Foundations.** Written for Apple platforms. Only the parts that hold for a web app are kept, and they are translated: points became CSS pixels, system settings became media queries, Dynamic Type became `rem` and browser zoom. Where Apple refers to WCAG, the WCAG value is used.
- **Humane by Design.** Seven principles for products that respect the time, attention and data of people.

See [references/sources.md](references/sources.md) for what was taken from which page and what was left out.

## Scope

- The rules apply to what you add or change. Do not rework existing screens, texts or styles to match them unless the user asks. Report what you notice instead.
- The design and the defaults of the component library of the project (Filament, Flux, a UI kit) count as given. Do not override their sizes, colors or spacing, and do not report their known defaults one by one.

## Critical rules

1. **The design is the source of truth.** Do not restyle, recolor or reword a design on your own. When a design breaks a rule of this skill, build it as designed, and report the conflict to the user with the measured value and a proposal (for example "the gray label has a contrast of 3.1:1, `#6b7280` would give 4.8:1"). One exception: when the design or the brief breaks rule 12, ask before you build.
2. **Use what the project already has.** Reuse the existing components (Blade components, Livewire, Flux, Filament), design tokens and Tailwind theme before you write new markup or a new color. Follow the conventions of the file you edit. Familiar components behave the way people expect.
3. **Contrast.** Text has a contrast of at least 4.5:1 with its background. Large text (24px, or 18.66px bold) and the parts of a control or icon that people need to see have at least 3:1. Check every new pair of colors with the contrast script (see Step 4).
4. **Never color alone.** State, errors, required fields, links in running text and chart series are also told apart by text, an icon, a shape or an underline.
5. **Keyboard.** Everything that works with a mouse works with the keyboard alone, in a logical order, with a focus indicator that is always visible.
6. **Target size.** A control is 44 by 44 CSS pixels by default. In a dense desktop screen (a table, a toolbar) it may be smaller, but never below 28 by 28. A link inside a sentence is exempt. Leave room between controls: see [references/accessibility.md](references/accessibility.md).
7. **Text size.** Set font sizes in `rem`. In markup you write yourself, body text is at least `1rem` and no text is smaller than `0.75rem`. The page works at 200% zoom and at a width of 320 CSS pixels. Never disable zoom.
8. **Motion is optional.** Animation has a purpose, is short and never blocks an action. Under `prefers-reduced-motion: reduce` it is removed or replaced by a fade.
9. **Names.** Every input has a visible label. Every control that only shows an icon has an accessible name. Every image that carries meaning has alternative text.
10. **Errors help.** An error stands next to its field, does not blame and says how to fix the problem.
11. **Text.** Text you add or change is plain, short and specific, and a button is a verb that says what happens. Store it the way the project stores its text: in translation files when the project uses them.
12. **No dark patterns.** Ask only for the data the feature needs, at the moment it is needed. Leaving (unsubscribe, delete account, cancel) is as easy as joining. Never mislead with wording, color or placement.

## Step 1: Find what the project has

Before writing markup, check:

- The stack and its versions: Blade, Livewire, Vue or Inertia, Filament, Tailwind (and which major version) or plain CSS.
- The components and tokens that exist: `resources/views/components`, the Tailwind theme or CSS variables, the icon set.
- Whether there is a dark theme, and how it switches: a `prefers-color-scheme` query or a class on the `html` element. Do not add a dark theme to a project that has none, unless the user asks for it.
- How text is stored: translation files in `lang/` or literal text. Which locales exist, and whether one of them is written from right to left (Arabic, Hebrew, Persian, Urdu).

## Step 2: Read the reference for the work

| The work touches | Read |
|---|---|
| Any markup, form or interactive component | [references/accessibility.md](references/accessibility.md) |
| Colors, a theme, dark mode, translucent surfaces | [references/color.md](references/color.md) |
| Page structure, spacing, responsive behavior, fonts, a right-to-left locale | [references/layout-and-typography.md](references/layout-and-typography.md) |
| Any text: labels, buttons, messages, mails, translation files | [references/writing.md](references/writing.md) |
| Icons, images, a favicon, animation, video or sound | [references/icons-images-motion.md](references/icons-images-motion.md) |
| Personal data, consent, sign-up, notifications, mails, feeds, deleting or cancelling | [references/privacy-and-humane-design.md](references/privacy-and-humane-design.md) |

## Step 3: Build

- Start from semantic HTML: `button` for an action, `a` for navigation, `label` for a field, headings in order, lists for lists, `table` for tabular data. Add ARIA only where HTML has no element for it.
- Put the most important content first in the source, at the top and at the start of the line.
- Build the smallest screen first, then widen.

## Step 4: Check in the browser

Check the result with the `agent-browser` skill, not only by reading the code.

| Check | How |
|---|---|
| Keyboard | Walk through the page with `agent-browser press Tab` and `press Enter`. Every control is reached, in order, and the focus is visible on a screenshot. |
| Names of controls | `agent-browser snapshot -i` lists the interactive elements as assistive technology sees them. An element without a name, or with a name like "button", fails. Add `-C` to also see elements that only have a click handler: those should have been a `button` or an `a`. |
| Headings and images | `agent-browser snapshot` shows the full tree. Headings go down one level at a time, and every image with meaning has a name. |
| Small screen | `agent-browser set viewport 320 800`. Nothing is cut off, and the page does not scroll sideways. A data table, a map or a block of code may scroll inside its own container. |
| Zoom | `agent-browser set viewport 640 400 2` shows a 1280 by 800 screen at 200% zoom. Text does not overlap and nothing is lost. |
| Larger text | `agent-browser eval "document.documentElement.style.fontSize='200%'"`. All text grows. Text that stays the same has a size in `px`. |
| Dark theme | When the project has one: `agent-browser set media dark`, or set the class the project uses. Check contrast again and look for images with a white background. |
| Reduced motion | `agent-browser set media light reduced-motion`. No element slides, scales or loops. |
| Contrast | `php <skill-folder>/scripts/contrast.php '<text color>' '<background color>'` for every new pair. |
| Long text | Put a long name and the longest translation in the page. Text wraps, it is not cut off. |

Put the browser back when you are done: `agent-browser set viewport 1280 720` and `agent-browser set media light`.

The contrast script takes `#rgb`, `#rrggbb`, `#rrggbbaa`, `rgb()` and `oklch()`, so the values of a Tailwind theme and of `getComputedStyle` work as they are. A translucent text color is blended over the background. For a translucent background, add the color behind it as a third argument.

```bash
php <skill-folder>/scripts/contrast.php '#6b7280' '#ffffff'
php <skill-folder>/scripts/contrast.php 'oklch(55.1% 0.027 264.364)' 'oklch(98.5% 0.002 247.839)'
php <skill-folder>/scripts/contrast.php '#ffffff' 'rgb(0 0 0 / 55%)' '#ffffff'
```

## Step 5: Report

Tell the user:

- Every rule that the design breaks, with the measured value and a proposal.
- Problems you noticed in existing screens that you did not change.
- Every check of Step 4 that you could not run.
- Every decision that belongs to a person and not to you: wording with legal weight, a consent text, what data to collect.
