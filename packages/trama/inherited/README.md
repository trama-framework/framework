# Inherited from Filament

Everything in this folder was copied from [Filament](https://github.com/filamentphp/filament) `v5.12.0` (commit `a961cf3`), which is under the MIT licence. What Filament changed in these files afterwards was brought in up to the tag written in [reviewed-up-to](reviewed-up-to). The licence notice is in [LICENSE.md](LICENSE.md) and stays with these files.

This code is inherited: it works, it is not public surface, and a project never writes against it. The code of Trama (`../src`) uses it. The folders mirror the packages of Filament, so a file here can be compared with the same path at that tag.

## What is here

| Folder | Content |
|---|---|
| `support/src` | The PHP that the Blade components need: colours, icons, enums, the attribute bag, helpers. 43 files of the 173 of the original package |
| `support/resources/views` | The basic Blade components: button, badge, dropdown, modal, section, tabs, input wrapper, pagination and the others |
| `support/resources/css`, `js`, `svg`, `lang` | Their styles, their Alpine components, their icons and their texts (`en`, `pt`, `pt_BR`) |
| `panels/resources/css`, `js` | The styles and the scripts of the panel shell: layout, sidebar, top bar, theme switcher |
| `forms/resources/css` | The styles of the fields built so far: the field wrapper, the text input and the select |
| `tables/resources/css` | The styles of the table built so far: container, table, header cell, row, cell, empty state and the text column |

The Blade views of the shell are not here. They were ported into `../resources/views`, because the originals call the panel object of Filament on almost every line.

## What was changed in the copy

| Change | Why |
|---|---|
| PHP namespace `Filament\Support` became `Trama\Inherited\Support` | The code is owned by Trama and must not collide with an installed Filament |
| Blade and translation namespace `filament::` became `trama-inherited::` | Same reason |
| `SupportServiceProvider` was cut down to bindings, Blade directives and macros | Commands, asset publishing, Livewire hooks and the HTML sanitizer are not used |
| `helpers.php` lost the functions that touch a database or scan the classes of the application | A panel never touches a database, and nothing is discovered by scanning |
| `EvaluatesClosures` lost its reference to the Eloquent model | Same reason |
| `support/resources/css/index.css` imports `dist/support.css` of this package | The build writes to one `dist` folder |
| `panels/resources/js/index.js` lost global search, tenant menu, broadcasting, error notifications and the unsaved changes alert | Removed, or not ported yet |

Class names, CSS classes (`fi-...`), Alpine component names (`filament...`) and browser storage keys (`filament:...`) were kept as they came. They are renamed when their component is revised, and `fi-` is not public surface.

## Following Filament

`make upstream` compares the tag in `reviewed-up-to` with the newest tag of the same major version of Filament. It lists the files of this folder that changed there, and the security advisories published since. A workflow runs it every week and fails when there is something to read.

What it lists is read, and what matters is brought in by hand. Then the new tag is written to `reviewed-up-to`. A security advisory is read even when it is about a component that was not inherited: the component of Trama that does the same job may have the same fault.

It does not see a file that is new upstream, nor the views that were ported into `../resources/views`.

## Rules

- A file is copied when a component that needs it is built, not before.
- The code here is not held to the rules of `../src`: it is outside static analysis and formatting.
- When a component is revised, its PHP is written new in `../src` and its Blade view in `../resources/views`. What it no longer needs is deleted from here in the same change.
