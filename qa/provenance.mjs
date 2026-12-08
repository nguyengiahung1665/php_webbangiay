import fs from 'node:fs/promises';
import path from 'node:path';
import {createHash} from 'node:crypto';
const files=[];
async function walk(dir){for(const entry of await fs.readdir(dir,{withFileTypes:true})){if(entry.name==='cache')continue;const p=path.join(dir,entry.name);if(entry.isDirectory())await walk(p);else files.push(p);}}
for(const dir of ['app','bootstrap','config','database','resources','routes'])await walk(dir);
files.push('composer.json','composer.lock','package.json','package-lock.json','vite.config.js');
const hash=createHash('sha256');
for(const file of files.sort()){hash.update(file.replaceAll('\\','/'));hash.update(await fs.readFile(file));}
export const build={source_sha256:hash.digest('hex'),frontend_manifest_sha256:createHash('sha256').update(await fs.readFile('public/build/manifest.json')).digest('hex')};
