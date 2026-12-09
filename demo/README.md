# Trama demo

The demo application of Trama. It is the place to look at the interface, the target of the browser tests and the source of the examples in the guide.

It has no database. Sessions and cache are kept in files. What it shows comes from the [demo API](https://github.com/trama-framework/demo-api), which runs next to it in a container of its own.

## The three panels

| Panel | Address | What it is |
|---|---|---|
| `AdminPanel` | `/admin` | A panel behind a login: every page of it asks for a session. It has the customers, in numbered pages and sortable, and the activity of the customers, a list the API paginates by cursor, both read from the demo API, and a menu |
| `AcmePanel` | `/acme` | A second panel in the same application, with a look of its own and no login: anybody opens it |
| `GitHubPanel` | `/github` | A panel over the REST API of GitHub, an API that was not written for Trama. Whoever opens it signs in on GitHub and sees a dashboard of their account, and the repositories and the issues it sees. Everything of GitHub is in `app/GitHub` |

The first two start with the welcome page of Trama at their own address. While the application is in debug mode, each panel also has the gallery of components at `/_trama/gallery` under its address.

## Run it

From the root of the repository, once:

```
make install
```

Then:

```
make demo
```

The demo is at http://127.0.0.1:4320 and the demo API at http://127.0.0.1:4324.

## Signing in

The admin panel asks for a login, and the demo API is what answers it. Who can sign in is listed in the README of the demo API, under [Who can sign in](https://github.com/trama-framework/demo-api#who-can-sign-in).

## The panel over GitHub

It talks to the real API of GitHub, with the token of whoever signs in. Nothing in it is mocked.

It signs people in with an OAuth App of whoever runs the demo:

1. On GitHub, open Settings, Developer settings, OAuth Apps, and create a new OAuth App. Its callback address is the one of the demo followed by `/github/login/callback`: http://127.0.0.1:4320/github/login/callback
2. In `demo/.env`, set `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET` to the id of that app and to a secret of it. They are never written in the repository.
3. Open http://127.0.0.1:4320/github

Without the two, the login page of the panel says what is missing. The panel asks GitHub for full access (`repo` and `read:org`), and shows what the account sees, private repositories included.

Its tests never ask GitHub: they run over answers written by hand, in `tests/GitHub/recordings`. `bin/github-shapes.php` compares those with the real API, on a schedule.
