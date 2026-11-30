import { onBeforeUnmount, onMounted, ref, watch, type Ref } from 'vue';

interface Draft {
    values: Record<string, unknown>;
    savedAt: number;
}

/**
 * Keeps a local copy of the form while it is being edited, so a closed tab or a crash doesn't lose
 * a long edit. On the next visit the editor is offered a restore. Nothing is sent to the server.
 *
 * `form` is any reactive object holding the fields; only `fields` are stored.
 */
export function useDraftAutosave(key: string, formState: object, fields: string[], delay = 800) {
    const form = formState as Record<string, unknown>;
    const storageKey = `draft:${key}`;
    const available: Ref<Draft | null> = ref(null);
    let timer: ReturnType<typeof setTimeout> | undefined;
    let baseline = '';

    const snapshot = () => JSON.stringify(fields.map((field) => form[field] ?? null));
    const read = (): Draft | null => {
        try {
            return JSON.parse(localStorage.getItem(storageKey) ?? 'null');
        } catch {
            return null;
        }
    };

    const clear = () => {
        clearTimeout(timer);
        timer = undefined;
        try {
            localStorage.removeItem(storageKey);
        } catch {
            /* storage unavailable: nothing to clear */
        }
        available.value = null;
    };

    const save = () => {
        timer = undefined;
        // Don't store an untouched form.
        if (snapshot() === baseline) return;
        try {
            localStorage.setItem(
                storageKey,
                JSON.stringify({ values: Object.fromEntries(fields.map((f) => [f, form[f] ?? null])), savedAt: Date.now() } satisfies Draft),
            );
        } catch {
            /* quota exceeded or storage disabled: autosave is best-effort */
        }
    };

    /** Call once the form has been filled from the server data. */
    const start = () => {
        baseline = snapshot();
        const draft = read();
        if (draft && JSON.stringify(fields.map((f) => draft.values[f] ?? null)) !== baseline) available.value = draft;
        else if (draft) clear();

        watch(
            () => snapshot(),
            () => {
                clearTimeout(timer);
                timer = setTimeout(save, delay);
            },
        );
    };

    const restore = () => {
        const draft = available.value;
        if (!draft) return;
        fields.forEach((field) => {
            if (field in draft.values) form[field] = draft.values[field];
        });
        available.value = null;
    };

    onMounted(() => window.addEventListener('pagehide', save));
    onBeforeUnmount(() => {
        window.removeEventListener('pagehide', save);
        clearTimeout(timer);
    });

    return { available, start, restore, discard: clear, clear };
}
