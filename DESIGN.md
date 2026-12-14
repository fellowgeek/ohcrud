---
name: "ohCRUD 3.0"
description: "A pastel assembly drawing and a technical manual for the ohCRUD PHP framework."
colors:
  ink: "#2e2345"
  body: "#484057"
  muted: "#665976"
  blue: "#334bee"
  link: "#5b32ae"
  deep: "#39247a"
  paper: "#fffcf6"
  wash: "#f7f1ff"
  select: "#e9dfff"
  rule: "#d6cde0"
  faint: "#e8e1ed"
  rose: "#ffa8c7"
  peach: "#ffb88a"
  lemon: "#ffdd74"
  mint: "#86e3b8"
  sky: "#8dd6ff"
  lilac: "#c9a6ff"
  white: "#ffffff"
  emphasis: "#7940c1"
  explore-paper: "#fff1ba"
  code-ground: "#29213f"
  code-text: "#fff8ef"
  rose-ink: "#972451"
  rose-paper: "#ffdaea"
  rose-wash: "#fff0f5"
  peach-ink: "#943912"
  peach-paper: "#ffdcc5"
  peach-wash: "#fff3e9"
  lemon-ink: "#775005"
  lemon-paper: "#ffefae"
  lemon-wash: "#fff9e4"
  mint-ink: "#106044"
  mint-paper: "#bff3dc"
  mint-wash: "#edfcf4"
  sky-ink: "#155887"
  sky-paper: "#cdeaff"
  sky-wash: "#eff9ff"
  lilac-ink: "#602da3"
  page-label: "#ffd5be"
  page-line: "#a53e25"
  component-label: "#aff0d4"
  component-line: "#116b51"
  theme-label: "#e2ceff"
  theme-line: "#6833a0"
typography:
  display:
    fontFamily: "Space Grotesk, sans-serif"
    fontSize: "clamp(3rem, 5.2vw, 4.6875rem)"
    fontWeight: 700
    lineHeight: 1.045
    letterSpacing: "-.04em"
  headline:
    fontFamily: "Space Grotesk, sans-serif"
    fontSize: "clamp(2rem, 3.1vw, 2.875rem)"
    fontWeight: 700
    lineHeight: 1.14
    letterSpacing: "-.035em"
  title:
    fontFamily: "Space Grotesk, sans-serif"
    fontSize: "2.875rem"
    fontWeight: 700
    lineHeight: 1.14
    letterSpacing: "-.035em"
  section:
    fontFamily: "Space Grotesk, sans-serif"
    fontSize: "1.8125rem"
    fontWeight: 700
    lineHeight: 1.14
    letterSpacing: "-.025em"
  subsection:
    fontFamily: "Space Grotesk, sans-serif"
    fontSize: "1.375rem"
    fontWeight: 700
    lineHeight: 1.14
    letterSpacing: "-.025em"
  body:
    fontFamily: "DM Sans, sans-serif"
    fontSize: "1rem"
    fontWeight: 450
    lineHeight: 1.6
  article:
    fontFamily: "DM Sans, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 450
    lineHeight: 1.72
  action:
    fontFamily: "DM Sans, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 650
    lineHeight: 1.6
  label:
    fontFamily: "DM Sans, sans-serif"
    fontSize: ".9375rem"
    fontWeight: 600
    lineHeight: 1.6
  chapter:
    fontFamily: "DM Sans, sans-serif"
    fontSize: ".9375rem"
    fontWeight: 500
    lineHeight: 1.45
  annotation:
    fontFamily: "DM Sans, sans-serif"
    fontSize: "15px"
    fontWeight: 700
  tool:
    fontFamily: "DM Sans, sans-serif"
    fontSize: ".875rem"
    fontWeight: 550
    lineHeight: 1.5
  code:
    fontFamily: "JetBrains Mono, monospace"
    fontSize: ".9rem"
    fontWeight: 450
    lineHeight: 1.8
rounded:
  key: ".25rem"
  chapter: ".4rem"
  control: ".5rem"
  example: ".75rem"
  panel: ".875rem"
