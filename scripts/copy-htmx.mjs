import { copyFile, mkdir } from 'node:fs/promises';

await mkdir('public/build', { recursive: true });
await copyFile('node_modules/htmx.org/dist/htmx.min.js', 'public/build/htmx.min.js');
