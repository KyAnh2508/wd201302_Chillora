// [SHOP-9] Kỳ Anh | Kiểm tra đọc: 9 sản phẩm/trang, không trùng/mất, URL và bộ lọc, mobile.
const assert=require('node:assert/strict');const {chromium}=require('playwright-core');
const base=process.env.CHILLORA_TEST_URL?.replace(/\/$/,'');if(!base)throw Error('Cần CHILLORA_TEST_URL.');
(async()=>{const browser=await chromium.launch({headless:true,...(process.env.CHILLORA_CHROME_PATH?{executablePath:process.env.CHILLORA_CHROME_PATH}:{})});try{
 const p=await browser.newPage({viewport:{width:1440,height:1000}}),errors=[];p.on('pageerror',e=>errors.push(e.message));
 let visitNumber=0;
 const visit=async query=>{await p.goto(base+'/?qa-pagination='+ ++visitNumber +'#shop'+(query?'?'+query:''),{waitUntil:'domcontentloaded'});await p.locator('#filters').waitFor();};
 const ids=()=>p.locator('.product-photo').evaluateAll(nodes=>nodes.map(n=>Number(n.getAttribute('href').split('/')[1])));
 await visit('');const all=(await p.evaluate(()=>api('/products'))).products;assert.ok(all.length>9,'Cần catalog demo trên 9 sản phẩm.');
 const quick=p.getByRole('navigation',{name:'Chuyển trang nhanh',exact:true});
 const next=quick.getByRole('link',{name:'Trang sau',exact:true});
 assert.ok(await next.evaluate(el=>el.getBoundingClientRect().bottom<=innerHeight),'Nút chuyển trang trên phải thấy ngay ở desktop');
 await next.click();await p.waitForFunction(()=>document.querySelector('.shop-pagination [aria-current="page"]')?.textContent==='2');
 assert.deepEqual(await ids(),all.slice(9,18).map(p=>p.id));
 await quick.getByRole('link',{name:'Trang trước',exact:true}).click();await p.waitForFunction(()=>document.querySelector('.shop-pagination [aria-current="page"]')?.textContent==='1');
 const pages=Math.ceil(all.length/9),seen=[];
 const numbers=nav=>nav.locator('a:not(.pagination-arrow)').allTextContents();
 assert.deepEqual(await numbers(quick),pages>4?['1','2','3',String(pages)]:Array.from({length:pages},(_,i)=>String(i+1)));
 assert.equal(await next.textContent(),'›');
 const layout=await quick.evaluate(nav=>{const row=nav.querySelector('.pagination-links'),items=[...row.children],active=nav.querySelector('[aria-current="page"]');return{display:getComputedStyle(row).display,gap:parseFloat(getComputedStyle(row).gap),widths:items.map(el=>el.getBoundingClientRect().width),lefts:items.map(el=>el.getBoundingClientRect().left),background:getComputedStyle(active).backgroundColor};});
 assert.equal(layout.display,'flex');assert.ok(layout.gap>=3);assert.ok(layout.widths.every(w=>w>=32));assert.ok(layout.lefts.every((x,i)=>i===0||x>=layout.lefts[i-1]+layout.widths[i-1]+3));assert.notEqual(layout.background,'rgba(0, 0, 0, 0)');
 assert.match(await p.locator('link[rel=stylesheet]').getAttribute('href'),/^style\.css\?v=[a-f0-9]{12}$/);

 const samples=await p.evaluate(()=>[1,5,9].map(page=>{const el=document.createElement('div');el.innerHTML=shopPagination(new URLSearchParams(),page,9);return el.textContent.trim();}));
 assert.deepEqual(samples,['123…9›','‹1…456…9›','‹1…789']);
 for(let n=1;n<=pages;n++){
  if(n>1){await quick.getByRole('link',{name:'Trang sau',exact:true}).click();await p.waitForFunction(n=>document.querySelector('.shop-pagination [aria-current="page"]')?.textContent===String(n),n);}
  const shown=(await numbers(quick)).map(Number);
  assert.equal(shown[0],1);assert.equal(shown.at(-1),pages);assert.ok(shown.includes(n));assert.ok(shown.length<=5);
  assert.equal(await quick.locator('[aria-current="page"]').count(),1);
  assert.equal(await quick.locator('[rel="prev"]').count(),n>1?1:0);
  assert.equal(await quick.locator('[rel="next"]').count(),n<pages?1:0);
  assert.deepEqual(await numbers(quick),await numbers(p.getByRole('navigation',{name:'Phân trang sản phẩm',exact:true})));
  const actual=await ids();assert.deepEqual(actual,all.slice((n-1)*9,n*9).map(p=>p.id));seen.push(...actual);
 }
 assert.equal(new Set(seen).size,all.length);assert.deepEqual(seen,all.map(p=>p.id));assert.equal(await quick.locator('[rel="next"]').count(),0);
 await quick.locator('[rel="prev"]').click();await p.waitForFunction(n=>document.querySelector('.shop-pagination [aria-current="page"]')?.textContent===String(n),pages-1);
 const previous=await ids();await p.reload({waitUntil:'domcontentloaded'});await p.locator('#filters').waitFor();assert.deepEqual(await ids(),previous);
 await p.locator('#sort').selectOption('high');await p.waitForFunction(()=>!new URLSearchParams(location.hash.split('?')[1]).has('page')&&document.querySelector('.shop-pagination [aria-current="page"]')?.textContent==='1'&&document.querySelector('#app').getAttribute('aria-busy')==='false');
 const sorted=(await p.evaluate(()=>api('/products?sort=high'))).products;assert.deepEqual(await ids(),sorted.slice(0,9).map(p=>p.id));
 await quick.getByRole('link',{name:'Trang 2',exact:true}).click();await p.waitForFunction(()=>document.querySelector('.shop-pagination [aria-current="page"]')?.textContent==='2');assert.equal(new URLSearchParams(new URL(p.url()).hash.split('?')[1]).get('sort'),'high');
 await p.locator('#filter-q').fill('Dixit');await p.locator('#filters button[type=submit]').click();await p.waitForFunction(()=>document.querySelector('#filter-q')?.value==='Dixit'&&document.querySelector('#app').getAttribute('aria-busy')==='false'&&document.querySelectorAll('.product-name').length>0&&[...document.querySelectorAll('.product-name')].every(n=>n.textContent.toLowerCase().includes('dixit')));assert.ok((await ids()).length<=9);assert.equal(await p.locator('.shop-pagination').count(),0);assert.ok(!p.url().includes('page='));
 await p.locator('#filter-q').fill('QA-NO-MATCH-PAGINATION');await p.locator('#filters button[type=submit]').click();await p.getByText('Không tìm thấy sản phẩm phù hợp.',{exact:true}).waitFor();assert.equal(await p.locator('.shop-pagination').count(),0);
 await visit('page=999');assert.equal(new URLSearchParams(new URL(p.url()).hash.split('?')[1]).get('page'),String(pages));assert.deepEqual(await ids(),all.slice((pages-1)*9).map(p=>p.id));
 for(const invalid of ['0','-2','abc']){await visit('page='+invalid);assert.deepEqual(await ids(),all.slice(0,9).map(p=>p.id));}
 await visit('category=6&page=99');assert.ok((await ids()).length<=9);assert.equal(await p.locator('#filter-category').inputValue(),'6');
 await p.evaluate(ids=>localStorage.setItem('br_wish',JSON.stringify(ids)),all.slice(0,14).map(p=>p.id));await p.reload({waitUntil:'domcontentloaded'});await p.locator('#filters').waitFor();await visit('wish=1');assert.equal((await ids()).length,9);await quick.getByRole('link',{name:'Trang 2',exact:true}).click();await p.waitForFunction(()=>document.querySelectorAll('.product').length===5);assert.ok(p.url().includes('wish=1'));
 await visit('page=2');await p.setViewportSize({width:390,height:844});assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
 const positions=await quick.locator('.pagination-links>*').evaluateAll(nodes=>nodes.map(n=>({top:n.getBoundingClientRect().top,left:n.getBoundingClientRect().left,right:n.getBoundingClientRect().right})));
 assert.equal(new Set(positions.map(p=>p.top)).size,1,'Mobile: nút nằm trên một hàng');assert.ok(positions.every(p=>p.left>=0&&p.right<=390));
 assert.deepEqual(errors,[]);console.log(`PASS: ${all.length} sản phẩm / ${pages} trang; mỗi trang <=9, không trùng/mất; prev/next, reload, sort/filter/wish và URL sai; mobile.`);
}finally{await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
