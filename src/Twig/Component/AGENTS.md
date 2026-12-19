# Twig Components

How to build UI components in EasyAdmin with [Symfony UX TwigComponent](https://symfony.com/bundles/ux-twig-component/current/index.html). Read this before adding or changing anything under `src/Twig/Component/` or `templates/components/`.

## Direction (read first)

- We're **incrementally breaking the whole UI into components.** Prefer extracting reusable components over hand-written markup; when you touch a template, consider whether its markup should become — or use — a component.
- **Long-term goal: a shadcn/ui-like design system built on a small set of global design tokens** (radius, spacing, colors, …). We're **not there yet** — the theme is still Bootstrap-based — but **every new component must be built in that spirit** so a future migration is cheap:
  - Prefer **shared design tokens** over one-off props. Drive variants from a small, shared scale, not per-component booleans. The canonical example is the shared **radius scale**: the `Radius` backed enum in `Option/` (shadcn's `none/sm/md/lg/full` scale), rendered through utility classes tied to the `--border-radius*` CSS variables — instead of e.g. a `pill` boolean on a single component. Follow this pattern for new scales. The shared `Size` enum (`sm/md/lg`) in `Option/` plays the same role for component sizes; each component renders its own `{prefix}-{size}` class (`md` emits none) and may support only a subset of the scale. The shared `Orientation` enum (`horizontal/vertical`) in `Option/` backs every horizontal/vertical layout: the prop is always named `orientation` (never `direction` or a `vertical` boolean), and each component picks its own default and CSS class.
  - Add to the shared scale instead of inventing a per-component option.
  - When a token is unset, inherit the project default — don't hardcode values.
  - The shared `Spacing` enum (`none/xs/sm/md/lg/xl`) in `Option/` is the scale for layout spacing (e.g. the `gap` of `Stack`, rendered as `ea-stack-gap-{value}`). Map its cases to the `--ea-sp-*` steps listed in its docblock.

## Two kinds of components

1. **Anonymous (template-only)** — for pure markup with no logic. Declare inputs with `{% props %}` at the top of `templates/components/<Name>.html.twig`. Examples: `Switch.html.twig`, `ActionMenu`.
2. **Class-backed** — when you need logic, computed values, defaults, or services. PHP class in `src/Twig/Component/<Name>.php` + template in `templates/components/<Name>.html.twig`. Examples: `Alert`, `Badge`, `Button`, `Icon`, `Flag`.

Prefer anonymous components; reach for a class only when there's real logic.

Complex components can be split into **sub-components in a subdirectory** of `templates/components/` (e.g. `ActionMenu/` contains `Button`, `Overlay`, `ActionList/Item`, …), used as `<twig:ea:ActionMenu:Button>`.

**⚠️ No Live Components.** Don't use Symfony UX LiveComponent — it doesn't work in a reusable third-party bundle like this one. Stick to plain TwigComponents; add interactivity with Stimulus or Bootstrap instead.

**JavaScript listeners on `document`.** Entry scripts are body scripts, so with Turbo they can run again on each visit. A listener added to `document` must install only once even if its script runs twice (guard it with a flag), and must find its elements from the event target (`event.target.closest(...)`), so it also works for elements added to the page later.

## Conventions

**Naming & usage.** All components use the `ea` prefix: a class/template named `Alert` is used as `<twig:ea:Alert>`. This is configured once in `EasyAdminBundle::prependExtension()` (`name_prefix: ea`, `template_directory: @EasyAdmin/components/`) — you don't annotate classes with `#[AsTwigComponent]`.

**Registration (class-backed).** Register the component explicitly in `config/services.php` with the `twig.component` tag. No autowiring — pass dependencies as explicit args, like every service in this bundle:
```php
->set(Alert::class)
    ->tag('twig.component')
```

**Props.**
- Class-backed: declare public typed properties; use `mount()` for coercion/validation of inputs. Give every public property a docblock with its description (no type, PHP already has it). The UI Kit shows the type of the `mount()` argument with the same name when there is one (it usually accepts more, e.g. `string|AlertVariant`) and the default value of the property. Document arguments of `mount()` that have no property with `@param`.
- Anonymous: declare `{% props name = default %}`.
- Document every prop of an anonymous component with a Twig documentation comment (`## ...`) on the line **above** it, never after it (a `## ...` takes the rest of its line). The first word is the type, with no spaces (`bool`, `string|null`, `'sm'|'md'|Size`); mark internal props as `## bool Internal: ...`. See `Switch.html.twig`:
  ```twig
  {% props
      ## 'sm'|'md'|Size The size of the switch (a string or a `Size` enum case).
      size = 'md',
  %}
  ```
  ⚠️ Never write a `<twig:...>` tag inside a `##` prop comment: the TwigComponent pre-lexer doesn't treat it as a comment and parses the tag as a component. Name the sub-component instead (`ItemGroup` sub-components).
- Document every block (`<twig:block>` or `{% block %}`) with `{## ... -#}` on the line above it (or `{##- ... -#}` before `{%-`), so the output doesn't change. Free-form comments (usage examples, design notes) stay as `{# ... #}`.
- `ComponentDocumentationTest` fails when a prop or block of `templates/components/` or a public property of a component class has no documentation, and the UI Kit (`/_ea_ui_kit`) renders these docs as the props and blocks tables of each component.

**Shared prop names.** A concept has the same prop name in every component. Use these names; don't invent a synonym:

| Prop | Meaning |
| --- | --- |
| `disabled` | The control can't be used (not `inactive`) |
| `href` | The URL when the component is, or contains, a link (not `url`) |
| `icon` / `endIcon` | The icon before / after the content (not a `withTrailingIcon` flag) |
| `size` | A step of the shared `Size` scale (accept the string or the enum case) |
| `radius` | A step of the shared `Radius` scale |
| `variant` | The visual style (`solid`, `outline`, `light`...), never a color |
| `color` | The semantic color (`primary`, `success`, `warning`, `danger`, `info`...) |
| `dismissible` | The component shows a button to remove it (not `withDismissButton`) |
| `label` | The visible text of a control or item |
| `orientation` | `horizontal` or `vertical` |

- Boolean props are plain adjectives or participles (`disabled`, `loading`, `dismissible`, `selected`), with no `is`/`with`/`has`/`show` prefix.
- Text props are escaped. Content that may need HTML goes in a block (the `content` block for the main content).
- Text props accept `string|TranslatableInterface`. Translate them before they reach an attribute or the page: `x.trans is defined ? x|trans : x` (see `templates/crud/action_group.html.twig`), because the attributes bag doesn't translate values.
- A released prop that doesn't follow these names keeps working: add the new name, deprecate the old one and remove it in the next major version.
- Known exceptions (released, so they stay; don't copy them in new components):
  - To deprecate in 5.12.0 for the names above: `inactive` and `withTrailingIcon` (Button), `withDismissButton` (Alert), the colors in the `variant` of Switch.
  - No plan yet, rename them when their component is reworked: `isBlock`/`isInvisible` (Button), the colors in the `variant` of Alert, `showName` (Flag), the `show*` toggles (Pagination), `url` (ActionMenu items), `hasSubmenu`/`keepOpen` (Sidebar items), `hasSubmenus`, `showBlankIcons`, `renderLabelRaw`, `renderAsForm`, `wrapInListItem` and `withoutDropdownToggleMarker` (ActionMenu parts), `ariaLabel` (Switch, a name only for screen readers), `size` of Modal (Bootstrap `sm`/`lg`/`xl`) and of Pagination (string only, no enum).
  - Text props that render HTML: `title`/`description` (Modal), `label` (Tabs items, Sidebar groups, submenus and items, ActionMenu items with `renderLabelRaw`). No released component accepts a `TranslatableInterface` in its text props yet (Alert `title`, Modal `title` and Switch `ariaLabel` throw an error): new components must.

**Variants via backed enums.** Put option enums in `src/Twig/Component/Option/` (e.g. `AlertVariant`, `ButtonVariant`). ⚠️ **TwigComponent does NOT auto-coerce string props to enums.** Accept `string|Enum` in `mount()` and coerce with `tryFrom()`, falling back to a default (see `Alert::mount()`):
```php
public function mount(string|AlertVariant $variant): void
{
    $this->variant = \is_string($variant) ? (AlertVariant::tryFrom($variant) ?? AlertVariant::Info) : $variant;
}
```

**Template structure.** Merge props into the root element with `attributes.defaults({...})`, expose slots with `<twig:block name="...">`, and call class methods through `this`:
```twig
<div {{ attributes.defaults({class: this.defaultCssClass(), role: 'alert'}) }}>
    <twig:block name="content"></twig:block>
</div>
```
Compose by calling other components: `<twig:ea:Button ... />`.

**⚠️ Never render a block twice.** Every `block('name')` call and every `{% block name %}` tag runs the contents of the block again, so checking `block('name') is not empty` and then outputting the block runs it twice. This repeats the work (including queries) and breaks contents that can only run once, like a loop over a PHP generator. Capture the block once, then check and print the variable (see `Timeline/Item.html.twig`):
```twig
{% set footer_html %}{% block footer %}{% endblock %}{% endset %}

{% if footer_html|trim is not empty %}
    <div class="footer">{{ footer_html }}</div>
{% endif %}
```
Capture with `{% set %}...{% endset %}`, not with `{% set footer_html = block('footer') %}`: only the first one keeps the contents marked as safe HTML. Use `|trim` only in the check, because it treats blocks that contain only white space as empty. `block('name') is defined` doesn't run the block, so it's fine. Add a test that renders a generator inside each block that is checked.

**⚠️ Translations in slots.** `{% trans_default_domain %}` set by the caller does NOT reach a component's slot content — the slot is compiled as a separate block scope, so a bare `|trans` falls back to the `messages` domain and renders the raw key (e.g. `label.true`). Always pass the domain explicitly inside slots: `{{ value|trans(domain: 'EasyAdminBundle') }}`. Component *attribute* expressions are evaluated in the caller's scope, so the default domain applies there.

**Styling.** The global design-system knobs (`--ea-spacing`, `--ea-radius`, `--ea-primary`, the derived `--border-radius-*` scale and the `--ea-sp-*` spacing steps) live in `assets/css/easyadmin-theme/design-tokens.css`; component-scoped semantic tokens go in `assets/css/easyadmin-theme/variables-theme.css` (`:root`, with `.ea-dark-scheme` overrides for dark mode); put component styles in a per-component file (e.g. `assets/css/easyadmin-theme/badges.css`, `buttons.css`) imported from the theme. Reuse existing tokens instead of hardcoding values. Every `padding`/`margin`/`gap` must use a named `--ea-sp-*` step (`--ea-sp-N` = N × the 2px base unit, integer multiples only), and every radius a `--border-radius-*` step — the whole theme is on the grid, so an ad-hoc `calc(var(--ea-spacing) * 3.75)` is a regression, not a stopgap. Accent colors derive from `--ea-primary` via the `--ea-primary-*` recipes (`-subtle`, `-soft`, `-muted`, `-text`, `-strong`, `-ring`) — never reference `--indigo-*`/`--blue-*` directly, or the value stops following the theme. `--ea-primary` is the *fill* color in both schemes; accent *text* on a surface uses `--ea-primary-text`, which flips direction per scheme. Grays come from the `--gray-*` aliases (`color-palette.css`), never from a specific ramp like `--true-gray-*`. Durations/easings use `--ea-duration-*`/`--ea-ease-*`, font sizes and weights the `--font-size-*`/`--font-weight-*` scales. `font-size` on an icon is the icon's *size*, not type — it's a separate axis and doesn't take a `--font-size-*` token. ⚠️ A token *derived from other tokens* must be declared on `:root, .ea-dark-scheme` (not just `:root`): unregistered custom properties resolve `var()`/`calc()` where they cascade and inherit as resolved values, and the dark-scheme class lives on `<body>`, so a `:root`-only recipe would keep its light-mode value in dark mode. Class names are `kebab-case`; utilities use the `ea-` prefix. Run `make build-assets` after CSS changes. If the component renders text elements (`p`, `a`, `ul`, `table`...), add its root CSS class to the component lists at the end of `prose.css`, so the typography of custom pages and `.ea-prose` contents doesn't restyle it. `prose.css` is the only exception to the `--ea-sp-*` spacing rule: its spacing is em-based on purpose, to scale with the text.

**Accessibility & i18n.** `aria-*` attributes, semantic tags, and labels are required; all user-facing text goes through `|trans` (mind the slot caveat above). Icons use FontAwesome 6 names.

**Tests.** Add a unit test in `tests/Unit/Twig/Component/<Name>Test.php` (see `AlertTest`, `BadgeTest`, `IconTest`). Cover `mount()` coercion and any computed output.

## Adding a component — checklist

1. Template in `templates/components/<Name>.html.twig` (`{% props %}` if anonymous, with a `##` doc above each prop and a `{## ##}` doc above each block).
2. PHP class in `src/Twig/Component/<Name>.php` only if it needs logic, with a docblock on each public property; option enums in `Option/`.
3. Register in `config/services.php` with `->tag('twig.component')` (class-backed only).
4. Styles via shared tokens in `variables-theme.css` + a per-component CSS file; `make build-assets`.
5. Use it as `<twig:ea:<Name>>`; build variants from shared scales, not one-off booleans.
6. Unit test in `tests/Unit/Twig/Component/`.
