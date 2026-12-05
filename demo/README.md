# Trama demo

The demo application of Trama. It is the place to look at the interface, the target of the browser tests and the source of the examples in the guide.

It has no database. Sessions and cache are kept in files. What it shows comes from the [demo API](https://github.com/trama-framework/demo-api), which runs next to it in a container of its own.

## The two panels

| Panel | Address | What it is |
|---|---|---|
| `AdminPanel` | `/admin` | A panel behind a login: every page of it asks for a session. It has the customers, in numbered pages and sortable, and the activity of the customers, a list the API paginates by cursor, both read from the demo API, and a menu |
| `AcmePanel` | `/acme` | A second panel in the same application, with a look of its own and no login: anybody opens it |

Both start with the welcome page of Trama at their own address. While the application is in debug mode, each also has the gallery of components at `/_trama/gallery` under its address.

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
