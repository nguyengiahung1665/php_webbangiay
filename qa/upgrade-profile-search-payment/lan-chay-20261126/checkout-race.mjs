import assert from 'node:assert/strict';
import {randomUUID} from 'node:crypto';
import fs from 'node:fs/promises';

assert.equal(process.env.DB_DATABASE, 'sneakershop_upgrade_http');
assert.equal(process.env.DB_PORT, '3307');
const fixture = JSON.parse(await fs.readFile(new URL('./race-fixture.json', import.meta.url)));
const base = ['http://127.0.0.1:8205', 'http://127.0.0.1:8207'];
const request = (url, data, headers = {}) => fetch(url, {
    method:'POST', headers:{'Content-Type':'application/json', Accept:'application/json', ...headers},
    body: JSON.stringify(data), signal: AbortSignal.timeout(15000),
});
for (const role of Object.values(fixture.users)) {
    const response = await request(base[0]+'/api/login', {email:role.email,password:'Sneaker-QA-2026!'});
    assert.equal(response.status,200);
    role.token = (await response.json()).token;
    assert.ok(role.token);
}
async function place(role, server, key, method = role) {
    const user = fixture.users[role];
    const response = await request(base[server]+'/api/orders', {
        full_name:'Khách QA', email:user.email, phone:'0912345678', address:'Địa chỉ QA', payment_method:method,
    }, {Authorization:'Bearer '+user.token,'Idempotency-Key':key});
    const body = await response.json();
    return {method, status:response.status, id:body.data?.id ?? null, errors:Object.keys(body.errors??{})};
}
const stock = await Promise.all([place('cod',0,randomUUID()),place('bank_transfer',1,randomUUID())]);
assert.deepEqual(stock.map(x=>x.status).sort(),[201,422]);
assert.ok(stock.find(x=>x.status===422).errors.includes('cart'));
const key = randomUUID();
const repeated = await Promise.all([place('retry',0,key,'cod'),place('retry',1,key,'cod')]);
assert.deepEqual(repeated.map(x=>x.status),[201,201]);
assert.ok(repeated[0].id);
assert.equal(repeated[0].id,repeated[1].id);
await fs.writeFile(new URL('./checkout-race-http.json',import.meta.url),JSON.stringify({stock,repeated},null,2));