spacing:
  icon-gap: ".375rem"
  action-gap: ".875rem"
  paragraph: "1rem"
  inset: "1.25rem"
  block: "1.5rem"
  section: "2.75rem"
  band: "clamp(4rem, 8vw, 7.5rem)"
components:
  masthead:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.label}"
  button-primary:
    backgroundColor: "{colors.blue}"
    textColor: "{colors.white}"
    typography: "{typography.action}"
    rounded: "{rounded.control}"
    padding: "0 1.4375rem"
  button-primary-hover:
    backgroundColor: "{colors.deep}"
    textColor: "{colors.white}"
  button-secondary:
    backgroundColor: "{colors.white}"
    textColor: "{colors.ink}"
    typography: "{typography.action}"
    rounded: "{rounded.control}"
    padding: "0 1.4375rem"
  button-secondary-hover:
    backgroundColor: "{colors.wash}"
    textColor: "{colors.link}"
  search-trigger:
    backgroundColor: "{colors.white}"
    textColor: "{colors.muted}"
    rounded: "{rounded.control}"
    padding: "0 .75rem"
    width: "17rem"
    height: "2.75rem"
  search-dialog:
    textColor: "{colors.ink}"
    backgroundColor: "{colors.white}"
    rounded: "{rounded.panel}"
    width: "min(42rem, 94vw)"
  search-result-focus:
    rounded: "{rounded.control}"
    padding: ".8rem"
  chapter-link:
    textColor: "{colors.muted}"
    typography: "{typography.chapter}"
    rounded: "{rounded.chapter}"
    padding: ".46rem .625rem"
  topic-index-selected:
    textColor: "{colors.rose-ink}"
    backgroundColor: "{colors.rose-paper}"
  topic-publish-selected:
    textColor: "{colors.peach-ink}"
    backgroundColor: "{colors.peach-paper}"
  topic-quickstart-selected:
    textColor: "{colors.lemon-ink}"
    backgroundColor: "{colors.lemon-paper}"
  topic-deployment-selected:
    textColor: "{colors.mint-ink}"
    backgroundColor: "{colors.mint-paper}"
  topic-api-selected:
    textColor: "{colors.sky-ink}"
    backgroundColor: "{colors.sky-paper}"
  topic-agents-selected:
    textColor: "{colors.lilac-ink}"
    backgroundColor: "{colors.select}"
  search-empty:
    textColor: "{colors.rose-ink}"
  notice-success:
    backgroundColor: "{colors.mint-ink}"
    textColor: "{colors.white}"
  notice-error:
    backgroundColor: "{colors.rose-ink}"
    textColor: "{colors.white}"
  tour-control:
    textColor: "{colors.ink}"
    typography: "{typography.label}"
    rounded: "{rounded.control}"
    padding: ".5rem .875rem"
  tour-control-selected:
    textColor: "{colors.peach-ink}"
    backgroundColor: "{colors.peach-paper}"
  guide-summary:
    padding: "1.25rem .75rem"
  code-example:
    backgroundColor: "{colors.code-ground}"
    textColor: "{colors.code-text}"
    rounded: "{rounded.example}"
  code-body:
    typography: "{typography.code}"
    padding: "{spacing.inset}"
  assembly-label:
    textColor: "{colors.ink}"
    typography: "{typography.annotation}"
  assembly-page:
    backgroundColor: "{colors.page-label}"
  assembly-page-hover:
    textColor: "{colors.page-line}"
  assembly-component:
    backgroundColor: "{colors.component-label}"
  assembly-component-hover:
    textColor: "{colors.component-line}"
  assembly-theme:
    backgroundColor: "{colors.theme-label}"
  assembly-theme-hover:
    textColor: "{colors.theme-line}"
---

# Design System: ohCRUD 3.0

## Overview

**Creative North Star: "The assembly drawing"**

The exploded view of a CMS page doubles as a table of contents. A peach page sits above mint components and a lavender theme. Plum outlines, registration marks and diagonal hatching show how the pieces fit. Follow a label to open the guide for that layer.

