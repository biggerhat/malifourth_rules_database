import { diffArrays } from 'diff';

export interface DiffPart {
    kind: 'same' | 'add' | 'del';
    text: string;
    /** `{{tag}}` markup or a line break, shown as a chip rather than as prose. */
    tag: boolean;
}

// A tag, a break, a run of whitespace, a word, or a stray brace. Tags are single tokens so they diff as units.
const TOKEN = /\{\{[^}]*\}\}|<br\s*\/?>|\s+|[^\s{<]+|[{<]/g;

export function tokenize(markup: string): string[] {
    return markup.match(TOKEN) ?? [];
}

const isTag = (token: string) => token.startsWith('{{') || /^<br/i.test(token);

/**
 * Word-level diff of two markup strings. `before` null means the item is new, so everything is an addition.
 * Adjacent tokens of the same kind are merged so the UI renders a few spans, not one per word.
 */
export function diffMarkup(before: string | null, after: string): DiffPart[] {
    const parts: DiffPart[] = [];

    const push = (kind: DiffPart['kind'], token: string) => {
        const tag = isTag(token);
        const last = parts[parts.length - 1];
        if (last && last.kind === kind && last.tag === tag) last.text += token;
        else parts.push({ kind, text: token, tag });
    };

    if (before === null) {
        tokenize(after).forEach((token) => push('add', token));
        return parts;
    }

    for (const change of diffArrays(tokenize(before), tokenize(after))) {
        const kind = change.added ? 'add' : change.removed ? 'del' : 'same';
        change.value.forEach((token) => push(kind, token));
    }

    return parts;
}

export interface DiffSummary {
    added: number;
    removed: number;
}

/** Counts of added/removed words (tags and whitespace excluded). */
export function summarize(parts: DiffPart[]): DiffSummary {
    const words = (text: string) => (text.match(/\S+/g) ?? []).length;

    return parts.reduce(
        (sum, part) => {
            if (part.tag) return sum;
            if (part.kind === 'add') sum.added += words(part.text);
            if (part.kind === 'del') sum.removed += words(part.text);
            return sum;
        },
        { added: 0, removed: 0 },
    );
}
