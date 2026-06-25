const fs = require('fs');
const svg = fs.readFileSync('design-reference.svg', 'utf8');

const fills = [...svg.matchAll(/fill="(#[A-Fa-f0-9]{3,8})"/g)].map((m) => m[1]);
const counts = {};
fills.forEach((f) => { counts[f] = (counts[f] || 0) + 1; });
console.log('Top fills:', Object.entries(counts).sort((a, b) => b[1] - a[1]).slice(0, 30));

const rects = [...svg.matchAll(/<rect[^>]*x="(\d+)"[^>]*y="(\d+)"[^>]*width="(\d+)"[^>]*height="(\d+)"[^>]*(?:fill="([^"]+)"|fill="url\((#[^)]+)\)"/g)].slice(0, 40);
console.log('\nKey rects:');
rects.forEach((r) => console.log({ x: r[1], y: r[2], w: r[3], h: r[4], fill: r[5] || r[6] }));

const patterns = [...svg.matchAll(/<pattern id="([^"]+)"/g)].map((m) => m[1]);
console.log('\nPatterns:', patterns);

const images = [...svg.matchAll(/<image id="([^"]+)"/g)].map((m) => m[1]);
console.log('Images:', images);
