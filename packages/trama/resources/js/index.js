// The scripts that Trama adds to the inherited ones.
import tramaSelect from './select.js'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('tramaSelect', tramaSelect)
    window.Alpine.data('tramaDebugBar', tramaDebugBar)
    window.Alpine.data('tramaTableFilters', tramaTableFilters)
    window.Alpine.data('tramaNotifications', tramaNotifications)
    window.Alpine.data('tramaDialog', tramaDialog)
    window.Alpine.data('tramaTabs', tramaTabs)
    window.Alpine.data('tramaMarkdownPreview', tramaMarkdownPreview)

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

// Tabs, as the pattern of tabs of the web has them: the arrows move the
// focus between the tabs, and round from the last to the first; Home and End
// go to the first and the last. A tab opens on a click, and on Enter or Space,
// which a button turns into a click: not on focus alone, since opening a tab
// may load the blocks it holds, or a preview.
const tramaTabs = (open) => ({
    open,

    // Opens a tab, and tells what its panel holds, once the panel is in sight.
    choose(index) {
        this.open = index
        const panel = this.$el.closest('.trama-tabs')?.querySelectorAll(':scope > [role=tabpanel]')[index]

        this.$nextTick(() => window.dispatchEvent(new CustomEvent('trama-tab-opened', { detail: panel?.id })))
    },

    move(event) {
        const tabs = [...event.currentTarget.querySelectorAll(':scope > [role=tab]')]
        const at = tabs.indexOf(document.activeElement)

        if (at === -1) {
            return
        }

        const to = {
            ArrowRight: (at + 1) % tabs.length,
            ArrowLeft: (at - 1 + tabs.length) % tabs.length,
            Home: 0,
            End: tabs.length - 1,
        }[event.key]

        if (to === undefined) {
            return
        }

        event.preventDefault()
        tabs[to].focus()
    },
})

// Livewire sends a call of a component once the first drawing of the page is
// finished, a moment after it started: a call made before waits for another
// request to leave with it.
const livewireStarted = new Promise((resolve) => {
    if (window.Livewire?.initialRenderIsFinished) {
        resolve()

        return
    }

    document.addEventListener('livewire:initialized', () => setTimeout(resolve), { once: true })
})

// The preview of a field of Markdown: the text as the panel will show it,
// drawn by the server with the one rule of Markdown, each time the tab
// Preview is opened. The text is the one in the field now, as written.
// A field drawn open on Preview comes with the text it was drawn from and its
// preview: nothing is asked for it.
const tramaMarkdownPreview = (field, shown = null, html = '') => ({
    html,
    busy: false,
    asked: 0,
    shown,

    async show() {
        const text = document.getElementById(field)?.value ?? ''

        // The same text is shown already: nothing to ask.
        if (text === this.shown) {
            return
        }

        const asking = ++this.asked
        this.shown = text
        this.busy = true

        try {
            await livewireStarted
            const html = await this.$wire.markdownPreview(text)

            if (asking === this.asked) {
                this.html = typeof html === 'string' ? html : ''
            }
        } catch (failed) {
            // Asked again the next time the tab is seen.
            this.shown = null
            throw failed
        } finally {
            if (asking === this.asked) {
                this.busy = false
            }
        }
    },
})

