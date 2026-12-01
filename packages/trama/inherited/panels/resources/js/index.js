import Mousetrap from '@danharrin/alpine-mousetrap'
import sidebar from './components/sidebar.js'
import sidebarBackground from './components/sidebar-background.js'
import sidebarTooltip from './components/sidebar-tooltip.js'
import sidebarStore from './stores/sidebar.js'
import './dark-mode.js'
import './scroll-sidebar.js'

document.addEventListener('alpine:init', () => {
    window.Alpine.plugin(Mousetrap)

    window.Alpine.data('filamentSidebar', sidebar)
    window.Alpine.data('filamentSidebarBackground', sidebarBackground)
    window.Alpine.data('filamentSidebarTooltip', sidebarTooltip)
    window.Alpine.store('sidebar', sidebarStore())
})
