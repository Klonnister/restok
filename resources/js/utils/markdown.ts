import { marked } from 'marked'

marked.use({
    renderer: {
        link({ href, title, tokens }) {
            const text = this.parser.parseInline(tokens) as string
            return `<a href="${href}"${title ? ` title="${title}"` : ''} target="_blank" rel="noopener noreferrer">${text}</a>`
        },
    },
})

export function parseMarkdown(value: string | null): string | null {
    if (!value) return null
    return marked.parse(value) as string
}
