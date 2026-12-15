---
name: Artisan Coffeehouse AI E-Service
colors:
  surface: '#fcf9f5'
  surface-dim: '#dcdad6'
  surface-bright: '#fcf9f5'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f6f3ef'
  surface-container: '#f0ede9'
  surface-container-high: '#eae8e4'
  surface-container-highest: '#e5e2de'
  on-surface: '#1c1c1a'
  on-surface-variant: '#57423b'
  inverse-surface: '#31302e'
  inverse-on-surface: '#f3f0ec'
  outline: '#8a726a'
  outline-variant: '#dec0b7'
  surface-tint: '#a23e18'
  primary: '#9f3c16'
  on-primary: '#ffffff'
  primary-container: '#bf542c'
  on-primary-container: '#fffbff'
  inverse-primary: '#ffb59c'
  secondary: '#745853'
  on-secondary: '#ffffff'
  secondary-container: '#fed7d0'
  on-secondary-container: '#795c57'
  tertiary: '#7c5400'
  on-tertiary: '#ffffff'
  tertiary-container: '#9c6b00'
  on-tertiary-container: '#fffbff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#ffdbcf'
  primary-fixed-dim: '#ffb59c'
  on-primary-fixed: '#390c00'
  on-primary-fixed-variant: '#822801'
  secondary-fixed: '#ffdad4'
  secondary-fixed-dim: '#e3beb8'
  on-secondary-fixed: '#2b1613'
  on-secondary-fixed-variant: '#5b403c'
  tertiary-fixed: '#ffdeae'
  tertiary-fixed-dim: '#fdba45'
  on-tertiary-fixed: '#281900'
  on-tertiary-fixed-variant: '#604100'
  background: '#fcf9f5'
  on-background: '#1c1c1a'
  surface-variant: '#e5e2de'
  brand-primary-hover: '#AB4823'
  surface-card: '#FFFFFF'
  surface-subtle: '#F3EDE4'
  text-main: '#241814'
  text-muted: '#6E5D53'
  border-subtle: '#E8DED3'
  status-success: '#2D6A4F'
  status-success-bg: '#E8F5E9'
  status-warning: '#B06500'
  status-warning-bg: '#FFF3E0'
  status-error: '#BA1A1A'
  status-promo-text: '#B78103'
  status-promo-bg: '#FFF8E1'
typography:
  display-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: '700'
    lineHeight: 34px
    letterSpacing: -0.02em
  display-lg-mobile:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 30px
    letterSpacing: -0.02em
  heading-1:
    fontFamily: Plus Jakarta Sans
    fontSize: 22px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  heading-2:
    fontFamily: Plus Jakarta Sans
    fontSize: 18px
    fontWeight: '600'
    lineHeight: 24px
  heading-3:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '500'
    lineHeight: 22px
  body-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 15px
    fontWeight: '400'
    lineHeight: 22px
  body-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 13px
    fontWeight: '400'
    lineHeight: 18px
    letterSpacing: 0.01em
  price-tag:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '700'
    lineHeight: 20px
  label-caption:
    fontFamily: Plus Jakarta Sans
    fontSize: 11px
    fontWeight: '500'
    lineHeight: 14px
    letterSpacing: 0.02em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1rem
  gutter-desktop: 1.5rem
  margin: 1rem
  margin-desktop: 1.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
  space-2xl: 3rem
---

## Brand & Style

The brand personality merges authentic Indonesian coffeehouse culture (*nongkrong*) with thoughtful, friction-free AI-assisted hospitality. It balances warmth, craft, and community with high-utility ordering speed. Rather than adopting sterile enterprise SaaS conventions or cold minimalist tech tropes, the interface radiates approachable tactile warmth.

The design movement is **Tactile Warmth & Modern Pragmatism**:
- Earthy, roast-inspired tonal palettes (terracotta, espresso, warm oat, pandan) that evoke natural ingredients and artisan craft.
- Anti-glare backgrounds tuned for both sunlit outdoor seating and dim evening café interiors.
- Generous, thumb-friendly touch zones optimized for fast mobile self-ordering at busy café tables.
- Organic soft-surfaced cards and warm sepia elevation that feel inviting rather than clinical.

## Colors

The palette draws directly from café botanicals, roasted coffee beans, and baked goods:
- **Primary (`#C85A32`) - Terracotta Guava:** Powers critical interactive elements, focal calls-to-action, active segment indicators, and interactive highlights.
- **Secondary (`#3E2723`) - Deep Espresso Brown:** Anchor for foundational display titles, high-priority navigation surfaces, and active category pills.
- **Tertiary (`#D99B26`) - Caramel Drizzle:** Highlights curated specials, best-seller (*Terlaris*) badges, and live promotional highlights.
- **Neutral (`#FBF8F4`) - Warm Crema / Oat:** The persistent anti-glare canvas base that prevents eye strain across varying café ambient light levels.

Complementary functional tones ground operational workflows:
- **Pandan Green (`#2D6A4F`)** verifies positive operational confirmation (order received, open status, settled payments).
- **Spiced Cinnamon (`#B06500`)** signals active brewing state updates and urgent last-call countdowns.
- **Text Main (`#241814`)** provides an accessible contrast ratio exceeding 11:1 on the oat canvas.

## Typography

The typographic system utilizes a unified family—**Plus Jakarta Sans**—leveraging weight, optical tracking, and structural line heights to establish clear hierarchy across crowded mobile screens.

