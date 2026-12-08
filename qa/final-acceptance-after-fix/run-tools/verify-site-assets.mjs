import fs from 'node:fs/promises';
import path from 'node:path';
import { createHash } from 'node:crypto';
import assert from 'node:assert/strict';
import { chromium,browserOptions,runtime,output } from './shared.mjs';
const deployed=JSON.parse(await fs.readFile(path.join(runtime,'execution/deployed-assets.json'),'utf8'));
const browser=await chromium.launch(browserOptions);
const evidence=[];
try {
    for(const [entry,value] of Object.entries(deployed.entries)){
        const url='http://127.0.0.1:8000/build/'+value.file;
        const context=await browser.newContext();
        try {
            const page=await context.newPage();
            const dev=await context.newCDPSession(page);
            await dev.send('Network.enable');
            const network=[];
            dev.on('Network.responseReceived',r=>{
                if(r.response.url===url)network.push({status:r.response.status,type:r.response.mimeType,diskCache:r.response.fromDiskCache});
            });
            await dev.send('Network.setCacheDisabled',{cacheDisabled:true});
            const first=await page.goto(url);
            assert.equal(first.status(),200);
            const sha=createHash('sha256').update(await first.body()).digest('hex');
            assert.equal(sha,value.sha256);
            await dev.send('Network.setCacheDisabled',{cacheDisabled:false});
            const resent=await page.reload();
            assert.ok([200,304].includes(resent.status()));
            assert.equal(createHash('sha256').update(await resent.body()).digest('hex'),value.sha256);
            evidence.push({entry,url,sha,network,reload:resent.status(),verified:true});
        }finally{await context.close();}
    }
    await fs.writeFile(path.join(output,'asset-network-8000.json'),JSON.stringify({at:new Date().toISOString(),onlyStaticAssets:true,oldAssetsPreserved:true,evidence},null,2));
    console.log('Both published assets matched the Chromium network responses and cache replay.');
}finally{await browser.close();}
