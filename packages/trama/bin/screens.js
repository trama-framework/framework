// Writes the rules of the options that hold from a screen up, from their base
// rules, once for each screen. In the stylesheet, the base rules of a family
// stand between "@by-screen family" and "@end-by-screen"; the list of the
// screens, their key and their width, stands in "@screens", where the rules
// are written, after every other rule:
//
//   .trama-display-size-large { ... }   becomes, in the query of Medium,
//   .trama-medium-display-size-large { ... }
//
// A family written "name-*" is a family of values, .trama-name-small and the
// others; one written "name" is one class, .trama-name. A custom property
// named after the family takes the key of the screen too: --trama-line-clamp
// becomes --trama-line-clamp-medium. The family "base"
// renames "-base" in its classes and its custom properties instead:
// .trama-grid-base and --trama-grid-base become .trama-grid-medium and
// --trama-grid-medium. In a list of selectors, only those that hold a class
// of the family are written again.

const region = /\/\* @by-screen ([\w*-]+) \*\/([\s\S]*?)\/\* @end-by-screen \*\//g
const rule = /^ {4}([^\s@/}][^{]*?) \{\n([\s\S]*?)\n {4}\}$/gm
const list = /\/\* @screens ([^*]+) \*\//

const escape = (text) => text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')

// The selectors of a list, split at its commas, not at those inside :is() or :not().
const selectors = (list) => {
    const parts = ['']
    let depth = 0

    for (const character of list) {
        depth += character === '(' ? 1 : character === ')' ? -1 : 0

        if (character === ',' && depth === 0) {
            parts.push('')
        } else {
            parts[parts.length - 1] += character
        }
    }

    return parts.map((part) => part.trim())
}

const renamed = (family, key, selector, body) => {
    if (family === 'base') {
        const base = /(\.trama-[\w-]+|--trama-[\w-]+)-base(?![\w-])/g

        return [selector.replace(base, `$1-${key}`), body.replace(base, `$1-${key}`)]
    }

    // "size-*" is a family of values, .trama-size-small and the others; "wrap" is one class, .trama-wrap.
    const values = family.endsWith('-*')
    const stem = values ? family.slice(0, -2) : family
    const name = new RegExp(`\\.trama-(${escape(stem)})(?=${values ? '-' : '(?![\\w-])'})`, 'g')
    const property = new RegExp(`--trama-${escape(stem)}(?![\\w-])`, 'g')
    const parts = selectors(selector)
        .filter((part) => part.match(name) !== null)
        .map((part) => part.replace(name, `.trama-${key}-$1`))

    return [parts.join(',\n        '), body.replace(property, `--trama-${stem}-${key}`)]
}

export function withScreens(css) {
    const found = css.match(list)

    if (found === null) {
        return css
    }

    const screens = found[1].split(',').map((entry) => entry.trim().split(/\s+/))
    const families = [...css.matchAll(region)].map(([, family, rules]) => [family, [...rules.matchAll(rule)]])

    const queries = screens.map(([key, width]) => {
        const rules = families.flatMap(([family, matches]) =>
            matches.map(([, selector, body]) => {
                const [written, declarations] = renamed(family, key, selector.trim(), body)

                return `        ${written} {\n    ${declarations.replaceAll('\n', '\n    ')}\n        }`
            }),
        )

        return `    @media (min-width: ${width}) {\n${rules.join('\n\n')}\n    }`
    })

    return css.replace(list, queries.join('\n\n'))
}
