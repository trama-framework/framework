// The scripts that Trama adds to the inherited ones.
import tramaSelect from './select.js'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('tramaSelect', tramaSelect)
})
