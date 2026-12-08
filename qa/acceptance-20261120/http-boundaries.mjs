import fs from 'node:fs/promises';
import assert from 'node:assert/strict';
import {request} from 'playwright';
import {build} from '../provenance.mjs';
const api=await request.newContext({baseURL:'http://127.0.0.1:8091'});
const home=await api.get('/');const html=await home.text();const csrf=html.match(/name="csrf-token" content="([^"]+)"/)[1];
const rows=[];
for(const [length,status]of [[0,422],[501,422],[500,503]]){
 const response=await api.post('/chatbot/message',{headers:{Accept:'application/json','X-CSRF-TOKEN':csrf},data:{message:'a'.repeat(length)}});const body=await response.json();
 const row={id:length===500?'TC_BOT_004':'TC_BOT_003',build,fixture:'Real HTTP; guest CSRF session; Gemini QA key intentionally empty',steps:`POST message length ${length}`,actual:{length,http:response.status(),json:body},status:'Đạt'};
 try{assert.equal(response.status(),status);if(length!==500)assert.ok(body.errors.message);}catch(e){row.status='Không đạt';row.error=e.message;}rows.push(row);
}
await api.dispose();await fs.writeFile('qa/acceptance-20261120/evidence/http-boundaries.json',JSON.stringify(rows,null,2));console.log(JSON.stringify(rows.map(r=>({id:r.id,length:r.actual.length,http:r.actual.http,status:r.status}))));