Key rules:
- **Monetary Distinction:** Always style price values with the dedicated `price-tag` token (`16px`, weight `700`, line height `20px`) using `color-brand-primary` or `text-main` to make scanning item costs effortless.
- **Tone Pairing:** Headings utilize tighter tracking (`-0.02em` to `-0.01em`) to create a condensed, artisanal editorial presence. Smaller body notes and micro badges introduce expanded tracking (`+0.01em` to `+0.02em`) to maintain legibility on entry-level mobile displays.
- **Mobile Display:** Use `display-lg-mobile` for viewports under 480px to guarantee single-line greeting resilience.

## Layout & Spacing

The layout operates on a mobile-first, fluid grid model capped at a maximum width of `1024px` (`max-w-5xl`) centered on desktop viewports to retain the intimacy of a handwritten café menu.

Breakpoints and adaptation:
- **Mobile (< 640px):** Single-column vertical stream. Screen gutters and margins sit strictly at `1rem` (16px). Touch targets must maintain a minimum physical area of `44px × 44px`.
- **Tablet (640px – 1023px):** Two-column card grid with `1.25rem` gutters. Filter categories transition into sticky horizontal carousels.
- **Desktop (≥ 1024px):** Three-column catalogue grid or dual-pane interface (menu view paired with persistent order sidebar). Gutters expand to `1.5rem` (24px).

Vertical spacing uses a rhythmic 4px/8px modular cadence. Related metadata uses compact gaps (`space-xs` and `space-sm`), while distinct menu sections and ordering steps scale up to `space-xl` and `space-2xl`.

## Elevation & Depth

Visual hierarchy uses warm, coffee-tinted ambient depth rather than cold, neutral synthetic gray drop-shadows.

Atmospheric depth tiers:
- **Flat Baseline:** Canvas sits at `#FBF8F4`. Passive containers and secondary cards rest flat using `#F3EDE4` or `#FFFFFF` bound by a crisp `1px solid #E8DED3` stroke.
- **Low Elevation (Menu Cards, List Panels):** `0px 2px 8px rgba(62, 39, 35, 0.06)`. Lifts interactive menu cards gently off the oat background, preserving organic texture.
- **High Elevation (Floating AI Concierge FAB, Sticky Order Bar):** `0px 8px 24px rgba(62, 39, 35, 0.14)`. Suspends floating ordering tools cleanly over scrolling item lists.
- **Modal Elevation (Bottom Sheets, Customization Drawers):** `0px -8px 32px rgba(62, 39, 35, 0.16)`. Casts upwards from the lower edge of the screen, paired with a tinted café backdrop scrim (`rgba(36, 24, 20, 0.4)`).

## Shapes

The design system embraces a **Rounded** shape language (`roundedness: 2`):
- **Base Surfaces & Inputs (`0.5rem` / `8px` to `12px`):** Menu item cards, modal dialogs, and text inputs utilize friendly, softened corners that mirror smooth ceramic coffee tableware.
- **Large Surfaces (`1rem` to `1.25rem` / `16px` to `20px`):** Sheet containers, checkout bars, and AI chat bubbles feature generous corner rounding to deliver a welcoming, conversational presence.
- **Fully Rounded Pills (`9999px`):** Category filter tabs, search bars, counter control buttons, status indicators, and Floating Action Buttons are completely pill-shaped to invite immediate thumb interaction.

## Components

### Buttons & Interactive CTAs
- **Primary Button:** Background in `color-brand-primary` (`#C85A32`), text in `#FFFFFF`, corner radius `12px`, minimum height `48px`. On active press, apply `transform: scale(0.98)` and background `#AB4823`.
- **Secondary / Ghost Button:** Background in `#F3EDE4`, text in `#3E2723`, border `1px solid #E8DED3`.
- **Outline Button:** Border `1.5px solid #C85A32`, text in `#C85A32`, transparent surface.

### Category Chips & Pills
- **Active State:** Background `#3E2723`, text `#FFFFFF`, fully rounded (`radius-full`), subtle warm drop shadow.
- **Inactive State:** Background `#F3EDE4`, text `#6E5D53`, border `1px solid transparent`.
- **Micro Badges ("Terlaris", "Baru"):** Background `#FFF8E1`, text `#B78103`, typography `label-caption`, radius `6px`.

### Menu Cards & Lists
- **Structure:** Clean white surface (`#FFFFFF`), `1px solid #E8DED3` border, rounded corners (`12px`), low elevation shadow.
- **Thumbnail Image:** Square `1:1` aspect ratio (`80px × 80px`), rounded `8px`, using authentic food/beverage photography.
- **Sold Out State:** Image applies `filter: grayscale(80%)`, container opacity drops to `0.6`, interactive counter disabled.
- **Selected State:** Border color shifts to `color-brand-primary` (`#C85A32`) with a subtle `2px` focus offset.

### Form Inputs & Search
- Surface in `#FFFFFF`, border `1px solid #E8DED3`, radius `12px`, text `text-main` (`#241814`).
- Focus state applies an active ring outline: `2px solid #C85A32` with an offset of `2px`.
- Search bars adopt full pill borders (`radius-full`) with a warm oat placeholder text color (`#6E5D53`).

### Steppers & Quantity Adjusters
- Quantity control group: minimum tap zone of `44px × 44px`.
- Increment and decrement touch targets: rounded pill buttons with tactile feedback on press (`scale(0.95)`). Numeric readout displayed in bold center-aligned type with a minimum width of `24px`.

### Bottom Sheet & AI Concierge Drawer
- Surface `#FFFFFF` sliding smoothly from screen bottom, bounded with upper radii of `20px` (`radius-lg`).
- Backing scrim uses `rgba(36, 24, 20, 0.4)`.
- AI speech bubbles: Assistant messages use `#F3EDE4` with `1px solid #E8DED3`; customer replies use `color-brand-primary` (`#C85A32`) with white text.