A pastel rainbow runs under the masthead and curls beneath the final line of the introduction. Its six colors reappear in the guide directory, chapter list and search results. Warm ivory gives way to white in the manual, where bold labels and underlines keep the navigation clear.

**Key Characteristics**

- A blue Oh face and cobalt primary actions on warm ivory.
- Six pastel colors in guide order, each paired with a visible topic label.
- A linked assembly drawing on pale lilac graph paper.
- Plum headings and dark code examples with a copy control.

## Colors

Cobalt anchors the controls, plum carries the text and six pastels connect the homepage to the manual.

### Primary

- **Cobalt** marks the Oh face, primary actions, focus outlines and the search caret.
- **Violet** emphasizes CMS in the headline. **Link violet** identifies prose links. **Deep violet** darkens links and solid actions on hover.

### Secondary

The masthead stripe and headline underline share this order. Each topic uses a dark ink for text and icons, a paper tint for selected rows and title highlights, and a lighter wash for chapter hover and table headers. The agent topic reuses the shared selection and wash colors.

| Swatch | Guide family | Topic key |
| --- | --- | --- |
| Rose | Getting started | `index` |
| Peach | CMS and admin | `publish` |
| Lemon | Application code | `quickstart` |
| Mint | Deployment | `deployment` |
| Sky | Reference | `api` |
| Lilac | For agents | `agents` |

**The Selection Rule.** Keep each topic’s label and color together across the directory, chapter list and search results. Use bold text for the current chapter and an underline for the active section.

### Neutral

- **Plum ink** anchors headings and navigation. **Body** carries prose. **Muted** recedes on captions, tools and inactive chapter links.
- **Ivory paper** covers the homepage and masthead. **White** gives articles and search a plain reading surface.
- **Rule** separates major regions. **Faint** divides table rows and secondary navigation.
- **Code ground** and **code text** pair dark plum with warm white. Pink, mint, sky, amber and lavender distinguish keywords, strings, variables, numbers and comments.

## Typography

Space Grotesk sets the wordmark and headings. DM Sans carries prose, labels and drawing annotations. Both fall back to sans-serif. JetBrains Mono falls back to monospace and disables ligatures so code punctuation stays distinct.

### Hierarchy

- **Display** fits the introduction across three lines. At widths up to 63rem it uses 5.5vw, then switches to the smaller of 10.3vw and 4rem at 50rem.
- **Headline** scales across homepage sections. **Title**, **section** and **subsection** step down through a guide at approximately 2.7, 1.7 and 1.3 times the desktop article size.
- **Body** sets the default rhythm. **Article** opens up the line spacing for procedures and lists. **Action** puts extra weight on button text.
- **Label** identifies navigation and tour controls. **Chapter** leaves room for long titles. **Tool** keeps Markdown downloads and copy actions secondary.
- **Annotation** grows to 19px at 63rem and 23px at 50rem inside the SVG as the drawing scales down.
- **Code** sets examples. Inline identifiers use .875em on a pink background. Table cells use .91em for inline code.

## Layout

The homepage centers an 89.2% wrapper capped at 80.25rem. The introduction splits 46.5% for text and 53.5% for the assembly. The tour, installation and guide directory split 38% and 55% with a 7% gap. The agent section gives the text 58% and the actions 40%.

The manual centers a 93% wrapper capped at 90rem. A sticky chapter list (14–18rem) and section outline (11–14rem) flank an article up to 46rem wide. The masthead stays in view at 5.5rem on the homepage and 4.75rem in the manual.

Separate article paragraphs by 1rem and inset examples and tables by 1.5rem vertically. Allow 2.75rem above major article sections. Homepage bands use fluid vertical padding, with 4.75rem around the shorter agent section.

| Maximum width | Layout change |
| --- | --- |
| 82rem | Tighten masthead, tour and reference links. |
| 74rem | Widen the homepage wrapper to 92% and move the article outline into a disclosure below the title. |
| 63rem | Switch to the menu button, reduce the masthead to 4.5rem and stack the lower homepage sections. |
| 50rem | Use a 90% wrapper, a 4.125rem masthead and a collapsible chapter list. Move the assembly below the introduction. |
| 36rem | Reduce search to its icon, stack reference links and wrap installation commands. |
| 23rem | Reduce button padding and type to fit narrow screens. |

