// Pure translation logic (no DOM). Looks up an English text in the dictionaries.
// Keys with {1}, {2} ... match texts where numbers or names change, e.g. "Step {1} of {2}".
const escapeRe = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
const squash = (s) => s.replace(/\s+/g, ' ').trim();

export function makeTranslator(dict) {
    let runtime = {};

    const lookup = (k) => {
        if (Object.hasOwn(runtime, k)) return runtime[k];
        if (Object.hasOwn(dict, k)) return dict[k];
        return undefined;
    };

    const patterns = Object.keys(dict)
        .filter((k) => /\{\d+\}/.test(k))
        .map((k) => {
            const parts = k.split(/\{\d+\}/);
            return {
                re: new RegExp('^' + parts.map(escapeRe).join('(.*?)') + '$'),
                nums: k.match(/\{\d+\}/g),
                out: dict[k],
                size: parts.join('').length,
            };
        })
        .sort((a, b) => b.size - a.size);

    const viaPattern = (key) => {
        for (const p of patterns) {
            const m = key.match(p.re);
            if (!m) continue;
            let out = p.out;
            p.nums.forEach((n, i) => {
                const cap = m[i + 1];
                const tr = lookup(cap);
                out = out.split(n).join(tr !== undefined ? tr : cap);
            });
            return out;
        }
        return undefined;
    };

    const translate = (text) => {
        let key = squash(text);
        if (!key) return null;

        let prefix = '';
        const m = key.match(/^([\u2713\u2714]\s*)/);
        if (m) {
            prefix = m[1];
            key = key.slice(prefix.length);
        }

        let year = null;
        const y = key.match(/\b(20\d\d)\b/);
        if (y) {
            year = y[1];
            key = key.replace(year, '{Y}');
        }

        let out = lookup(key);
        if (out === undefined) out = viaPattern(key);
        if (out === undefined || out === '') return null;
        if (year) out = out.replace('{Y}', year);

        return prefix + out;
    };

    const setRuntime = (obj) => {
        runtime = obj && typeof obj === 'object' ? obj : {};
    };

    return { translate, setRuntime };
}