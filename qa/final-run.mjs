import fs from 'node:fs/promises';
import {spawn} from 'node:child_process';
import {build} from './provenance.mjs';
await fs.writeFile('qa/evidence/build-identity.json',JSON.stringify(build,null,2));
for(const name of ['browser','admin-actions','admin-crud','shop','concurrency','realtime','http-boundaries','admin-filter']){
 console.log(`RUNNING ${name}`);
 const output=[];
 const code=await new Promise((resolve,reject)=>{const child=spawn(process.execPath,[`qa/${name}.mjs`],{windowsHide:true});child.stdout.on('data',b=>output.push(b));child.stderr.on('data',b=>output.push(b));child.on('error',reject);child.on('exit',resolve);});
 await fs.writeFile(`qa/evidence/${name}.log`,Buffer.concat(output));
 console.log(`${name}: process ${code}`);
 if(code!==0)throw new Error(`${name} failed; inspect its log`);
 const rows=JSON.parse(await fs.readFile(`qa/evidence/${name}.json`,'utf8'));
 const failures=rows.filter(r=>r.status!=='Đạt');
 console.log(`${name}: ${rows.length} checks, ${failures.length} failed`);
 if(failures.length)throw new Error(JSON.stringify(failures));
 await fs.writeFile(`qa/evidence/${name}.json`,JSON.stringify(rows.map(r=>({...r,build})),null,2));
}
console.log('Final Playwright regression completed.');
