const fs = require('fs');
const svg = fs.readFileSync('batch-design.svg', 'utf8');

['350.5', '351', '1028', 'F9F9FD', 'f9f9fd', 'EDEDED', '3386B7', '00C438', '00c438'].forEach((k) => {
  const c = (svg.match(new RegExp(k, 'gi')) || []).length;
  if (c) console.log(k + ':', c);
});

const fills = new Set();
(svg.match(/fill="#[0-9A-Fa-f]{3,8}"/g) || []).forEach((f) => fills.add(f));
console.log('Unique fills:', Array.from(fills).slice(0, 40).join(', '));

// Assignment card area rects near y=350-550
const rectRe = /<rect[^>]*>/g;
let m;
while ((m = rectRe.exec(svg))) {
  const r = m[0];
  if (/y="(3[0-9]{2}|4[0-9]{2}|5[0-9]{2})"/.test(r) && /x="3[0-9]{2}/.test(r)) {
    console.log('RECT:', r.slice(0, 200));
  }
}
