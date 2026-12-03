<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="brand/logo/lockup.svg">
    <img src="brand/logo/lockup-black.svg" alt="Trama" width="300">
  </picture>
</p>

<p align="center"><strong>Business logic first framework.</strong><br>Admin panels built on your API, never around it.</p>

---

Trama is a business logic first framework for building admin panels in PHP. Your rules live in your API. Trama builds the panel on top of them: every read and every write goes through a source, and the source Trama gives you talks to your API. Trama itself never touches a database.

It starts from [Filament](https://filamentphp.com), for projects that are corporate, long-lived and worked on by several teams.

## The name

*Trama* is Portuguese for the weft: the thread that crosses the loom, over and under the fixed threads, and turns them into fabric. The framework is that thread between a panel and the APIs behind it. More in [brand/README.md](brand/README.md).

## Why

An admin panel with direct access to the data is a second door into the system. Whatever the application enforces (validation, permissions, side effects, audit) the panel can skip, simply by saving a record. On a project that lives for years and passes through several teams, that door is where the business rules erode.

Trama removes the door. The panel is a client of the API like any other. The rules stay in one place, and the API is the one that says no.

## What it looks like

A screen is a class, and a page is a list of blocks. Any block fits in any page, in any order: a display, a form, a table, tabs, columns, an action. Below, a detail page and the call that builds each piece of it.

![A detail page and the calls that build each of its blocks](brand/preview/page-blocks.svg)

```php
final class OrderDetailPage extends Page
{
    use OrderDisplay;

    public function title(DataContext $context): string
    {
        return "Order {$context->model->number}";
    }

    public function headerActions(ActionFactory $action, DataContext $context): array
    {
        return [
            $action->link('Edit', OrderEditPage::class, $context->model),
            $action->use(DuplicateOrderAction::class),
        ];
    }

    public function blocks(BlockFactory $block, DataContext $context): array
    {
        return [
            $block->columns([
                $block->section('Order', [
                    $block->display($this->orderDisplay(...)),
                ]),
                $block->section('Customer', [
                    $block->display($this->customerDisplay(...)),
                ]),
            ])->widths([2, 1]),

            $block->tabs([
                $block->tab('Items', [
                    $block->table(OrderItemTable::class)->parentModel($context->model),
                ]),
                $block->tab('Comments', [
                    $block->table(OrderCommentTable::class)->parentModel($context->model),
                    $block->action(AddOrderCommentAction::class)->inline(),
                ])->lazy(),
            ]),
        ];
    }
}
```

The data comes from a source. The page asks the source and never knows what is behind it: nearly always, your API.

## What guides the design

- **Nothing hidden.** No magic properties, no behaviour that depends on the name of a variable, no internal registration. What a method receives is in its signature.
- **One way to do each thing.** When there are two ways, one of them is removed.
- **Decisions are local.** A screen says what it uses, where it uses it. There is no central registry to learn.
- **The API owns the rules.** The panel shows and asks. It does not decide who may do what.
- **Names say what the thing is in its context**, even when that makes them longer.

## Built on

Filament gave Trama its components and its front-end code. Trama keeps those and replaces the layer that a project writes against. Underneath run Livewire, Alpine and Laravel, out of sight of the project's code.

## Where things stand

Trama is being built. Today it shows an empty panel with its own look: the shell, the theme and the first inherited components. Pages, tables, forms and actions are designed and come next.

## Start here

| Read | When |
|---|---|
| [The documentation](https://trama-framework.github.io/docs/) | To put an empty panel on the screen, and for everything a panel can do |
| [The website](https://trama-framework.github.io) | To know what Trama is and how it compares with Filament |
| [brand/README.md](brand/README.md) | Before designing anything that carries the name |
| [packages/trama/inherited/README.md](packages/trama/inherited/README.md) | To know what came from Filament and how it was changed |

## Working on Trama

Everything runs in Docker.

| Command | Does |
|---|---|
| `make install` | Builds the image, the front-end files and installs the dependencies |
| `make check` | Formatting, static analysis and tests of the framework |
| `make browser` | Opens every story of the gallery in a browser and compares it with its kept picture, in light and in dark |
| `make screenshots` | Takes those pictures again, after a look was changed on purpose |
| `make demo` | The demo application, on http://127.0.0.1:4320, and the [demo API](https://github.com/trama-framework/demo-api) it talks to, on http://127.0.0.1:4324 |

| Folder | Content |
|---|---|
| `packages/trama` | The framework, the package installed as `trama/trama` |
| `demo` | The demo application. Every example of the documentation is one of its files |
| `brand` | The logo, the colours and the rules of the brand |

### Versions

A version is a tag like `v0.1.0` on `main`. Pushing the tag runs the check and, when it passes, writes the installable package to [trama-framework/trama](https://github.com/trama-framework/trama) with the same tag. That repository is never edited by hand. While Trama is being built its versions are `0.x`, and any of them may change the public surface.

## Licence

Trama is open source software under the [MIT licence](LICENSE.md). The code inherited from Filament keeps its own notice, in `packages/trama/inherited/LICENSE.md`.
