// The scripts that Trama adds to the inherited ones.
import tramaSelect from './select.js'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('tramaSelect', tramaSelect)
    window.Alpine.data('tramaDebugBar', tramaDebugBar)
    window.Alpine.data('tramaTableFilters', tramaTableFilters)

    // The value of a field that the page keeps, and not the server: a filter
    // of a table. A control that is a component of its own, as a select is,
    // asks for it with this, and its value stays in step with the row of
    // filters around it, both ways.
    window.Alpine.magic('tramaPageValue', (el) => (name) =>
        window.Alpine.interceptor((initial, getter, setter) => {
            const row = window.Alpine.$data(el.parentElement)

            window.Alpine.entangle(
                {
                    get: () => row.values[name],
                    set: (value) => {
                        row.values[name] = value ?? ''
                    },
                },
                { get: getter, set: setter },
            )

            return row.values[name]
        })(),
    )
})

// The row of filters of a table. It keeps the value of each field on the
// page: nothing is asked of the server while one changes. "Apply" sends them
// all at once, and so does Enter in a text. When the server sets the filters,
// after "Clear" or when the person goes back or forward, the fields follow.
const tramaTableFilters = ({ key, values, method, before }) => ({
    values,

    apply() {
        this.$wire.call(method, ...before, { ...this.values })
    },

    applyOnEnter(event) {
        if (event.target instanceof HTMLInputElement && event.target.type === 'text') {
            event.preventDefault()
            this.apply()
        }
    },

    shown(event) {
        const now = event.detail?.values

        if (event.detail?.key === key && now !== null && typeof now === 'object') {
            this.values = { ...now }
        }
    },
})

// The bar of the debug panel. It opens and closes, counts the updates of
// blocks as they arrive, and keeps only the last ones in the page: an older
// one is taken out, with what carried it, and counted among the ones that left.
//
// The height of the open panel is a share of the window, changed by dragging
// the bar at its top, or with the arrows when that bar has the focus. It is
// kept in the browser alone, and the panel works when the browser keeps
// nothing. The page is told the height too, so that it leaves that room at
// its foot.
const tramaDebugHeight = { starts: 70, highest: 90, fewLines: 128, step: 2, kept: 'trama-debug-height' }

const tramaDebugBar = (kept) => ({
    open: false,
    updates: 0,
    left: 0,
    folded: false,
    height: tramaDebugHeight.starts,
    drag: null,

    init() {
        let remembered = null

        try {
            remembered = window.localStorage.getItem(tramaDebugHeight.kept)
        } catch {
            // A browser that keeps nothing: the panel starts at its height.
        }

        this.setHeight(remembered === null ? tramaDebugHeight.starts : Number(remembered), false)
        this.foldedOrNot()
    },

    close() {
        this.open = false
        this.$refs.toggle?.focus()
    },

    // A click anywhere on the bar at the foot opens and closes, as its button
    // does. A link or a button of the bar does only what it does, and text of
    // the bar that was selected by dragging over it is not a click.
    barClicked(event) {
        const selection = window.getSelection()

        if (event.target.closest('a, button') || (selection !== null && !selection.isCollapsed && selection.containsNode(event.currentTarget, true))) {
            return
        }

        this.open = !this.open
    },

    // The least the panel may take, as a share of the window: a few lines.
    lowest() {
        return Math.min(tramaDebugHeight.highest, Math.ceil((tramaDebugHeight.fewLines / window.innerHeight) * 100))
    },

    setHeight(height, remember = true) {
        const asked = Number.isFinite(height) ? height : tramaDebugHeight.starts

        this.height = Math.round(Math.min(tramaDebugHeight.highest, Math.max(this.lowest(), asked)))
        document.documentElement.style.setProperty('--trama-debug-height', String(this.height))

        if (!remember) {
            return
        }

        try {
            window.localStorage.setItem(tramaDebugHeight.kept, String(this.height))
        } catch {
            // Not remembered, and nothing else changes.
        }
    },

    taller() {
        this.setHeight(this.height + tramaDebugHeight.step)
    },

    shorter() {
        this.setHeight(this.height - tramaDebugHeight.step)
    },

    // A click on a button of the bar is not a drag, and puts nothing back.
    heightAsItStarts(event) {
        if (!event.target.closest('button')) {
            this.setHeight(tramaDebugHeight.starts)
        }
    },

    dragStarted(event) {
        if (event.target.closest('button') || (event.pointerType === 'mouse' && event.button !== 0)) {
            return
        }

        // Where in the bar it was taken: the bar stays under the pointer.
        this.drag = { pointer: event.pointerId, inTheBar: event.clientY - event.currentTarget.getBoundingClientRect().top }

        event.currentTarget.setPointerCapture?.(event.pointerId)
        event.preventDefault()
        this.$refs.handle?.focus()
    },

    dragged(event) {
        if (this.drag === null || this.drag.pointer !== event.pointerId) {
            return
        }

        this.setHeight(((window.innerHeight - event.clientY + this.drag.inTheBar) / window.innerHeight) * 100, false)
    },

    dragEnded(event) {
        if (this.drag === null || this.drag.pointer !== event.pointerId) {
            return
        }

        this.drag = null
        this.setHeight(this.height)
    },

    entries() {
        return [...this.$root.querySelectorAll('#trama-debug-entries details.trama-debug-entry')]
    },

    // Whether every entry is folded now: then the button offers to unfold them, and to fold them otherwise.
    foldedOrNot() {
        this.folded = this.entries().every((entry) => !entry.open)
    },

    foldOrUnfold() {
        const unfold = this.folded

        this.entries().forEach((entry) => {
            entry.open = unfold
        })

        this.folded = !unfold
    },

    closeWithTheKeyboard() {
        if (this.open) {
            this.close()
        }
    },

    // An update of a block arrived, and put itself at the top of the list.
    // Whoever is reading an older entry, further down, keeps it where it was:
    // the list is moved by the room the new entry took.
    arrived(event) {
        this.updates++

        const entries = this.$refs.entries
        const added = event.target

        if (entries && added instanceof HTMLElement && entries.contains(added) && entries.scrollTop > 0) {
            entries.scrollTop += added.getBoundingClientRect().height + (parseFloat(getComputedStyle(entries).rowGap) || 0)
        }

        const carried = document.querySelectorAll('template[data-trama-debug-update]')

        for (let position = 0; position < carried.length - kept; position++) {
            carried[position]._x_teleport?.remove()
            carried[position].remove()
            this.left++
        }

        this.foldedOrNot()
    },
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

        // The filters of the table: every name of the address grouped under its "filter".
        const filtersOf = (query) =>
            Object.fromEntries(
                [...query.entries()]
                    .filter(([name]) => name.startsWith(`${prefix}filter[`) && name.endsWith(']'))
                    .map(([name, value]) => [name.slice(prefix.length + 7, -1), value]),
            )

        const filtersBefore = filtersOf(before)
        const filtersNow = filtersOf(now)

        if (
            names.every((name) => before.get(prefix + name) === now.get(prefix + name)) &&
            JSON.stringify(Object.entries(filtersBefore).sort()) === JSON.stringify(Object.entries(filtersNow).sort())
        ) {
            return
        }

        const id = table.closest('[wire\\:id]')?.getAttribute('wire:id')

        window.Livewire?.find(id)?.showFromAddress({
            ...Object.fromEntries(names.map((name) => [name, now.get(prefix + name)])),
            filter: filtersNow,
        })
    })
})