## Elevation & Depth

Flat bands separate the page sections. Pale yellow carries the framework links, a rose wash surrounds installation and lilac frames the agent resources. The drawing uses shaded edges, hatching and dashed projection lines to show depth. Hover or keyboard focus raises the chosen layer by 9px over 400ms while its leader stays fixed. Reduced motion removes the lift and transitions.

### Shadow Vocabulary

**The Dialog Rule.** Reserve the soft shadow (`0 24px 72px #21183736`) and translucent plum backdrop (`#291d3ca3`) for modal search. Keep screenshots, code examples and navigation flat.

## Shapes

Control corners soften at .5rem. Keycaps and chapter links use tighter curves. Code examples, tables and article images share .75rem corners. The wider tour screenshots and search dialog use .875rem. Interface icons use 1.2em inline SVGs with 1.8 stroke width.

## Components

### Masthead and headline

The sticky masthead ends in six equal 4px-high swatches. A 2px underline marks the current destination. The headline repeats the colors in six curved SVG strokes beneath “built in.” The ribbon spans 103% of the phrase.

### Assembly drawing

Each labeled layer is a link. Its leader uses a darker shade of the label fill. A 24px drafting grid with 120px major lines fades toward the copy. A 6px hatch, four registration crosses and dashed projections align the layers. Hover and focus underline the label, change the text to the leader color and thicken the line from 1.5 to 2.5 SVG units.

### Actions and links

A solid action leads to the next task. A white outlined action gives the companion resource equal height. The pair starts at a minimum height of 3.5rem with a .875rem gap. Pressing moves a button down 1px unless reduced motion is active. Body links keep a visible underline. Arrows beside guide links shift 3px on hover.

### Navigation and guide lists

The chapter list marks the current page with bold text and a tinted row. The section outline tracks the reader’s position. Guide summaries fill with the topic tint on hover and when open. Their chevron rotates 180 degrees. A matching highlight spans the lower part of each guide title from 68% to 95% of the line box. Keyboard focus normally uses a 3px cobalt outline offset by 4px.

### Admin tour

Three controls switch the description and linked screenshot together. Bold text on peach marks the pressed control. Hover uses a lighter wash. The tour heading carries the same peach highlight as the CMS guides. A caption identifies the sample installation. With scripting off, the page shows all three examples in sequence.

### Search

The outlined trigger opens a dialog with a search field, close button, status and scrollable results. A focused search row takes a lilac wash and cobalt bottom border. A blank field suggests guides. A dark rose message suggests a shorter query or a reload if the index is unavailable. Arrow keys move focus through the results. Enter opens a match and Escape closes the dialog. Hovered and focused results use the matching topic tint. Focused results keep the outline inside the row.

### Code, tables and copy tools

A toolbar separates the language label and copy button from the scrollable code. The copy button uses a white focus ring on plum. Page tools offer both a Markdown download and a copy action. Copy controls disable during the operation, briefly show “Copied” on success and announce a fallback on failure. The confirmation uses white on dark mint and the error uses white on dark rose. Tables use tabular numbers, a tinted header and horizontal scrolling within a thin border.

## Do's and Don'ts

### Do:

- **Do** keep rose, peach, lemon, mint, sky and lilac in guide order across the 4px stripe and the headline ribbon.
- **Do** keep the 24px and 120px grid behind the assembly and fade it toward the text.
- **Do** keep the article within 46rem and let wide reference tables scroll inside their border.
- **Do** give each diagram link the same underline and 2.5-unit leader on hover and keyboard focus.

### Don't:

- **Don't** rely on color alone to identify a topic or active page. Keep the label and its bold or underlined state.
- **Don't** extend the search shadow to the sticky masthead, article navigation or screenshots.
- **Don't** move a leader with its plate during the 9px lift.
- **Don't** hide the three admin examples when JavaScript is unavailable.
