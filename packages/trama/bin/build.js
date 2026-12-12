// Builds the front-end files of Trama into dist/.
//
//   dist/support.js   the inherited Alpine components (dropdown, modal, tooltip)
//   dist/support.css  the styles those scripts bring with them
//   dist/panel.js     the inherited scripts of the panel shell (sidebar, dark mode)
//   dist/trama.js     the scripts Trama adds: what connects its fields to the inherited ones
//   dist/panel.css    every style of a panel
//   dist/fonts/       the fonts of the default theme
import * as esbuild from 'esbuild'
import { execFileSync } from 'node:child_process'
import * as fs from 'node:fs'
import { withScreens } from './screens.js'

const isDev = process.argv.includes('--dev')

const scripts = {
    support: './inherited/support/resources/js/index.js',
    panel: './inherited/panels/resources/js/index.js',
    trama: './resources/js/index.js',
}

const fonts = {
    'inter.woff2':
        './node_modules/@fontsource-variable/inter/files/inter-latin-wght-normal.woff2',
    'inter-ext.woff2':
        './node_modules/@fontsource-variable/inter/files/inter-latin-ext-wght-normal.woff2',
    'jetbrains-mono.woff2':
        './node_modules/@fontsource-variable/jetbrains-mono/files/jetbrains-mono-latin-wght-normal.woff2',
    'jetbrains-mono-ext.woff2':
        './node_modules/@fontsource-variable/jetbrains-mono/files/jetbrains-mono-latin-ext-wght-normal.woff2',
}

fs.rmSync('./dist', { recursive: true, force: true })
fs.mkdirSync('./dist/fonts', { recursive: true })

for (const [name, entryPoint] of Object.entries(scripts)) {
    await esbuild.build({
        entryPoints: [entryPoint],
        outfile: `./dist/${name}.js`,
        bundle: true,
        platform: 'browser',
        mainFields: ['module', 'main'],
        target: ['es2020'],
        treeShaking: true,
        minify: !isDev,
        sourcemap: isDev ? 'inline' : false,
        define: {
            'process.env.NODE_ENV': isDev ? `'development'` : `'production'`,
        },
    })
}

// The panel bundle has no styles of its own. The support bundle does (tooltips).
if (!fs.existsSync('./dist/support.css')) {
    fs.writeFileSync('./dist/support.css', '')
}

// The options that hold from a screen up are written once, as base rules, and copied here for each screen. The
// copy stands beside the stylesheet, so its imports and its sources are found from the same place.
const source = './resources/css/panel.css'
const withEachScreen = './resources/css/panel.screens.css'

fs.writeFileSync(withEachScreen, withScreens(fs.readFileSync(source, 'utf8')))

try {
    execFileSync(
        './node_modules/.bin/tailwindcss',
        ['-i', withEachScreen, '-o', './dist/panel.css', ...(isDev ? [] : ['--minify'])],
        { stdio: 'inherit' },
    )
} finally {
    fs.rmSync(withEachScreen, { force: true })
}

for (const [name, source] of Object.entries(fonts)) {
    fs.copyFileSync(source, `./dist/fonts/${name}`)
}

console.log('Built:', fs.readdirSync('./dist').join(', '))