// The row of filters of a table. It keeps the value of each field on the
// page: nothing is asked of the server while one changes. "Apply" sends them
// all at once, and so does Enter in a text. When the server sets the filters,
// after "Clear" or when the person goes back or forward, the fields follow.
//
// A table may apply its filters as they change, with no "Apply": a select
// when an option is chosen, a text on Enter and when the person leaves it.
// One change asks the server once: the values that were last sent are kept,
// and nothing is sent again while they are the same.
const tramaTableFilters = ({ key, values, method, before, onChange = false, selects = [] }) => ({
    values,
    sent: { ...values },

    init() {
        if (!onChange) {
            return
        }

        this.$watch('values', () => {
            if (selects.some((name) => this.values[name] !== this.sent[name])) {
                this.applyIfChanged()
            }
        })
    },

    apply() {
        this.sent = { ...this.values }
        this.$wire.call(method, ...before, { ...this.values })
    },

    applyIfChanged() {
        if (Object.keys(this.values).some((name) => this.values[name] !== this.sent[name])) {
            this.apply()
        }
    },

    // A text of a filter: not the search inside the list of a select, where Enter chooses an option.
    isAText(target) {
        return target instanceof HTMLInputElement && target.type === 'text' && target.closest('.fi-select-input') === null
    },

    applyOnEnter(event) {
        if (this.isAText(event.target)) {
            event.preventDefault()

            if (onChange) {
                this.applyIfChanged()
            } else {
                this.apply()
            }
        }
    },

    // Leaving a text applies it, when the filters apply as they change. Leaving a select does nothing: it applied when it changed.
    appliedOnLeaving(event) {
        if (onChange && this.isAText(event.target)) {
            this.applyIfChanged()
        }
    },

    shown(event) {
        const now = event.detail?.values

        if (event.detail?.key === key && now !== null && typeof now === 'object') {
            // What the server now has is what was sent: the change that follows is a change of the person.
            this.sent = { ...now }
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

// The notifications of a panel: what a step said with notify(), and what went
// wrong in a submit. One that says something went well leaves by itself after
// a while, unless the pointer or the focus is on it; one that says something
// went wrong stays until it is dismissed. A step that leaves the page keeps
// its notification for the next page, which shows it when it opens: it is
// kept in the browser, for this tab, and taken out as it is shown.
const tramaNotification = { stays: 6000, kept: 'trama-notification' }

const tramaNotifications = () => ({
    items: [],
    last: 0,

    init() {
        this.showKept()

        // A page the browser kept whole and shows again, as after "back", has what was said while it was away.
        window.addEventListener('pageshow', (event) => event.persisted && this.showKept())
    },

    showKept() {
        let kept = null

        try {
            kept = JSON.parse(window.sessionStorage.getItem(tramaNotification.kept) ?? 'null')
            window.sessionStorage.removeItem(tramaNotification.kept)
        } catch {
            return
        }

        if (kept !== null) {
            this.show(kept)
        }
    },

    show(said) {
        const { text, kind, code, help, details, stays } = said ?? {}

        if (typeof text !== 'string' || text === '') {
            return
        }

        const item = {
            id: ++this.last,
            text,
            kind: kind === 'error' ? 'error' : 'success',
            code: typeof code === 'string' && code !== '' ? code : null,
            help: typeof help === 'string' ? help : '',
            details: Array.isArray(details) ? details.filter((detail) => typeof detail === 'string') : [],
            // The gallery keeps a notification that would leave by itself, to be looked at.
            stays: stays === true,
        }

        this.items.push(item)
        this.wait(item)
    },

    // The notifications of one kind, in the order they were said: each kind has a list of its own.
    of(kind) {
        return this.items.filter((item) => item.kind === kind)
    },

    // What a notification reacts to: it does not leave while the pointer or the focus is on it.
    held(item) {
        return {
            '@mouseenter': () => this.hold(item),
            '@mouseleave': () => this.wait(item),
            '@focusin': () => this.hold(item),
            '@focusout': () => this.wait(item),
        }
    },

    wait(item) {
        if (item.kind === 'error' || item.stays) {
            return
        }

        this.hold(item)
        timers.set(item.id, setTimeout(() => this.dismiss(item), tramaNotification.stays))
    },

    hold(item) {
        clearTimeout(timers.get(item.id))
        timers.delete(item.id)
    },

    dismiss(item) {
        this.hold(item)
        this.items = this.items.filter((other) => other.id !== item.id)
    },
})

// The wait of each notification that leaves by itself, by its id.
const timers = new Map()

// A step that leaves the page: back, as the back button of the browser, or
// to an address of the panel. The notification it carries is kept for the
// page it leads to. "Back" goes back only to a page of this site: in a tab
// opened straight on the page, or that came from another site, it goes to
// the home of the panel instead, and never out of the panel.
const cameFromThisSite = () => {
    try {
        return window.history.length > 1 && document.referrer !== '' && new URL(document.referrer).origin === window.location.origin
    } catch {
        return false
    }
}

window.addEventListener('trama-leave', (event) => {
    const { back, home, notification } = event.detail ?? {}

    // Back from a page opened over another is the page under it: the one over it closes.
    if (back === true && event.target instanceof Element && event.target.closest('.trama-over') !== null) {
        window.Livewire?.dispatch('trama-close-over')

        return
    }

    const goesBack = back === true && cameFromThisSite()
    const url = back === true ? (goesBack ? null : home) : event.detail?.url
    const leaves = typeof url === 'string' && url.startsWith('/') && !url.startsWith('//')

    if (!leaves && !goesBack) {
        return
    }

    if (typeof notification === 'string' && notification !== '') {
        try {
            window.sessionStorage.setItem(tramaNotification.kept, JSON.stringify({ text: notification, kind: 'success' }))
        } catch {
            // A browser that keeps nothing shows no notification on the next page.
        }
    }

    if (leaves) {
        window.location.assign(url)
    } else {
        window.history.back()
    }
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

// A table keeps its page, its sort and the size of its page in the address of the page. When the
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
        const names = ['page', 'cursor', 'sort', 'dir', 'size']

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

// A block says it is busy while a request of it is on its way: its first
// load, a page, a sort, a filter, a size, "Try again". Only after 150 ms, so
// a quick answer does not blink, and only that block. It is marked busy for
// a screen reader, and what it shows is out of reach until the answer: the
// look is in the stylesheet ("trama-busy"). The answer draws the block again,
// with the attributes the server gives it.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ component, succeed, fail }) => {
        const name = component.name ?? ''

        if (!name.startsWith('trama-') || !name.endsWith('-block')) {
            return
        }

        let marked = null

        const timer = setTimeout(() => {
            const block = component.el
            const content = block.firstElementChild

            marked = { block, content, ariaBusy: block.getAttribute('aria-busy'), inert: content?.hasAttribute('inert') ?? false }
            block.classList.add('trama-busy')
            block.setAttribute('aria-busy', 'true')
            content?.setAttribute('inert', '')
        }, 150)

        const unmark = () => {
            clearTimeout(timer)

            if (marked === null) {
                return
            }

            marked.block.classList.remove('trama-busy')

            if (marked.ariaBusy === null) {
                marked.block.removeAttribute('aria-busy')
            } else {
                marked.block.setAttribute('aria-busy', marked.ariaBusy)
            }

            if (!marked.inert) {
                marked.content?.removeAttribute('inert')
            }

            marked = null
        }

        succeed(unmark)
        fail(unmark)
    })
})

// The tooltip of Trama: one, for the whole page. It shows on hover and on
// focus by the keyboard, over an element that carries its text in
// "data-trama-tooltip", and over a text that does not fit its place and ends
// in an ellipsis (the chosen value of a select, an option of its list),
// whole. It closes when the pointer or the focus leaves, and with Escape. A
// screen reader hears it as the description of the element while it shows;
// an element whose text matters says it to a screen reader without it.
const tooltip = (() => {
    let bubble = null
    let target = null
    let describes = false

    const truncated = '.fi-select-input-value-ctn > span, .fi-select-input-option > span'

    const textOf = (element) => {
        const owner = element.closest('[data-trama-tooltip]')

        if (owner !== null) {
            return [owner, owner.dataset.tramaTooltip]
        }

        const cut = element.closest(truncated)

        return cut !== null && cut.scrollWidth > cut.clientWidth ? [cut, cut.textContent.trim()] : [null, '']
    }

    const hide = () => {
        // The description is taken away only where the tooltip gave it: an (i) keeps its own.
        if (target !== null && describes) {
            target.removeAttribute('aria-describedby')
        }

        target = null
        describes = false
        bubble?.setAttribute('hidden', '')
    }

    const place = () => {
        if (target === null || bubble === null) {
            return
        }

        const box = target.getBoundingClientRect()
        const width = bubble.offsetWidth
        const left = Math.min(Math.max(8, box.left + box.width / 2 - width / 2), window.innerWidth - width - 8)
        const above = box.top - bubble.offsetHeight - 6

        bubble.style.left = `${left + window.scrollX}px`
        bubble.style.top = `${(above >= 8 ? above : box.bottom + 6) + window.scrollY}px`
    }

    const show = (element) => {
        const [owner, text] = textOf(element)

        if (owner === null || text === '') {
            return
        }

        if (bubble === null) {
            bubble = document.createElement('div')
            bubble.id = 'trama-tooltip'
            bubble.className = 'trama-tooltip'
            bubble.setAttribute('role', 'tooltip')
            document.body.appendChild(bubble)
        }

        hide()
        target = owner
        // The classes of its text, as the element says: the style of a hint.
        bubble.className = owner.dataset?.tramaTooltipClass ? `trama-tooltip ${owner.dataset.tramaTooltipClass}` : 'trama-tooltip'
        bubble.textContent = text
        bubble.removeAttribute('hidden')

        if (!owner.hasAttribute('aria-describedby')) {
            owner.setAttribute('aria-describedby', 'trama-tooltip')
            describes = true
        }

        place()
    }

    document.addEventListener('mouseover', (event) => show(event.target))
    document.addEventListener('mouseout', (event) => {
        if (target !== null && !target.contains(event.relatedTarget)) {
            hide()
        }
    })
    document.addEventListener('focusin', (event) => {
        if (event.target.matches(':focus-visible')) {
            show(event.target)
        }
    })
    document.addEventListener('focusout', hide)
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hide()
        }
    })
    // The page moves under it: it follows what it explains.
    window.addEventListener('scroll', place, { passive: true })

    return { hide }
})()

