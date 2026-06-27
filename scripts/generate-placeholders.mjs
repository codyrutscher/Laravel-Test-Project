// Generates local placeholder event images (SVG) into public/images/events.
// Run with: node scripts/generate-placeholders.mjs
// These are served locally — no external/hotlinked URLs.
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const outDir = resolve(here, '../public/images/events');
mkdirSync(outDir, { recursive: true });

// Each category gets its own palette so the gallery reads as varied but themed.
const categories = {
    concert: ['#7c3aed', '#db2777', '#f97316'],
    conference: ['#0ea5e9', '#2563eb', '#4f46e5'],
    meetup: ['#059669', '#10b981', '#34d399'],
    workshop: ['#d97706', '#f59e0b', '#fbbf24'],
    festival: ['#e11d48', '#f43f5e', '#fb923c'],
    sports: ['#0d9488', '#14b8a6', '#06b6d4'],
    networking: ['#4338ca', '#6366f1', '#8b5cf6'],
    exhibition: ['#9333ea', '#c026d3', '#ec4899'],
};

// A few abstract motifs, picked per-variant, to differentiate the 3 images.
function motif(variant, c) {
    if (variant === 0) {
        return `<circle cx="640" cy="360" r="260" fill="${c}" opacity="0.18"/>
        <circle cx="200" cy="120" r="160" fill="#ffffff" opacity="0.08"/>`;
    }

    if (variant === 1) {
        return `<polygon points="0,720 480,200 960,720" fill="${c}" opacity="0.2"/>
        <polygon points="520,720 900,300 1280,720" fill="#ffffff" opacity="0.08"/>`;
    }

    return `<rect x="120" y="120" width="1040" height="480" rx="32" fill="${c}" opacity="0.16"/>
        <rect x="240" y="240" width="800" height="240" rx="24" fill="#ffffff" opacity="0.06"/>`;
}

let count = 0;

for (const [category, palette] of Object.entries(categories)) {
    for (let variant = 0; variant < 3; variant++) {
        const [a, b, accent] = palette;
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720" viewBox="0 0 1280 720" role="img" aria-label="${category} event artwork">
    <defs>
        <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="${a}"/>
            <stop offset="1" stop-color="${b}"/>
        </linearGradient>
    </defs>
    <rect width="1280" height="720" fill="url(#g)"/>
    ${motif(variant, accent)}
    <text x="64" y="660" font-family="Instrument Sans, system-ui, sans-serif" font-size="48" font-weight="700" fill="#ffffff" opacity="0.92">${category.charAt(0).toUpperCase() + category.slice(1)}</text>
</svg>`;
        writeFileSync(resolve(outDir, `${category}-${variant + 1}.svg`), svg.trim());
        count++;
    }
}

console.log(`Wrote ${count} placeholder images to ${outDir}`);
