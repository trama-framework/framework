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
