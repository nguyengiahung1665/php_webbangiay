import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {spawn, execFileSync} from 'node:child_process';

const repo = process.cwd();
const old = path.join(process.env.TEMP, 'sneakershop-final-acceptance-qa');
const previous = path.join(old, 'after-fix');
const retry = process.argv.includes('--isolated-retry');
const classic = process.argv.includes('--classic');
const suffix = classic ? '-classic' : (retry ? '-retry' : '');
const schema = 'sneakershop_upgrade_regression'+suffix.replace('-','_');
const runtime = path.join(process.env.TEMP, 'sneakershop-upgrade-regression'+suffix);
const evidence = path.resolve('qa/upgrade/evidence/regression'+suffix);
const httpPorts = classic ? [8201,8203] : [8099,8183];
const mailPort = classic ? 8206 : 8106;
const smtpPort = classic ? 1226 : 1126;
const classicNames = ['smoke','navigation','catalog','catalog-followup','catalog-matrix','shop','price','cart-flows',
    'accounts-retry','password-flow','admin-filter','admin-actions','admin-crud','review-gallery',
    'dashboard-orders','final-ui','last-checks','last-targeted','admin-last-final','supplement','chatbot-ui',
    'mailto','concurrency','http-boundaries'];
const originalRunners = path.resolve('qa/final-acceptance-after-fix/run-tools');
const runners = path.join(runtime, 'runners');
const sql = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe';
const mysqlArgs = ['--no-defaults','--no-login-paths','--protocol=TCP','--default-character-set=utf8mb4',
    '--host=127.0.0.1','--port=3307','--user=root','-r','-N','-B'];
const sqlRead = (query) => execFileSync(sql, [...mysqlArgs, '-e', query], {encoding:'utf8', windowsHide:true}).trim();
assert.equal(path.resolve(sqlRead('SELECT @@datadir')), path.resolve('qa/mysql-data'));
const run = async (name, executable, args, options={}) => {
    const output = [];
    const status = await new Promise((resolve, reject) => {
        const child = spawn(executable, args, {windowsHide:true, env:environment, ...options});
        child.stdout?.on('data', chunk => output.push(chunk));
        child.stderr?.on('data', chunk => output.push(chunk));
        child.on('error', reject);
        child.on('exit', resolve);
    });
    await fs.writeFile(path.join(evidence, name+'.log'), Buffer.concat(output));
    console.log(name+'='+status);
    return status;
};

await fs.mkdir(evidence, {recursive:true});
await fs.mkdir(runners, {recursive:true});
for (const folder of ['environment','public','storage/app/public','storage/framework/cache','storage/framework/views','storage/framework/sessions','storage/logs','execution']) {
    await fs.mkdir(path.join(runtime, folder), {recursive:true});
}
const historical = JSON.parse(await fs.readFile(path.join(previous,'runtime-env.json'),'utf8'));
assert.equal(historical.DB_DATABASE, 'sneakershop_qa_after_fix');
assert.equal(String(historical.DB_PORT), '3307');
assert.equal(historical.DB_HOST, '127.0.0.1');
assert.ok(!historical.DB_URL && !historical.DATABASE_URL);
const environment = {...process.env, ...historical, DB_DATABASE:schema, GEMINI_API_KEY:'',
    REVERB_APP_ID:'qa-local', REVERB_APP_KEY:'qa-local-key', REVERB_APP_SECRET:'qa-local-secret',
    REVERB_HOST:'127.0.0.1', REVERB_PORT:'8192', VITE_REVERB_PORT:'8192', VITE_REVERB_APP_KEY:'qa-local-key',
    REVERB_SERVER_HOST:'127.0.0.1', REVERB_SERVER_PORT:'8192',
    SNEAKER_FINAL_REPO:repo, SNEAKER_FINAL_RUNTIME:runtime, LARAVEL_STORAGE_PATH:path.join(runtime,'storage'),
    APP_URL:'http://127.0.0.1:'+httpPorts[0], SESSION_COOKIE:'sneaker_upgrade_regression'+suffix,
    MAIL_HOST:'127.0.0.1', MAIL_PORT:String(smtpPort),
};
for (const [key, file] of Object.entries({APP_CONFIG_CACHE:'config.php', APP_ROUTES_CACHE:'routes.php',
    APP_EVENTS_CACHE:'events.php', APP_SERVICES_CACHE:'services.php', APP_PACKAGES_CACHE:'packages.php'})) {
    environment[key] = path.join(runtime, 'execution', file);
}
for (const file of ['credentials.json','fixtures.json','artisan-qa.php','router.php']) {
    await fs.copyFile(path.join(previous,file), path.join(runtime,file));
}
const runtimeEnv = Object.fromEntries([...Object.keys(historical), 'REVERB_SERVER_HOST', 'REVERB_SERVER_PORT'].map(key=>[key,environment[key]]));
await fs.writeFile(path.join(runtime,'runtime-env.json'), JSON.stringify(runtimeEnv));
await fs.copyFile(path.join(previous,'execution/plan.json'),path.join(runtime,'execution/plan.json'));
const bootstrap = (await fs.readFile(path.join(previous,'bootstrap-qa.php'),'utf8'))
    .replaceAll('sneakershop_qa_after_fix',schema)
    .replace('/sneakershop-final-acceptance-qa/after-fix','/'+path.basename(runtime));
