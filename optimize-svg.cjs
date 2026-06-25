const fs = require('fs');
const path = require('path');

const input = path.join(__dirname, 'user_query.svg');
const output = path.join(__dirname, 'user_query-fixed.svg');
const imagesDir = path.join(__dirname, 'public', 'images', 'admin-dashboard');

let svg = fs.readFileSync(input, 'utf8');

// 1. Allow overflow so edge elements (active nav dot) aren't clipped
svg = svg.replace(
  '<svg width="1440" height="977" viewBox="0 0 1440 977"',
  '<svg width="1440" height="977" viewBox="0 0 1440 977" overflow="visible"'
);

// 2. Fix banner radial gradient — center on the welcome rect (351,142 1029x187)
svg = svg.replace(
  'gradientTransform="translate(1205.5 280.5) rotate(179.017) scale(408.06 74.1567)"',
  'gradientTransform="translate(865.5 235.5) rotate(179.017) scale(514.5 93.5)"'
);

// 3. Remove redundant alpha masks on icons (common Figma export clipping source)
svg = svg.replace(/<mask id="mask\d+_386_38"[\s\S]*?<\/mask>\s*<g mask="url\(#mask\d+_386_38\)">\s*/g, '');
svg = svg.replace(/<\/g>\s*(?=<path d="M(?:10[0-9]|9[0-9])|<circle|<rect x="55"|<rect x="351"|<rect x="926"|<mask id="path)/g, '');

// 4. Extract embedded images to external files for size + reliability
fs.mkdirSync(imagesDir, { recursive: true });

const imageRe = /<image id="(image\d+_386_38)" width="(\d+)" height="(\d+)" preserveAspectRatio="none" xlink:href="data:image\/(\w+);base64,([^"]+)"/g;
let imageMatch;
const imageMap = {};

while ((imageMatch = imageRe.exec(svg)) !== null) {
  const [, id, w, h, format, b64] = imageMatch;
  const ext = format === 'jpeg' ? 'jpg' : format;
  const filename = `${id}.${ext}`;
  const filepath = path.join(imagesDir, filename);

  try {
    const buf = Buffer.from(b64, 'base64');
    // Skip corrupted payloads (image2 contains non-image text in export)
    const isValid = buf.length > 100 && (format !== 'png' || buf[0] === 0x89);
    if (isValid) {
      fs.writeFileSync(filepath, buf);
      imageMap[id] = `/images/admin-dashboard/${filename}`;
    }
  } catch (_) {
    /* keep inline if decode fails */
  }
}

// Replace image2 with external asset if corrupt or missing
const laptopSrc = 'C:/Users/Admin/.cursor/projects/d-Intel-Logs-Logs1-OEMS-OEMS/assets/c__Users_Admin_AppData_Roaming_Cursor_User_workspaceStorage_ce02b1c05eb32df13f6682b632a4c16a_images_e7de383aa9b29c74d75e174c136bc1bfbad60e12-ec28dfcd-6cf8-498d-adb8-dcdb0735c7b2.png';

const laptopOut = path.join(imagesDir, 'banner-laptop.png');
if (fs.existsSync(laptopSrc)) {
  fs.copyFileSync(laptopSrc, laptopOut);
  imageMap['image2_386_38'] = '/images/admin-dashboard/banner-laptop.png';
}

for (const [id, href] of Object.entries(imageMap)) {
  const pattern = new RegExp(
    `<image id="${id}" width="\\d+" height="\\d+" preserveAspectRatio="none" xlink:href="data:image\\/[^;]+;base64,[^"]+"`,
    'g'
  );
  const dims = svg.match(new RegExp(`<image id="${id}" width="(\\d+)" height="(\\d+)"`));
  if (dims) {
    svg = svg.replace(
      pattern,
      `<image id="${id}" width="${dims[1]}" height="${dims[2]}" preserveAspectRatio="xMidYMid slice" xlink:href="${href}"`
    );
  }
}

// 5. Use slice for pattern fills so illustrations scale cleanly inside rects
svg = svg.replace(/preserveAspectRatio="none"/g, 'preserveAspectRatio="xMidYMid slice"');

fs.writeFileSync(output, svg);

const inSize = fs.statSync(input).size;
const outSize = fs.statSync(output).size;
console.log(`Optimized: ${(inSize / 1024 / 1024).toFixed(2)} MB -> ${(outSize / 1024 / 1024).toFixed(2)} MB`);
console.log(`Saved: ${output}`);
console.log('Images extracted:', Object.keys(imageMap));