// A picture, of an image or of an avatar, is drawn waiting for its file
// ("trama-loading"): its box is a skeleton. The wait ends here, when the
// browser says the file arrived or failed. Each picture is asked whether it
// is complete, and heard if it is not: when this script starts, for a file
// the browser already had, and each time the server draws a block, which
// draws its pictures waiting once more, at times before they are in the
// page. What a picture that failed shows is not decided here. A case of the
// gallery keeps its pictures waiting ("data-trama-waiting"), so the skeleton
// can be looked at.
;(() => {
    const arrived = (picture) => picture.closest('[data-trama-waiting]') === null && picture.classList.remove('trama-loading')
    const heard = (happened) => happened.target instanceof HTMLImageElement && arrived(happened.target)
    const ask = () =>
        document.querySelectorAll('img.trama-loading').forEach((picture) => {
            if (picture.complete) {
                arrived(picture)
            } else {
                picture.addEventListener('load', heard)
                picture.addEventListener('error', heard)
            }
        })

    ask()
    document.addEventListener('DOMContentLoaded', ask)
    document.addEventListener('livewire:init', () => {
        window.Livewire.hook('morphed', ask)
        window.Livewire.hook('commit', ({ succeed }) => succeed(() => queueMicrotask(ask)))
    })
})()

// A dialog of Trama: the modal of an action, and a page opened over another.
// It opens as a modal when it is drawn, so the page under it is out of reach
// and the focus stays inside, and Escape asks it to close. The server draws it
// while it is open and takes it away when it closes: the focus then goes back
// to what opened it. A case of the gallery shows it in its place, open.
const tramaDialog = () => ({
    opener: null,

    init() {
        this.opener = tramaOpenedBy ?? document.activeElement
        tramaOpenedBy = null

        // Open where it stands, with no focus taken: the page around it is still the one being read.
        if (this.$el.closest('[data-trama-in-place]') !== null) {
            this.$el.setAttribute('open', '')

            return
        }

        this.$el.showModal()
    },

    destroy() {
        const opener = this.opener

        // Once the answer that took it away is drawn: what opened it may have been drawn again too.
        setTimeout(() => {
            if (opener instanceof HTMLElement && opener.isConnected) {
                opener.focus({ preventScroll: true })
            }
        })
    },
})

// What opened the page over this one, when it was a row: the dialog gives it the focus back.
let tramaOpenedBy = null

// A row that opens a page over the list: a plain click opens it there, with
// what the server signed for it on the link of the row. A click with a key
// held, or the middle button, is the link's: the page, in another tab.
document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a.trama-ta-row-link') : null

    if (link === null || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return
    }

    const over = link.dataset.tramaOver ?? link.closest('tr')?.querySelector('a.trama-ta-row-link[data-trama-over]')?.dataset.tramaOver

    if (typeof over !== 'string' || over === '') {
        return
    }

    event.preventDefault()
    tramaOpenedBy = link.closest('tr')?.querySelector('a.trama-ta-row-link[data-trama-over]') ?? link
    window.Livewire?.dispatch('trama-open-over', { over })
})
