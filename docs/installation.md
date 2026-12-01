# Install Trama

At the end you have an empty panel at `/admin`, with the look of Trama, ready to receive its first page.

![An empty panel with the Trama logo, a title and a notice that the panel has no pages yet](assets/installation-empty-panel.png)

## Before you start

| You need | Version |
|---|---|
| PHP | 8.5 or later, with the `intl` and `mbstring` extensions |
| Laravel | 13 |
| Livewire | 4.4 or later. It comes with Trama, you do not install it |

You do not need a database, Node or a build step in your application. A panel reads and writes through your API, and the styles and scripts of Trama arrive already built.

**Trama has no published version yet.** Until the first one, it is installed from a copy of its repository, and that copy builds the styles and scripts once. Step 1 has both paths.

## The steps

### 1. Add the package

**From a published version.** This is how it will be once Trama is released:

```
composer require trama/trama
```

Nothing else. A published version carries its styles, scripts and fonts already built.

**From a copy of the repository.** This is how it is today. Get the repository next to your application and build its front-end files once. It needs Docker:

```
git clone https://github.com/trama-framework/framework
cd framework
make assets
```

Then tell Composer where the package is, in the `composer.json` of your application, and require it. The demo application does the same in `demo/composer.json`, with the path from where it sits:

```json
{
    "require": {
        "trama/trama": "@dev"
    },
    "repositories": [
        {
            "type": "path",
            "url": "../framework/packages/trama",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

```
composer update trama/trama
```

Run `make assets` again whenever you update the copy of the repository.

### 2. Write the panel

A panel is a class. The only thing it must say is its address. This is `demo/app/Panels/AdminPanel.php`:

```php
<?php

declare(strict_types=1);

namespace App\Panels;

use App\Themes\DemoTheme;
use Trama\Screen\Panel\Panel;

final class AdminPanel extends Panel
{
    public function path(): string
    {
        return '/admin';
    }

    public function name(): string
    {
        return 'Trama Demo';
    }

    public function theme(): string
    {
        return DemoTheme::class;
    }
}
```

`name()` and `theme()` are optional. Without them the panel is called `Trama` and uses `TramaTheme`, the default look. Leave `theme()` out for now if you have no theme of your own.

### 3. Add the routes of the panel

In `routes/web.php`, hand the routes of the panel to the router. This is `demo/routes/web.php`:

```php
<?php

declare(strict_types=1);

use App\Panels\AdminPanel;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::group([], AdminPanel::routes());
```

Open `/admin`.

## What just happened

- **The panel is a client of your API and nothing else.** That is why there was no migration, no model and no database configuration in these steps.
- **The router of your application adds the panel.** `AdminPanel::routes()` returns routes and registers nothing by itself. The panel gets the middleware around that line: in `routes/web.php`, the `web` group. To put a panel behind something of your own, wrap the line: `Route::middleware('vpn')->group(AdminPanel::routes())`.
- **You publish nothing.** Trama serves its own styles, scripts and fonts from `/trama/assets/...`. The address of each file changes when its content changes, so a browser never keeps an old file after you update Trama.

**Coming from Filament:** there is no `filament:install`, no panel provider and no `filament:upgrade` in `composer.json`. There is also no `php artisan filament:assets`: nothing is copied into `public/`.

## When it goes wrong

| Message | Cause | What to do |
|---|---|---|
| `The front-end file [panel.css] of Trama is not built. Run "make assets" in the repository.` | You installed from a copy of the repository and its front-end files were never built | Run `make assets` in the copy of the repository |
| `The panels [...] and [...] have the same address [/admin]. Every panel needs its own path().` | Two panels return the same `path()`, or the same panel was added twice | Give each panel its own address |
| The page has no styles and the browser shows 404 for `/trama/assets/...` | A rule of your web server answers `/trama/assets/` as static files before the request reaches PHP | Let those addresses reach the application |

## Next

- Give the panel the look of your product: its colours, typefaces and logo. That page is not written yet.