await fs.writeFile(path.join(runtime,'bootstrap-qa.php'), bootstrap);

const portable = p => p.split(path.sep).join('/');
for (const item of await fs.readdir(originalRunners)) {
    if (!item.endsWith('.mjs') && !item.endsWith('.php')) continue;
    let code = await fs.readFile(path.join(originalRunners,item),'utf8');
    code = code
        .replaceAll('qa/final-acceptance-after-fix/run-tools', portable(runners))
        .replaceAll("require('../../node_modules/playwright')", 'require('+JSON.stringify(path.resolve('qa/node_modules/playwright'))+')')
        .replaceAll("path.resolve('qa/final-acceptance-after-fix')", "path.resolve('qa/upgrade/evidence')")
        .replace("export const output = path.join(root, 'evidence');", 'export const output = '+JSON.stringify(evidence)+';')
        .replaceAll("path.join(process.env.TEMP, 'sneakershop-final-acceptance-qa','after-fix')", 'path.resolve('+JSON.stringify(runtime)+')')
        .replaceAll('sneakershop_qa_after_fix',schema)
        .replaceAll('8098','8192');
    if (item === 'fixture.php') code = code.replaceAll('sneakershop-final-acceptance-qa','sneakershop-upgrade-regression');
    await fs.writeFile(path.join(runners,item),code);
}

if (classic) {
    const original = path.join(previous,'execution/replay');
    const classicSuite = path.join(runtime,'execution/replay');
    await fs.mkdir(path.join(classicSuite,'evidence'),{recursive:true});
    await fs.writeFile(path.join(classicSuite,'env-private.ps1'), '# Sử dụng biến QA từ tiến trình cha.\n');
    await fs.cp(path.join(original,'inputs'),path.join(classicSuite,'inputs'),{recursive:true});
    for (const item of await fs.readdir(original)) {
        if (!item.endsWith('.php') && !classicNames.includes(item.replace(/\.mjs$/,'')) && item !== 'upload-fixture.png') continue;
        const from = path.join(original,item);
        const into = path.join(classicSuite,item);
        if (!item.endsWith('.php') && !item.endsWith('.mjs')) {
            await fs.copyFile(from,into);
            continue;
        }
        let code = await fs.readFile(from,'utf8');
        assert.ok(!/\b(?:db:wipe|migrate:fresh|DROP DATABASE)\b/i.test(code), item);
        code = code.replaceAll(portable(previous),portable(runtime))
            .replaceAll(JSON.stringify(previous).slice(1,-1),JSON.stringify(runtime).slice(1,-1))
            .replaceAll('sneakershop_qa_after_fix',schema)
            .replaceAll('http://127.0.0.1:8000','http://127.0.0.1:'+httpPorts[0])
            .replaceAll('http://127.0.0.1:8099','http://127.0.0.1:'+httpPorts[0])
            .replaceAll('http://127.0.0.1:8183','http://127.0.0.1:'+httpPorts[1])
            .replaceAll('http://127.0.0.1:8106','http://127.0.0.1:'+mailPort);
        await fs.writeFile(into,code);
    }
}

await fs.cp('public/build', path.join(runtime,'public/build'), {recursive:true});
await fs.cp('public/images', path.join(runtime,'public/images'), {recursive:true});
const olderMedia = path.join(previous,'storage/app/public');
try { await fs.cp(olderMedia, path.join(runtime,'storage/app/public'), {recursive:true}); } catch (error) { if (error.code !== 'ENOENT') throw error; }
try { await fs.symlink(path.join(runtime,'storage/app/public'), path.join(runtime,'public/storage'), 'junction'); }
catch (error) { if (error.code !== 'EEXIST') throw error; }

