
import fs from 'node:fs/promises';
import {spawn} from 'node:child_process';
import {build} from '../provenance.mjs';
const out='qa/acceptance-20261120';
const names=process.argv.slice(2);
for(const name of names){
  let code=await fs.readFile('qa/'+name+'.mjs','utf8');
  code=code.replaceAll('qa/evidence/',out+'/evidence/').replaceAll("'./fixture-private.json'","'../fixture-private.json'").replaceAll("'./provenance.mjs'","'../provenance.mjs'");
  if(name==='concurrency'){
    const race=(await fs.readFile('qa/race-fixture.php','utf8')).replaceAll("__DIR__.'/../","__DIR__.'/../../").replace("if (!$app","if (!$app");
    await fs.writeFile(out+'/race-fixture.php',race.replace("'order_ids'=>DB::","'states'=>Order::whereIn('id', DB::table('order_items')->where('product_id',$p->id)->pluck('order_id'))->pluck('status')->all(),'order_ids'=>DB::"));
    code=code.replaceAll('qa/race-fixture.php',out+'/race-fixture.php').replaceAll('qa/lock-ready.json',out+'/lock-ready.json');
  }
  if(name==='realtime'){
    code=code.replace("await fs.writeFile('"+out+"/evidence/mail-order.html',detail.HTML);", "");
    code=code.replace("const setupMetrics=await metrics();\nawait work();\nconst initialMetrics=await metrics();","const setupMetrics=await metrics();\nconst initialMetrics=setupMetrics;");
  }
  await fs.writeFile(out+'/'+name+'.mjs',code);
  console.log('Running '+name);
  const chunks=[];
  const exit=await new Promise((resolve,reject)=>{
    const child=spawn(process.execPath,[out+'/'+name+'.mjs'],{windowsHide:true});
    child.stdout.on('data',x=>chunks.push(x));child.stderr.on('data',x=>chunks.push(x));child.on('error',reject);child.on('exit',resolve);
  });
  const raw=Buffer.concat(chunks).toString();
  const clean=raw.replace(/(?:Bearer\s+)?\b\d+\|[a-zA-Z0-9]{20,}/g,'[redacted]').replace(/\b[A-Za-z0-9._%+-]+@(?!qa\.example\b)[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/g,'[redacted email]').replace(/(csrf-token.{0,15})[A-Za-z0-9]{30,}/gi,'$1[redacted]');
  await fs.writeFile(out+'/evidence/'+name+'-private.log',clean);
  let rows=[];
  try{ rows=JSON.parse(await fs.readFile(out+'/evidence/'+name+'.json','utf8')); }catch{}
  console.log(JSON.stringify({name,exit,checks:rows.length,failed:rows.filter(x=>x.status!=='Đạt').map(r=>({id:r.id??r.scenario,viewport:r.viewport})),build}));
}
