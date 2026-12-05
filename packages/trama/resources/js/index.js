// The scripts that Trama adds to the inherited ones.
import tramaSelect from './select.js'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('tramaSelect', tramaSelect)
})

// What a plugin drew for the update of a block arrives with the answer of
// that block, and is put at the foot of the page, after what the plugin drew
// for the page. A plugin writes no script for this.
window.addEventListener('trama-plugin-footer', (event) => {
    const { plugin, html } = event.detail ?? {}

    if (!Number.isInteger(plugin) || typeof html !== 'string') {
        return
    }

    document
        .querySelector(`[data-trama-plugin-footer="${plugin}"]`)
        ?.insertAdjacentHTML('beforeend', html)
})

// A table keeps its page and its sort in the address of the page. When the
// person changes them, the table says what the address has to carry, and that
// is one step of the history of the browser: a name with no value is taken out.
let lastQuery = window.location.search

window.addEventListener('trama-table-address', (event) => {
    const query = event.detail?.query

    if (query === null || typeof query !== 'object') {
        return
    }

    const url = new URL(window.location.href)

    for (const [name, value] of Object.entries(query)) {
        if (typeof value === 'string') {
            url.searchParams.set(name, value)
        } else {
            url.searchParams.delete(name)
        }
    }

    if (url.href === window.location.href) {
        return
    }

    window.history.pushState(window.history.state, '', url)
    lastQuery = url.search
})

// Back or forward: each table whose names changed in the address shows what
// the address says now. The server checks every value, as when the page opens.
window.addEventListener('popstate', () => {
    const before = new URLSearchParams(lastQuery)
    const now = new URLSearchParams(window.location.search)

    lastQuery = window.location.search

    document.querySelectorAll('[data-trama-table-address]').forEach((table) => {
        const prefix = table.dataset.tramaTableAddress
        const names = ['page', 'cursor', 'sort', 'dir']

        if (names.every((name) => before.get(prefix + name) === now.get(prefix + name))) {
            return
        }

        const id = table.closest('[wire\\:id]')?.getAttribute('wire:id')

        window.Livewire?.find(id)?.showFromAddress(
            Object.fromEntries(names.map((name) => [name, now.get(prefix + name)])),
        )
    })
})
