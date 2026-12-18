# WAKS SOLAR Design Research

## Audit date

17 December 2026

## Project inventory

- Laravel 12 application.
- Blade templates: 80 files.
- Application routes: 122 routes.
- Existing reusable Blade components: 14 components.
- Frontend stack: Tailwind CSS 4, Vite 7, CSS, JavaScript.
- Existing chart dependency: Chart.js.
- Existing icon usage: inline SVG; no dedicated icon package is currently declared.
- Existing public layouts and private layouts:
  - Public layout and navigation.
  - Shareholder layout.
  - Department dashboard layout.
  - Administrator layout.
- Existing frontend assets:
  - 20 local department WebP images.
  - 1 local homepage meeting image.
  - Public, private and administrator CSS hooks.
- Git working-tree status: the workspace is not a Git repository.

The requested permanent instruction and product-specification files were not present in the workspace. The implementation was compared against the existing product and architecture documentation and the complete application route/controller inventory.

## External references reviewed

### Tailwind CSS Vite integration

- [Tailwind CSS Vite installation](https://tailwindcss.com/docs/installation/using-vite)
- Tailwind is already integrated through `@tailwindcss/vite`.
- No framework migration or additional UI dependency is required.

### Backdrop-filter

- [MDN backdrop-filter](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/Properties/backdrop-filter)
- Use partial transparency only when a visible photographic or textured backdrop exists.
- Keep a readable opaque or nearly opaque fallback for unsupported browsers.
- Avoid applying many nested backdrop filters to low-end mobile devices.

### Reduced motion

- [MDN prefers-reduced-motion](https://developer.mozilla.org/en-US/docs/Web/CSS/Reference/At-rules/@media/prefers-reduced-motion)
- Essential actions must not depend on animation.
- All reveal and decorative motion must be disabled by the existing reduced-motion media query.

### ARIA and semantic HTML

- [MDN ARIA](https://developer.mozilla.org/en-US/docs/Web/Accessibility/ARIA)
- Prefer native HTML controls and semantic regions.
- Use ARIA only for state or widgets that native HTML cannot express.
- Preserve visible focus and descriptive labels.

### GitHub repositories

- [tailwindlabs/tailwindcss](https://github.com/tailwindlabs/tailwindcss)
  - MIT license.
  - Maintained framework already installed.
  - Useful for utility scanning and responsive implementation.
- [chartjs/Chart.js](https://github.com/chartjs/Chart.js)
  - MIT license.
  - Maintained data visualization library already installed.
  - Suitable for database-backed line charts with accessible table alternatives.
- [lucide-icons/lucide](https://github.com/lucide-icons/lucide)
  - Open-source icon toolkit.
  - Reconsidered, but not selected because inline SVGs already cover the interface and adding an icon package would increase frontend dependency size.
- [shadcn-ui/ui](https://github.com/shadcn-ui/ui)
  - MIT license.
  - Studied for composable accessible component and state patterns.
  - Not selected as a package because React/Radix patterns do not belong in this Blade application.
- [magicuidesign/magicui](https://github.com/magicuidesign/magicui)
  - MIT license.
  - Studied for restrained glass and motion concepts.
  - Not selected because it is React/TypeScript-oriented and not compatible with the existing Blade architecture without a framework migration.

## Techniques selected

1. Layered CSS glass surfaces with partial transparency, fine borders, inner highlights and controlled shadows.
2. Separate dark and light glass variants.
3. Gold only as an accent and active-state signal.
4. Opaque fallback surfaces through `@supports not`.
5. Native Blade components for buttons, cards, status badges and empty states.
6. IntersectionObserver reveals already used by the application, retained and limited to non-essential content.
7. Chart.js retained for department financial trends.
8. Inline SVG icons retained; no new icon dependency.
9. Responsive CSS breakpoints for 375px, 768px and 1440px plus existing intermediate layouts.
10. Sticky public and private headers; mobile bottom navigation; horizontal overflow protection for data tables.

## Techniques rejected

- React or another JavaScript framework.
- Copying complete website source or proprietary layouts.
- New animation library dependencies.
- New icon package.
- Large dashboard photos.
- Animated financial figures that can misrepresent real values.
- Unbounded backdrop-filter usage across low-end mobile layouts.
- Fabricated department statistics or investment return charts.

## Design system direction

### Primary palette

- Obsidian: `#11110F`
- Deep black: `#090909`
- Charcoal: `#191916`
- Dark graphite: `#24231F`
- Antique gold: `#B9975B`
- Rich gold: `#C6A15B`
- Champagne: `#E8D8B5`
- Ivory: `#F7F5F0`
- Pure white: `#FFFFFF`
- Warm white: `#FCFBF8`
- Warm border: `#E7E1D6`
- Ink: `#20201D`
- Stone: `#77736B`

### Typography

- Editorial headings: Cormorant Garamond.
- Interface, forms and tables: Manrope.
- Existing external fonts remain provisional until the company approves the final font delivery and privacy assessment.

### Glass system

- Dark glass: translucent charcoal/black, fine champagne border, restrained gold highlight.
- Light glass: translucent ivory/white, warm border and inner highlight.
- Gold-accented glass: dark translucent surface with refined gold border.
- Interactive glass: hover/focus illumination and active-state border/shadow changes while keeping blur.

### Responsive rules

- Mobile: single-column composition, compact typography, bottom navigation where present, 44px touch targets.
- Tablet: 2-column cards and collapsible/limited navigation.
- Desktop: wide content shells, fixed private sidebars and dense readable financial tables.

## Existing regression risks

- Changing route names or form field names.
- Replacing Blade data loops with static examples.
- Hiding financial records rather than authorizing them server-side.
- Applying backdrop-filter to every card and degrading low-end performance.
- Replacing the mobile public menu behavior.
- Altering chart data or using invented company figures.
- Changing private dashboard route semantics or permissions.
- Removing live form fields or CSRF tokens.
- Introducing external image URLs that can break or falsely imply ownership of WAKS SOLAR assets.

## Stage 1 conclusion

The project should retain:

- Laravel Blade.
- The existing routes and layouts.
- Existing database-backed department records.
- Existing Chart.js financial data.
- Existing local stock and department images.
- Existing authentication fields and actions.
- Existing server-side authorization.

The redesign should proceed through reusable CSS and Blade components, no new package, and no backend logic changes.
