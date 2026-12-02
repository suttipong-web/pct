import { cp, mkdir, stat } from 'node:fs/promises';
import { createWriteStream } from 'node:fs';
import { pipeline } from 'node:stream/promises';
import { Readable } from 'node:stream';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const target = path.join(root, 'public', 'vision');
const model = path.join(target, 'pose_landmarker_lite.task');
const url = 'https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_lite/float16/1/pose_landmarker_lite.task';

await mkdir(target, { recursive: true });
await cp(path.join(root, 'node_modules', '@mediapipe', 'tasks-vision', 'wasm'), path.join(target, 'wasm'), { recursive: true });

let present = false;
try {
    present = (await stat(model)).size === 5777746;
} catch (error) {
    if (error.code !== 'ENOENT') throw error;
}

if (!present) {
    console.log('Downloading the MediaPipe pose model...');
    const response = await fetch(url);
    if (!response.ok || !response.body) throw new Error(`Model download failed: HTTP ${response.status}`);
    const temporary = `${model}.download`;
    const { rename, rm } = await import('node:fs/promises');
    try {
        await pipeline(Readable.fromWeb(response.body), createWriteStream(temporary));
        if ((await stat(temporary)).size !== 5777746) throw new Error('Model download has an unexpected size.');
        await rename(temporary, model);
    } finally {
        await rm(temporary, { force: true });
    }
}
console.log('MediaPipe files are ready in public/vision.');
