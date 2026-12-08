import assert from 'node:assert/strict';
import { randomBytes } from 'node:crypto';
import { execFileSync } from 'node:child_process';
import {base,mail,check,php,argv,sql,sqlQuote,fixtures as f,newReq,csrf,loginAPI,signIn,htmlForm,bearer,pathOnly} from './shared.mjs';

const A='CUSTOMER_A',B='CUSTOMER_B',D='ADMIN', G='GUEST', OPS='OPS_QA';
const script='qa/final-acceptance/run-tools/fixture.php';
const regs=[];
const req=async()=>{const c=await newReq();regs.push(c);return c;};
const mk=role=>php(script,'user',role);
const count=(table,where)=>Number(sql('SELECT COUNT(*) FROM '+table+' WHERE '+where));
const freshpass=()=>randomBytes(15).toString('hex');
const scope=(...actors)=>({actors,tool:'HTTP Playwright request / MySQL QA'});
const profile={name:'QA owner profile',phone:'0900000101',gender:'female',province_code:f.province,ward_code:f.ward,address_detail:'QA apartment'};
const json={Accept:'application/json'};
async function logged(account,role){
    const c=await req(),token=await signIn(c,role,account);
    return {c,token};
}
async function loginStatus(c,target='/thong-tin'){
    const response=await c.get(target,{maxRedirects:0});
    return [response.status(),pathOnly(response)];
}
async function resetMail(c,user) {
    const csrfToken=await csrf(c,'/quen-mat-khau');
    const response=await c.post('/quen-mat-khau',htmlForm(csrfToken,{email:user.email}));
    assert.equal(response.status(),302);
    for(let i=0;i<20;i++){
        const l=await (await fetch(mail+'/api/v1/search?query='+encodeURIComponent('to:'+user.email))).json();
        const msg=(l.messages||[]).find(m=>/Đặt lại mật khẩu/i.test(m.Subject));
        if(msg){
            const data=await (await fetch(mail+'/api/v1/message/'+msg.ID)).json();
            assert.ok(data.To.some(x=>x.Address===user.email));
            const link=data.HTML.match(/https?:\/\/[^" <]+\/dat-lai-mat-khau\/[^" <]+/)?.[0];
            assert.ok(link); const url=new URL(link.replaceAll('&amp;','&'));
            assert.equal(url.origin,base);
            return url;
        }
        await new Promise(r=>setTimeout(r,180));
    }
    assert.fail('Mailpit chưa nhận email reset QA');
}
async function submitReset(c,address,newPassword,email) {
    const token=await csrf(c,address.pathname+address.search);
    const data={token:address.pathname.split('/').at(-1),email,password:newPassword,password_confirmation:newPassword};
    return c.post('/dat-lai-mat-khau',{...htmlForm(token,data),headers:json,maxRedirects:0});
}
try {
    await check('account','FA-187','Đăng nhập A hai lần với context riêng, B độc lập, Bearer A tạo trước khi đăng nhập web',async seen=>{
        const a=mk(A),b=mk(B),first=await logged(a,A),other=await logged(b,B);
        const api=await loginAPI(first.c,A,a);
        const second=await logged(a,A);
        const old=await loginStatus(first.c),current=await loginStatus(second.c),control=await loginStatus(other.c);
        const token=await first.c.get('/api/profile',{headers:bearer(api),maxRedirects:0});
        seen.http=[old[0],current[0],control[0],token.status()];
        seen.sessionRows=count('sessions','user_id='+a.id);
        assert.deepEqual(seen.http,[302,200,200,200]);assert.equal(old[1],'/dang-nhap');
        assert.equal(seen.sessionRows,1);
    },scope(A,B));
    await check('account','FA-188','Đăng nhập có và không nhớ, làm session QA quá 120 phút rồi gọi trang riêng và logout',async seen=>{
        const no=mk(A),yes=mk(A),normal=await logged(no,A),keep=await req();
        const csrfToken=await csrf(keep);
        const resp=await keep.post('/dang-nhap',htmlForm(csrfToken,{email:yes.email,password:yes.password,remember:'1'}));
        assert.equal(resp.status(),302);
        assert.ok((await keep.storageState()).cookies.some(c=>c.name.startsWith('remember_web')));
        sql('UPDATE sessions SET last_activity=UNIX_TIMESTAMP()-8000 WHERE user_id IN ('+no.id+','+yes.id+')');
        const a=await loginStatus(normal.c),b=await loginStatus(keep);
        seen.expired=[a[0],b[0]];assert.equal(a[0],302);assert.equal(b[0],200);
        const fresh=await csrf(keep,'/thong-tin');
        const bye=await keep.post('/dang-xuat',htmlForm(fresh,{}));assert.equal(bye.status(),302);
        assert.equal((await loginStatus(keep))[0],302);
    },scope(A));
    await check('account','FA-189','Dùng email thật ở Mailpit cho đúng chủ, sai email, đã dùng và token quá 60 phút',async seen=>{
        const one=mk(A),other=mk(B),c=await req(),url=await resetMail(c,one);
        const expected=freshpass();
        const invalid=await submitReset(c,url,freshpass(),other.email);
        assert.equal(invalid.status(),302);
        assert.equal(count('password_reset_tokens','email='+sqlQuote(one.email)),1);
        const otherProof=await c.post('/api/login',{data:{email:other.email,password:other.password},headers:json});
        assert.equal(otherProof.status(),200);
        const successful=await submitReset(c,url,expected,one.email);assert.equal(successful.status(),302);assert.equal(pathOnly(successful),'/');
        assert.equal(count('password_reset_tokens','email='+sqlQuote(one.email)),0);
        let second=await req();const used=await submitReset(second,url,freshpass(),one.email);
        assert.equal(used.status(),302);assert.notEqual(pathOnly(used),'/');
        const expiredUser=mk(A),expiredClient=await req(),expired=await resetMail(expiredClient,expiredUser);
        assert.equal(php(script,'reset-age',expiredUser.email).aged,1);
        const outcome=await submitReset(expiredClient,expired,freshpass(),expiredUser.email);
        assert.equal(outcome.status(),302);assert.notEqual(pathOnly(outcome),'/');
        seen.invalidEmailNoMutation=true;seen.usedRejected=true;seen.expiredRejected=true;seen.passwordUpdated=(await c.post('/api/login',{data:{email:one.email,password:expected},headers:json})).status();
        assert.equal(seen.passwordUpdated,200);
    },scope(G));
    await check('account','FA-190','POST đăng ký web/API với trường is_admin/user_id ngoài danh sách cho phép',async seen=>{
        const roles=[];
        for(const channel of ['web','api']){
            const c=await req(),email='qa-register-security-'+randomBytes(7).toString('hex')+'@qa.test',password=freshpass();
            const pack={name:'QA auth test',email,password,password_confirmation:password,is_admin:1,user_id:f.accounts.ADMIN.id};
            const request=channel==='web'?await c.post('/dang-ky',htmlForm(await csrf(c,'/dang-ky'),pack)):await c.post('/api/register',{data:pack,headers:json});
            assert.equal(request.status(),channel==='web'?302:201);
            const role=sql('SELECT is_admin FROM users WHERE email='+sqlQuote(email));assert.equal(role,'0');
            if(channel==='api')await signIn(c,A,{email,password});
            const admin=await c.get('/admin',{maxRedirects:0});assert.equal(admin.status(),404);
            roles.push({channel,admin:admin.status(),createdRole:role});
        }
        seen.roles=roles;
    },scope(G));
    await check('account','FA-191','B cập nhật hồ sơ có gửi ID/email/quyền của A, truy vấn cả hai row trước/sau',async seen=>{
        const owner=mk(A), other=mk(B), session=await logged(other,B);
        const row=(id)=>sql('SELECT name,email,is_admin,phone,address FROM users WHERE id='+id);
        const first=row(owner.id);
        const r=await session.c.post('/thong-tin',htmlForm(session.token,{...profile,user_id:owner.id,email:owner.email,is_admin:1}));
        assert.equal(r.status(),302);assert.equal(row(owner.id),first);
        assert.equal(sql('SELECT is_admin FROM users WHERE id='+other.id),'0');
        assert.equal(sql('SELECT name FROM users WHERE id='+other.id),profile.name);
        assert.equal(sql('SELECT email FROM users WHERE id='+other.id),other.email);
        seen.ownerUnchanged=true;seen.updatedOnlyB=true;
    },scope(A,B));
    await check('account','FA-192','Cập nhật address qua PUT API và đọc profile web/API, so cột địa chỉ cấu trúc',async seen=>{
        const a=mk(A), session=await logged(a,A);
        const full=await session.c.post('/thong-tin',htmlForm(session.token,profile));assert.equal(full.status(),302);
        const t=await loginAPI(session.c,A,a);
        const before=sql('SELECT province_code,ward_code,address_detail FROM users WHERE id='+a.id);
        const update=await session.c.put('/api/profile',{headers:bearer(t),data:{name:profile.name,address:'QA updated by API'}});
        assert.equal(update.status(),200);
        const refreshed=await session.c.get('/api/profile',{headers:bearer(t)});
        assert.equal((await refreshed.json()).data.address,'QA updated by API');
        const after=sql('SELECT province_code,ward_code,address_detail FROM users WHERE id='+a.id);
        const web=await session.c.get('/thong-tin');assert.match(await web.text(),/QA apartment/);
        assert.equal(before,after);seen.structuredPreserved=true;seen.addressFieldUpdated=true;
    },scope(A,B));
    await check('account','FA-193','Hai token thực A, logout chỉ thu hồi một và kiểm admin token không thành phiên web',async seen=>{
        const user=mk(A), c=await logged(user,A), a1=await loginAPI(c.c,A,user), a2=await loginAPI(c.c,A,user);
        const revoke=await c.c.post('/api/logout',{headers:bearer(a1)});
        assert.equal(revoke.status(),200);
        const codes=await Promise.all([bearer(a1),bearer(a2),json].map(headers=>c.c.get('/api/profile',{headers,maxRedirects:0}).then(x=>x.status())));
        const admin=mk(D), d=await req(),dt=await loginAPI(d,D,admin);
        const api=await d.get('/api/profile',{headers:bearer(dt),maxRedirects:0});
        const web=await d.get('/admin',{headers:{...bearer(dt),Accept:'text/html'},maxRedirects:0}); const jsonWeb=await d.get('/admin',{headers:bearer(dt),maxRedirects:0});assert.equal(jsonWeb.status(),401);
        seen.customer=codes;seen.admin=[api.status(),web.status()];
        assert.deepEqual(codes,[401,200,401]);assert.equal((await api.json()).data.id,admin.id);
        assert.equal(web.status(),302);assert.equal(pathOnly(web),'/dang-nhap');
        assert.equal((await loginStatus(c.c))[0],200);
    },scope(A,D));
    await check('account','FA-218','Chạy php artisan inspire trong profile QA và đọc exit/output',async seen=>{
        const result=execFileSync('php',['artisan','inspire','--no-ansi'],argv).trim();
        assert.ok(result.length>0);seen.nonEmptyOutput=true;seen.exit=0;
    },scope(OPS));
    await check('account','FA-219','GET và HEAD liveness trên QA và kiểm MySQL VERSION, @@port và schema độc lập',async seen=>{
        const c=await req(), get=await c.get('/up'),head=await c.head('/up');
        seen.http=[get.status(),head.status()];seen.mysql=sql('SELECT VERSION(),@@port,DATABASE()');
        assert.deepEqual(seen.http,[200,200]);assert.equal((await head.body()).length,0);
        assert.match(seen.mysql,/3307\s+sneakershop_qa_final_acceptance/);
    },scope(G,OPS));
    await check('account','FA-220','Cookie XSRF của Sanctum, phiên web riêng và Bearer xác thực user',async seen=>{
        const c=await req(),guest=await c.get('/sanctum/csrf-cookie');
        assert.equal(guest.status(),204);
        seen.xsrf=(await c.storageState()).cookies.some(x=>x.name==='XSRF-TOKEN');
        const a=mk(A);await signIn(c,A,a);
        const missing=await c.get('/api/profile',{headers:json});
        const t=await loginAPI(c,A,a);const allowed=await c.get('/api/profile',{headers:bearer(t)});
        seen.http=[missing.status(),allowed.status()];assert.deepEqual(seen.http,[401,200]);
        assert.equal((await allowed.json()).data.id,a.id);
    },scope(G,A));
    await check('account','FA-222','Gọi 404/405/419/500 thật ở HTTP QA, tách HTML/JSON và kiểm không lộ config/stack',async seen=>{
        const a=await logged(mk(A),A),d=await logged(mk(D),D);
        const groups=[
            ['html',await a.c.get('/qa-unknown-page',{maxRedirects:0}),404],
            ['json',await a.c.get('/api/qa-unknown-page',{headers:json}),404],
            ['html',await a.c.post('/san-pham',{form:{},maxRedirects:0}),405],
            ['json',await a.c.post('/api/products',{headers:json,data:{}}),405],
            ['html',await a.c.post('/thong-tin',{form:{name:'QA no csrf'},maxRedirects:0}),419],
            ['json',await a.c.post('/thong-tin',{headers:json,data:{name:'QA no csrf'},maxRedirects:0}),419],
        ];
        const sampleName='QA exception format '+randomBytes(5).toString('hex');
        await d.c.post('/admin/danh-muc',htmlForm(d.token,{name:sampleName,status:1}));
        groups.push(['html',await d.c.post('/admin/danh-muc',htmlForm(d.token,{name:sampleName,status:1})),500]);
        // Deliberately use a malformed, non-exploitative data shape to exercise JSON error handling.
        groups.push(['json',await a.c.get('/api/products?search[]=shape',{headers:json}),500]);
        const observations=[];
        for(const [type,r,desired] of groups){
            const body=await r.text();observations.push([type,r.status()]);seen.responses=observations;
            assert.equal(r.status(),desired);
            assert.match(r.headers()['content-type'],type==='json'?/application\/json/:/text\/html/);
            assert.doesNotMatch(body,/SQLSTATE|Stack trace|DB_PASSWORD|REVERB_APP_SECRET|APP_KEY/i);
        }
    },scope(OPS,A));
} finally {for(const c of regs)await c.dispose();}