const initial = !process.argv.includes('--reuse');
if (initial) {
    assert.equal(sqlRead("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='"+schema+"'"),'0');
    const dump = await fs.readFile(path.join(old,'baseline-after-fix.sql'));
    assert.ok(!/^\s*(?:USE|CREATE\s+DATABASE|DROP\s+DATABASE)\b/gmi.test(dump.toString()));
    sqlRead('CREATE DATABASE '+schema+' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    execFileSync(sql, [...mysqlArgs, '--database='+schema], {input:dump, windowsHide:true, stdio:['pipe','ignore','pipe']});
    assert.equal(await run('migration','php',[path.join(runtime,'artisan-qa.php'),'migrate','--no-interaction']), 0);
}
const initialMigration = await fs.readFile(path.join(evidence,'migration.log')).catch(() => Buffer.from('QA nâng cấp'));
await fs.writeFile(path.join(runtime,'execution/migration.out'), initialMigration);

const servers = [];
function service(name, executable, args) {
    const child = spawn(executable, args, {env:environment, windowsHide:true});
    child.stdout.resume();
    child.stderr.resume();
    child.on('error', error => console.log(name+' unavailable '+error.code));
    servers.push(child);
}
try {
    for (const port of httpPorts) {
        service('http'+port, 'php', ['-S','127.0.0.1:'+port,'-t',path.join(runtime,'public'),path.join(runtime,'router.php')]);
    }
    service('mailpit','C:/laragon/bin/mailpit/1.22.3/mailpit.exe',
        ['--listen=127.0.0.1:'+mailPort,'--smtp=127.0.0.1:'+smtpPort,'--database='+path.join(runtime,'mailpit.db')]);
    if (!classic) service('reverb','php',[path.join(runtime,'artisan-qa.php'),'reverb:start','--host=127.0.0.1','--port=8192']);
    if (process.argv.includes('bot') || process.argv.includes('http-tail')) {
        const mock = (await fs.readFile(path.join(previous, 'mock-router.php'), 'utf8')).replaceAll('sneakershop_qa_after_fix', schema);
        await fs.writeFile(path.join(runtime, 'mock-router.php'), mock);
        const fault = path.join(runtime,'execution','regular-not-a-directory');
        const existing = await fs.stat(fault).catch(error=>error.code==='ENOENT' ? null : Promise.reject(error));
        if (existing?.isDirectory()) await fs.rename(fault,fault+'-old-'+Date.now());
        await fs.writeFile(fault,'Đường dẫn file dùng để kiểm thử lỗi lưu ảnh tại QA.');
        service('mock','php',['-S','127.0.0.1:8140','-t',path.join(runtime,'public'),path.join(runtime,'mock-router.php')]);
    }
    if (retry || classic) service('worker','php',[path.join(runtime,'artisan-qa.php'),'queue:work','--sleep=1','--tries=1','--timeout=30']);
    await new Promise(resolve=>setTimeout(resolve,2200));
    const proof = await Promise.all(httpPorts.map(async port => {
        const response = await fetch('http://127.0.0.1:'+port+'/__qa-run-check',{signal:AbortSignal.timeout(8000)});
        assert.equal(response.status,200);
        const detail = await response.json();
        assert.equal(detail.schema,schema);
        assert.equal(detail.port,3307);
        return detail;
    }));
    assert.notEqual(proof[0].pid,proof[1].pid);
    await fs.writeFile(path.join(evidence,'connection.json'),JSON.stringify(proof,null,2));
    const requested = process.argv.slice(2).filter(arg=>!['--reuse','--isolated-retry','--classic'].includes(arg));
    const suites = requested.length ? requested : classic ? classicNames : ['ui','catalog','contracts','targeted','commerce','admin-extra','accounts-extra',
        'flow-gaps','gaps','second-flow-gaps','commerce-tail','browser-tail','storage','realtime','realtime-auth','realtime-recovery','mailto-tail'];
    const suiteRoot = classic ? path.join(runtime,'execution/replay') : runners;
    if (classic) assert.equal(await run('fixtures','php',[path.join(suiteRoot,'fixture-private.php')]),0);
    for (const suite of suites) {
        assert.match(suite,/^[a-z-]+$/);
        if (retry && suite === 'bot') assert.equal(await run('ai-fixture','php',['qa/upgrade/seed-ai-catalog.php']),0);
        const testFile = suite === 'ui-emails' ? 'ui.mjs' : suite+'.mjs';
        const extra = suite === 'ops-after-fix' ? ['seed'] : (suite === 'ui-emails' ? ['emails'] : []);
        await run(suite,'node',[path.join(suiteRoot,testFile), ...extra]);
        if (classic) {
            const result = path.join(suiteRoot,'evidence',suite+'.json');
            try { await fs.copyFile(result,path.join(evidence,suite+'.json')); }
            catch (error) { if (error.code !== 'ENOENT') throw error; }
        }
    }
} finally {
    for (const server of servers) server.kill();
}
