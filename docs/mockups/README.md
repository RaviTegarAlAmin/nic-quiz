# Mockups: m1-mockup-options

Design directions for the new NIC-Quiz look. Spec: `docs/specs/m1-mockup-options.md`.

## Where

- Tool: FigCraft on the owner's PC, window mode (`.agentic/scripts/figcraft.py`).
- File: **Nic-Quiz New Mockup** (open in the FigCraft window, not saved to a path yet).
- Font: **Inter** (Regular, SemiBold, Bold). Figtree, the app's font, is not installed in
  FigCraft (`text.fonts {"family":"Figtree"}` returns nothing), so the spec's fallback is used.

| Page | Main frame (layer id) | Screenshot |
|------|-----------------------|------------|
| Foundations | `Foundations` (2), 1440 wide | `foundations.png` |

## Review settings (`design.configure`)

Preset `recommended`, grid 4, radii 8 / 12 / 999 (pill), brand colours from `tailwind.config.js`:
`#F4F1DE` (cream), `#6546E0` (indigo), `#81B29A` (sage), `#F2CC8F` (sand), `#E07A5F` (terracotta).

## Variables

### `Theme` (modes `A`, `B`, `C`)

Mode A is the app's current palette. B and C are copies of A for now; the option tasks set
their own values. The source shade in `tailwind.config.js` is in brackets.

| Variable | A |
|----------|---|
| `bg/page` | `#F4F1DE` (primary-500, cream) |
| `bg/surface` | `#FFFFFC` (primary-100) |
| `bg/subtle` | `#F7F6E9` (primary-400) |
| `text/primary` | `#1F2937` (Tailwind gray-800) |
| `text/muted` | `#4B5563` (Tailwind gray-600, used by the dashboard views) |
| `text/on-accent` | `#FFFFFC` (primary-100) |
| `border/default` | `#DBD4B4` (primary-600, sand) |
| `accent/default` | `#6546E0` (secondary-400, indigo) |
| `accent/subtle` | `#EDE1FA` (secondary-100) |
| `status/success` | `#488563` (success-700, sage) |
| `status/warning` | `#B58650` (warning-700, sand) |
| `status/danger` | `#C9664D` (danger-600, terracotta) |

### `Scale` (one mode, `Default`)

`space/4`, `space/8`, `space/12`, `space/16`, `space/24`, `space/32`, `radius/8`, `radius/12`,
`radius/pill` (999). Gaps, paddings and corner radii of the components and the page frame are
bound to these.

## Components (on the Foundations page)

All built with auto layout; fills, strokes and text colours bound to `Theme` variables.
Icons are simple shape placeholders (no icon library).

| Component | Layer id | Variants | Text properties |
|-----------|----------|----------|-----------------|
| `Button` (set) | 111 | `Variant=Primary` (54), `Variant=Outline` (56) | `Label` |
| `Input` | 62 | - | `Placeholder` |
| `Card` | 69 | - | `Title`, `Body` |
| `Nav item` (set) | 112 | `State=Default` (78), `State=Active` (81) | `Label` |
| `Tag` (set) | 113 | `Status=Success` (89), `Warning` (92), `Danger` (95), `Neutral` (98) | `Label` |
| `Stat` | 105 | - (frame `Icon slot` 106 holds the icon placeholder) | `Label`, `Value` |

Option pages place **instances** of these and set their main frame to their `Theme` mode
(`variable.setMode {ids, collection: "Theme", mode: "A"|"B"|"C"}`).
