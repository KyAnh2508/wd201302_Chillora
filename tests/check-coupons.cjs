// [VOUCHER-TK] Kỳ Anh | Kiểm thử hộp thoại: chọn nháp, áp dụng/hủy, điều kiện, phản hồi cũ, mobile.
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const base = process.env.CHILLORA_TEST_URL?.replace(/\/$/, '');
if (!base) throw Error('Cần CHILLORA_TEST_URL trỏ tới bản demo kiểm thử.');
(async () => {
 const browser = await chromium.launch({headless:true, ...(process.env.CHILLORA_CHROME_PATH ? {executablePath:process.env.CHILLORA_CHROME_PATH} : {})});
 try {
  const page = await browser.newPage({viewport:{width:1440,height:1100}}), errors = [];
  page.on('pageerror', e => errors.push(e.message));
  const ten = () => page.getByRole('radio',{name:'Chọn mã CHILL10',exact:true});
  const fifty = () => page.getByRole('radio',{name:'Chọn mã CHILL50',exact:true});
  const open = async () => {await page.locator('[data-act="open-coupons"]').click();await ten().waitFor();};
  const apply = async () => {await page.locator('#confirmCoupon').click();await page.locator('#dialog').waitFor({state:'hidden'});};
  await page.goto(base+'/#product/13');await page.locator('.detail h1').waitFor();
  await page.locator('[data-act="detail-add"]').click();await page.locator('#cartBtn').click();await page.locator('.cart-line').waitFor();
  assert.equal(await page.locator('aside h2').textContent(),'Đơn hàng');
  assert.equal(await page.locator('#couponChoices').count(),0,'Không trải danh sách mã trên giỏ');
  assert.equal(await page.locator('#couponInput').count(),0);
  await open();assert.ok(await ten().isDisabled());assert.ok(await page.locator('.voucher-card').count()>=2);
  assert.match(await page.locator('#couponChoices').textContent(),/Mỗi tài khoản dùng tối đa/);
  await page.getByRole('button',{name:'Hủy',exact:true}).click();
  const catalog = await page.evaluate(() => api('/catalog'));
  const unit = catalog.products.find(p=>p.id===13).price, qty = Math.ceil(500000/unit);
  const quoted = await page.evaluate(qty => api('/coupons/available','POST',{items:[{id:13,qty}],subtotal:1,user_id:999}),qty);
  assert.equal(quoted.subtotal,unit*qty);assert.equal(quoted.personalized,false);
  const forced = await page.evaluate(() => api('/coupons/check','POST',{code:'CHILL10',items:[{id:13,qty:1}],subtotal:99999999}).then(()=>200).catch(e=>e.status));assert.equal(forced,400);
  for(let n=1;n<qty;n++){await page.locator('.cart-line [data-act="add"]').click();await page.waitForFunction(n=>document.querySelector('.cart-line .qty span')?.textContent===String(n),n+1);}
  await open();await ten().check();assert.ok(await page.locator('#discountLine').isHidden(),'Chọn nháp không được áp mã');
  assert.match(await page.locator('#voucherSavings').textContent(),/Tiết kiệm/);
  await page.getByRole('button',{name:'Hủy',exact:true}).click();assert.ok(await page.locator('#discountLine').isHidden());
  await open();assert.ok(await page.locator('input[name="voucher"][value=""]').isChecked());await ten().check();await apply();
  assert.match(await page.locator('#couponFeedback').textContent(),/Đã áp dụng CHILL10/);assert.ok(await page.locator('#discountLine').isVisible());
  await open();await fifty().check();await page.getByRole('button',{name:'Hủy',exact:true}).click();assert.match(await page.locator('#couponSummary').textContent(),/CHILL10/);
  await open();assert.ok(await ten().isChecked());await fifty().check();await apply();assert.match(await page.locator('#couponSummary').textContent(),/CHILL50/);
  await open();await page.locator('input[name="voucher"][value=""]').check();await apply();assert.ok(await page.locator('#discountLine').isHidden());
  let release,reached;const held=new Promise(r=>release=r),started=new Promise(r=>reached=r);
  const delayed=async route=>{if(new URL(route.request().url()).searchParams.get('path')!=='/api/coupons/check')return route.continue();const response=await route.fetch();reached();await held;await route.fulfill({response});};
  await page.route('**/api.php?*',delayed);await open();await ten().check();await page.locator('#confirmCoupon').click();await started;
  await page.keyboard.press('Escape');await page.locator('#removeCoupon').click();release();await page.unrouteAll({behavior:'wait'});assert.ok(await page.locator('#discountLine').isHidden());
  await open();await ten().check();await apply();
  for(let n=qty;n>1;n--){await page.locator('.cart-line [data-act="minus"]').click();await page.waitForFunction(n=>document.querySelector('.cart-line .qty span')?.textContent===String(n),n-1);}
  await page.waitForFunction(()=>!JSON.parse(localStorage.getItem('chillora_coupon')));assert.ok(await page.locator('#discountLine').isHidden());
  const unavailable=route=>new URL(route.request().url()).searchParams.get('path')==='/api/coupons/available'?route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'Chưa tải được mã thử nghiệm.'})}):route.continue();
  await page.route('**/api.php?*',unavailable);await page.locator('[data-act="open-coupons"]').click();await page.locator('[data-act="retry-coupons"]').waitFor();
  await page.unroute('**/api.php?*',unavailable);await page.locator('[data-act="retry-coupons"]').click();await ten().waitFor();await page.keyboard.press('Escape');
  const empty=route=>new URL(route.request().url()).searchParams.get('path')==='/api/coupons/available'?route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({coupons:[],subtotal:unit,personalized:false})}):route.continue();
  await page.route('**/api.php?*',empty);await page.locator('[data-act="open-coupons"]').click();await page.getByText('Hiện chưa có mã giảm giá.',{exact:true}).waitFor();await page.keyboard.press('Escape');await page.unroute('**/api.php?*',empty);
  await page.setViewportSize({width:390,height:844});await open();assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  assert.ok(await page.locator('#confirmCoupon').evaluate(el=>{const r=el.getBoundingClientRect();return r.top>=0&&r.bottom<=innerHeight;}),'Nút áp dụng phải luôn thấy trên mobile');
  if(process.env.CHILLORA_SCREENSHOTS){const fs=require('node:fs');fs.mkdirSync(process.env.CHILLORA_SCREENSHOTS,{recursive:true});await page.screenshot({path:process.env.CHILLORA_SCREENSHOTS+'/voucher-mobile.png'});await page.setViewportSize({width:1440,height:1100});await page.screenshot({path:process.env.CHILLORA_SCREENSHOTS+'/voucher-desktop.png'});await page.keyboard.press('Escape');await page.screenshot({path:process.env.CHILLORA_SCREENSHOTS+'/cart-compact.png',fullPage:true});}
  assert.deepEqual(errors,[]);console.log('PASS: giỏ gọn; hộp thoại chọn nháp/áp dụng/hủy/đổi/bỏ mã; điều kiện; phản hồi cũ; lỗi/rỗng/tải lại; mobile.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
