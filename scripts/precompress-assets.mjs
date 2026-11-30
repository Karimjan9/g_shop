import {readdir, readFile, writeFile} from 'node:fs/promises';
import {join} from 'node:path';
import {gzipSync} from 'node:zlib';
import {fileURLToPath} from 'node:url';

// Only public, fingerprinted build files: never compress personalized HTML.
const directory = new URL('../public/build/', import.meta.url);
let files = 0, originalBytes = 0, compressedBytes = 0;
async function compress(folder) {
    for (const entry of await readdir(folder, {withFileTypes:true})) {
        const file = join(folder, entry.name);
        if (entry.isDirectory()) { await compress(file); continue; }
        if (!entry.isFile() || !/\.(?:css|js|svg|json)$/.test(entry.name)) continue;
        const original = await readFile(file);
        if (original.length < 1024) continue;
        const compressed = gzipSync(original, {level:9});
        if (compressed.length >= original.length) continue;
        await writeFile(file + '.gz', compressed);
        files++; originalBytes += original.length; compressedBytes += compressed.length;
    }
}
await compress(fileURLToPath(directory));
console.log(JSON.stringify({precompressedAssets:files,originalBytes,compressedBytes}));
