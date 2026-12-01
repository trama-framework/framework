![The Trama logo on black](preview/hero.svg)

# Trama brand

The visual identity of Trama. Everything that carries the name (website, documentation, the panel's own defaults, presentations) starts from the files in this folder.


## The name

*Trama* is a Portuguese word. In weaving it is the **weft**: the thread that runs across the loom, over and under the fixed threads of the warp, and turns loose threads into fabric. By extension it also means the mesh itself, and the plot of a story: the way separate things are woven into one.

That is what the framework does. A panel is made of pieces that already exist somewhere else (the data and the rules live behind an API), and Trama is the thread that crosses them and holds them together as one screen. It adds no rules of its own and it skips none.

## The idea

The symbol is the letter T built from five basket-weave tiles, each one turned against its neighbour. Equal pieces, fitted by a rule: a Trama screen is built the same way, from blocks that combine in any order with nothing hidden between them.

The tone is direct and unadorned. Titles are set in a code typeface, because this is a tool for people who write code. One colour does all the accent work.

## The logo

![The logo on dark, on lime and on light](preview/logo.svg)

| File | Use |
|---|---|
| [`logo/lockup.svg`](logo/lockup.svg) | Symbol and wordmark, for dark backgrounds. The default logo |
| [`logo/lockup-black.svg`](logo/lockup-black.svg) | All black, for lime backgrounds and for one-colour printing |
| [`logo/lockup-on-light.svg`](logo/lockup-on-light.svg) | Black with the lime tile behind the centre, for light backgrounds |
| [`logo/lockup-bone.svg`](logo/lockup-bone.svg) | One colour, for dark backgrounds where lime is not available |
| [`logo/symbol.svg`](logo/symbol.svg) | Symbol alone, for dark backgrounds |
| [`logo/symbol-black.svg`](logo/symbol-black.svg), [`logo/symbol-bone.svg`](logo/symbol-bone.svg) | Symbol alone, one colour |
| [`logo/symbol-on-light.svg`](logo/symbol-on-light.svg) | Symbol alone, for light backgrounds |
| [`logo/wordmark.svg`](logo/wordmark.svg) | Wordmark alone |
| [`logo/favicon.svg`](logo/favicon.svg) | Browser tab icon |

The wordmark is drawn as outlines, so the files need no font installed.

## The symbol

![How the symbol is built, its clear space and its sizes](preview/symbol.svg)

- It sits on a 64 unit grid: tiles of 16, bars of 6, gaps of 4.
- The centre tile of the top row is the lime one. In one-colour versions every tile has the same colour.
- Clear space: one tile (a quarter of the symbol's width) on every side.
- The smallest size is 16 pixels.

![What not to do with the symbol](preview/misuse.svg)

Also: do not place it on a photograph, and do not set the wordmark in another typeface.

## Colour

![The colour palette](preview/palette.svg)

| Name | Value | Role |
|---|---|---|
| Black | `#0A0A0A` | Background of the dark theme. Text of the light theme |
| Charcoal | `#171717` | Surfaces and code blocks on dark |
| Line | `#2E2E2E` | Borders on dark |
| Lime | `#C8F03C` | The only accent |
| Grey | `#A3A3A3` | Secondary text on dark |
| Bone | `#F2F2F0` | Text of the dark theme. Background of the light theme |
| White | `#FFFFFF` | Surfaces on light |
| Line, light | `#D9D9D4` | Borders on light |
| Grey, dark | `#5C5C5C` | Secondary text on light |

Why these: black and bone instead of pure black and white, so long reading is comfortable. Lime because it is as far as a colour gets from the amber of Filament and from the blues of corporate software, and because it stays vivid on black without help from a gradient or a glow.

Rules:

- Lime on dark may be text, a border or a fill. Text on a lime fill is always black.
- Lime on light is never text and never a thin line: its contrast is too low. On light it is only a fill behind black text.
- There is no second accent colour. States such as error and success use their own colours only inside the product, never in the brand.
- One supporting colour exists, signal red: `#FF4D4D` on dark, `#D93025` on light. It has a single use, to mark in a diagram the path that breaks the rules. Never a button, a title, a link or emphasis in text.
- No gradients, no shadows, no rounded corners. This holds for the brand surfaces: website, documentation, presentations. A panel built with Trama keeps the rounded corners and shadows inherited from Filament, and sets them in its own theme.

## Type

![The typefaces](preview/type.svg)

| Role | Typeface | Weight |
|---|---|---|
| Titles, navigation, buttons, labels | [JetBrains Mono](https://www.jetbrains.com/lp/mono/) | 800 for titles, 700 for small labels |
| Running text | [Inter](https://rsms.me/inter/) | 400, 600 for emphasis |
| Code | JetBrains Mono | 400 |

Both typefaces are under the SIL Open Font License.

- Titles use tight letter spacing (`-0.02em` to `-0.03em`). Small uppercase labels use `0.08em`.
- Running text is never set in the code typeface. A page of monospaced prose is tiring.

## Themes

![The dark and the light theme applied](preview/themes.svg)

- Dark is the default. Light exists for long reading.
- A link on dark is lime. A link on light is black with a lime underline.
- Code blocks are dark in both themes.

The values are in [`tokens.css`](tokens.css) as CSS variables, with `[data-theme='light']` switching the theme, and in [`tokens.json`](tokens.json) as data.

## Motion

The symbol is made of equal tiles, and tiles can move. Tiles that drift, turn and come together into the symbol are the signature animation of the brand: they say that Trama is versatile, built from pieces that fit in more than one way.

- Motion is allowed when it says something: the tiles coming together, or the direction of a flow in a diagram. It is never decoration.
- With reduced motion requested, an animation shows its final, still state.
- No animation delays reading or moves the text.
- As an animated background, and only there, the symbol may be faded and cut by the edge of its section. The rules of clear space and of solid colour above are for the logo.


## Voice

Plain statements. What Trama does, why, and what it costs. No superlatives. When Trama is compared with Filament, the comparison is specific, fair and verifiable: Trama starts from Filament and says so.

## Rebuilding the files

The logo files and the sheets on this page are generated by [`tools/build.py`](tools/build.py), which draws the text as outlines from the font files. Run it again after changing a colour or the symbol, so the files and this page do not drift apart. The script says which font files it needs.
