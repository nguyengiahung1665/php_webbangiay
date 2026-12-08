import fs from 'node:fs/promises';
import path from 'node:path';
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import assert from 'node:assert/strict';

const require = createRequire(import.meta.url);
export const { chromium, request } = require('../../node_modules/playwright');
export const base = 'http://127.0.0.1:8099';
export const second = 'http://127.0.0.1:8183';
export const live = base;
export const mail = 'http://127.0.0.1:8106';
export const root = path.resolve('qa/final-acceptance-after-fix');
export const runtime = path.join(process.env.TEMP, 'sneakershop-final-acceptance-qa','after-fix');
export const output = path.join(root, 'evidence');
export const credentials = JSON.parse(await fs.readFile(path.join(runtime,'credentials.json'),'utf8'));
export const fixtures = JSON.parse(await fs.readFile(path.join(runtime,'fixtures.json'),'utf8'));
export const env = JSON.parse(await fs.readFile(path.join(runtime,'runtime-env.json'),'utf8'));
const rawSecrets = [...Object.values(credentials).map(c => c.password), env.APP_KEY, env.REVERB_APP_SECRET];
for (const value of [base,second]) assert.ok(['http://127.0.0.1:8099','http://127.0.0.1:8183'].includes(value));
assert.equal(env.DB_HOST,'127.0.0.1');
assert.equal(env.DB_PORT,'3307');
assert.ok(!env.DB_URL&&!env.DATABASE_URL);
assert.equal(env.DB_DATABASE,'sneakershop_qa_after_fix');
const interop = await Promise.all([base,second].map(async host=>{
    const result=await fetch(host+'/__qa-run-check',{signal:AbortSignal.timeout(9000)});
    assert.equal(result.status,200);
    const detail=await result.json();assert.equal(detail.schema,env.DB_DATABASE);assert.equal(detail.port,3307);
    return detail.pid;
}));
assert.notEqual(interop[0],interop[1]);
export const vp = [[1440,900],[1024,768],[768,1024],[390,844],[320,568]];
export const browserOptions = {headless:true,executablePath:process.env.LOCALAPPDATA+'/ms-playwright/chromium-1243/chrome-win64/chrome.exe'};
export const people = Object.keys(credentials);
const childEnv = {...process.env,...env};
for (const key of Object.keys(env)) if (env[key]==='') delete childEnv[key];
export const argv = {encoding:'utf8',windowsHide:true,env:childEnv};
export const sqlQuote = s => "'" + String(s).replaceAll("'", "''") + "'";
export function sql(query) {
    return execFileSync('C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe', [
        '--no-defaults','--no-login-paths','--protocol=TCP','--default-character-set=utf8mb4','-h','127.0.0.1','-P','3307','-u','root','-N','-B','-D','sneakershop_qa_after_fix','-e',query,
    ],{encoding:'utf8',windowsHide:true,timeout:9000}).trim();
}
export function php(file,...args) {
    return JSON.parse(execFileSync('php',[file,...args],{...argv,timeout:25000}).trim());
}
export function clean(input) {
    let str = typeof input === 'string' ? input : JSON.stringify(input ?? '');
    for (const secret of rawSecrets) if (secret) str=str.replaceAll(secret,'[redacted]');
    return str.replace(/(name="csrf-token"\s+content=")[^"]+/gi,'$1[redacted]').replace(/\. Input:[\s\S]*$/,' [HTML omitted]').replace(/\u001b\[[0-9;]*m/g,'').replace(/\/dat-lai-mat-khau\/[a-zA-Z0-9]{16,}[^ "\n]*/g,'/dat-lai-mat-khau/[redacted]')
        .replace(/\b[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}\b/g,'[email QA]')
        .replace(/\b\d+\|[A-Za-z0-9]{24,}\b/g,'[bearer redacted]')
        .replace(/(["']?(?:password|token|signature)["']?\s*[:=]\s*["'])[^"']+(["'])/gi,'$1[redacted]$2');
}
export class Missing extends Error {}
export async function check(group,id,steps,run,opts={}) {
    const seen={};
    let status='Đạt', reason='';
    const started=new Date().toISOString();
    try { await run(seen); }
    catch(error) {
        status=error instanceof Missing ? 'Bị chặn' : error instanceof assert.AssertionError ? 'Không đạt' : 'Chưa chạy';
        if (opts.failureShot) { try { seen.capture=await opts.failureShot(); } catch {} }
        reason=clean(error.message).split('\n').slice(0,8).join('\n').slice(0,1400);
    }
    const str=clean(seen);
    await fs.appendFile(path.join(output,group+'.ndjson'),JSON.stringify({
        id,started,at:new Date().toISOString(),steps,status,reason,tool:opts.tool||group,
        actual:JSON.parse(str),viewport:opts.viewport||'',actors:opts.actors||[],artifact:opts.artifact||'',
    })+'\n','utf8');
    if(status!=='Đạt') console.log(id,opts.viewport||'',status,reason.split('\n')[0]);
    return status;
}
async function newReq() { return request.newContext({baseURL:base,timeout:14000}); }
export async function csrf(ctx,where='/dang-nhap') {
    const reply=await ctx.get(base+where); const html=await reply.text();
    const got=html.match(/name="csrf-token"\s+content="([^"]+)"/)?.[1];
    if(!got) throw new Error('Không có CSRF meta ở '+where+' HTTP '+reply.status());
    return got;
}
export async function signIn(ctx,actor,override=null) {
    const c=override||credentials[actor];
    const token=await csrf(ctx);
    const reply=await ctx.post(base+'/dang-nhap',{form:{email:c.email,password:c.password,_token:token},maxRedirects:0});
    if(reply.status()!==302||reply.headers().location?.includes('dang-nhap')) throw new Error('Không mở phiên QA '+actor+' HTTP '+reply.status());
    return await csrf(ctx,'/');
}
export async function loginAPI(ctx,actor,override=null) {
    const c=override||credentials[actor];
    const r=await ctx.post(base+'/api/login',{data:c,headers:{Accept:'application/json'}});
    assert.equal(r.status(),200);
    const j=await r.json();
    assert.match(j.token,/^\d+\|/);
    rawSecrets.push(j.token);
    return j.token;
}
export const bearer = token => ({Authorization:'Bearer '+token,Accept:'application/json'});
export const htmlForm=(c,data,maxRedirects=0)=>({form:{...data,_token:c},maxRedirects});
export function pathOnly(response) {
    const location=response.headers().location;
    return location?new URL(location,base).pathname:null;
}
export const qaId = role => fixtures.accounts[role].id;
export function grabRole(c) { return credentials[c]; }
export { newReq };
