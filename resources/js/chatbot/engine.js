import { KB, UI } from './kb.js';

const norm = (s) => ' ' + String(s).toLowerCase().replace(/[?.,!;:()"'/\\]/g, ' ').replace(/\s+/g, ' ').trim() + ' ';

export const hasSinhala = (s) => /[\u0d80-\u0dff]/.test(s);

/** Finds the best matching entry. Returns null when nothing matches. */
export function findAnswer(text) {
    const t = norm(text);
    let best = null;
    let bestScore = 0;

    for (const entry of KB) {
        let score = 0;

        for (const key of entry.k) {
            const k = key.toLowerCase();
            const hit = k.length <= 3 ? t.includes(' ' + k + ' ') : t.includes(k);
            if (hit) score += k.length;
        }

        if (entry.exact && entry.exact.includes(t.trim())) score += 5;

        if (score > bestScore) {
            best = entry;
            bestScore = score;
        }
    }

    return best;
}



const BRAND_WORDS = ['brand', 'seller', 'sell', '\u0dc3\u0db1\u0dca\u0db1\u0dcf\u0db8', '\u0dc0\u0dd2\u0d9a\u0dd4\u0dab'];
const LIST_WORDS = ['brands', 'sellers', 'who sells', 'which brand', 'list of brand', 'how many brand', 'how many seller', '\u0dc3\u0db1\u0dca\u0db1\u0dcf\u0db8 \u0db8\u0ddc\u0db1\u0dc0\u0dcf', '\u0dc3\u0db1\u0dca\u0db1\u0dcf\u0db8 \u0d9a\u0dd3\u0dba', '\u0dc3\u0db1\u0dca\u0db1\u0dcf\u0db8 \u0dbd\u0dd0\u0dba\u0dd2\u0dc3\u0dca\u0dad\u0dd4', '\u0dc0\u0dd2\u0d9a\u0dd4\u0dab\u0dd4\u0db8\u0dca\u0d9a\u0dbb\u0dd4\u0dc0\u0db1\u0dca', '\u0dc0\u0dd2\u0d9a\u0dd4\u0dab\u0dd4\u0db8\u0dca\u0d9a\u0dbb\u0dd4\u0dc0\u0ddd'];
const CERTS = ['organic', 'haccp', 'iso', 'halal', 'fairtrade', 'gmp', 'kosher'];
const CATS = [
    { w: ['powder', '\u0d9a\u0dd4\u0da9\u0dd4'], match: 'powder' },
    { w: ['tea', '\u0dad\u0dda'], match: 'tea' },
    { w: ['oil', '\u0dad\u0dd9\u0dbd\u0dca'], match: 'oil' },
    { w: ['sticks', 'quill', '\u0d9a\u0dd6\u0dbb\u0dd4'], match: 'sticks' },
    { w: ['beauty', 'wellness', 'balm', 'perfume'], match: 'beauty' },
];

const tokens = (s) => norm(s).trim().split(' ').filter((w) => w.length >= 3);

const where = (b, l) => (l === 'si' ? b.district + ', \u0dc1\u0dca\u200d\u0dbb\u0dd3 \u0dbd\u0d82\u0d9a\u0dcf\u0dc0' : b.district + ', Sri Lanka');
const brandLine = (b, l) => b.name + ' (' + where(b, l) + ')';
const marketLabel = (l) => (l === 'si' ? '\u0dc0\u0dd9\u0dc5\u0db3\u0db4\u0ddc\u0dc5' : 'Marketplace');

const detail = (b, l) => {
    const hasRating = b.rating && b.rating.count > 0;
    const certs = (b.certifications || []).join(', ');

    if (l === 'si') {
        const rating = hasRating ? b.rating.average + ' (\u0dc3\u0db8\u0dcf\u0dbd\u0ddd\u0da0\u0db1 ' + b.rating.count + ')' : '\u0dad\u0dc0\u0db8 \u0d87\u0d9c\u0dba\u0dd3\u0db8\u0dca \u0db1\u0dd0\u0dc4\u0dd0';
        let s = b.name + ' - ' + where(b, 'si');
        if (b.year_established) s += ' (' + b.year_established + ' \u0dc3\u0dd2\u0da7)';
        s += '.';
        if (b.category) s += ' \u0dc0\u0dbb\u0dca\u0d9c\u0dba: ' + b.category + '.';
        if (b.tagline) s += ' "' + b.tagline + '"';
        if (certs) s += ' \u0dc3\u0dc4\u0dad\u0dd2\u0d9a: ' + certs + '.';
        s += ' \u0d87\u0d9c\u0dba\u0dd3\u0db8: ' + rating + '.';
        s += ' \u0db1\u0dd2\u0dc2\u0dca\u0db4\u0dcf\u0daf\u0db1 ' + b.products + ' \u0d9a\u0dca \u0dbd\u0dd0\u0db6\u0dda.';
        return s;
    }

    const rating = hasRating ? b.rating.average + ' (' + b.rating.count + ' reviews)' : 'no ratings yet';
    let s = b.name + ' is ' + (b.brand_type ? 'a ' + b.brand_type.toLowerCase() : 'a brand') + ' in ' + b.district + ', Sri Lanka';
    if (b.year_established) s += ' (since ' + b.year_established + ')';
    s += '.';
    if (b.category) s += ' Category: ' + b.category + '.';
    if (b.tagline) s += ' "' + b.tagline + '"';
    if (certs) s += ' Certifications: ' + certs + '.';
    s += ' Rating: ' + rating + '.';
    s += ' Products listed: ' + b.products + '.';
    return s;
};

const listText = (items, l, label) => {
    const names = items.slice(0, 10).map((b) => brandLine(b, l)).join(', ');
    const more = items.length > 10 ? (l === 'si' ? ' \u0dc3\u0dc4 \u0dad\u0dc0\u0dad\u0dca' : ' and more') : '';

    if (l === 'si') return label + ' \u0dc1\u0dca\u200d\u0dbb\u0dd3 \u0dbd\u0dcf\u0d82\u0d9a\u0dd2\u0d9a \u0dc3\u0db1\u0dca\u0db1\u0dcf\u0db8 ' + items.length + ' \u0d9a\u0dca: ' + names + more + '.';

    return label + items.length + (items.length === 1 ? ' Sri Lankan brand: ' : ' Sri Lankan brands: ') + names + more + '.';
};

/** Answers questions about the brands (sellers) saved in the database. Returns { text, links } or null. */
export function brandAnswer(text, brands, l) {
    const t = norm(text);
    const list = brands || [];
    const wantsBrand = BRAND_WORDS.some((w) => t.includes(w));

    // 1) a specific brand by name
    for (const b of list) {
        const n = norm(b.name);
        const words = tokens(b.name);
        const distinct = words.filter((w) => !['ceylon', 'spice', 'cinnamon', 'lanka', 'trust', 'exports', 'the'].includes(w));
        const all = distinct.length > 0 && distinct.every((w) => t.includes(w)) && (distinct.length >= 2 || distinct[0].length >= 6);
        if (t.includes(n) || all) {
            return { text: detail(b, l), links: [{ label: b.name, href: '/brands/' + b.slug }] };
        }
    }

    const asksList = LIST_WORDS.some((w) => t.includes(w));
    const kb = findAnswer(text);
    const howTo = kb && (kb.id === 'sell' || kb.id === 'approval' || kb.id === 'account' || kb.id === 'srilankaonly');

    if (!wantsBrand && !asksList) return null;
    if (howTo && !asksList) return null;

    // 2) filters: district, certification, category
    let items = list;
    let label = '';
    let filtered = false;

    const district = list.map((b) => b.district).filter((d, i, a) => d && a.indexOf(d) === i).find((d) => t.includes(d.toLowerCase()));
    if (district) {
        items = items.filter((b) => b.district === district);
        label = l === 'si' ? district + ' \u0dc4\u0dd2' : 'In ' + district + ' there are ';
        filtered = true;
    }

    const cert = CERTS.find((c) => t.includes(c));
    if (cert) {
        items = items.filter((b) => (b.certifications || []).join(' ').toLowerCase().includes(cert));
        label = l === 'si' ? cert.toUpperCase() + ' \u0dc3\u0dc4\u0dad\u0dd2\u0d9a \u0dc3\u0dc4\u0dd2\u0dad' : 'With ' + cert.toUpperCase() + ' certification there are ';
        filtered = true;
    }

    const cat = CATS.find((c) => c.w.some((w) => t.includes(w)));
    if (cat) {
        items = items.filter((b) => (b.category || '').toLowerCase().includes(cat.match));
        label = l === 'si' ? cat.match + ' \u0dc0\u0dd2\u0d9a\u0dd4\u0dab\u0db1' : 'Selling ' + cat.match + ' there are ';
        filtered = true;
    }

    if (!filtered && !asksList) return null;

    if (items.length === 0) {
        return {
            text: l === 'si' ? '\u0d9c\u0dd0\u0dbd\u0db4\u0dd9\u0db1 \u0dc3\u0db1\u0dca\u0db1\u0dcf\u0db8 \u0dad\u0dc0\u0db8 \u0db1\u0dd0\u0dc4\u0dd0.' : 'No matching brands yet.',
            links: [{ label: marketLabel(l), href: '/market' }],
        };
    }

    const base = filtered ? label : l === 'si' ? 'Cinnamon Trust \u0dc4\u0dd2' : 'Cinnamon Trust has ';

    return {
        text: listText(items, l, base),
        links: [...items.slice(0, 6).map((b) => ({ label: b.name, href: '/brands/' + b.slug })), { label: marketLabel(l), href: '/market' }],
    };
}

export { KB, UI };