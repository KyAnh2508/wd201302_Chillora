// [CHON-MA] Kỳ Anh | Kiểm thử trình duyệt giỏ mẫu: chọn/đổi/bỏ mã, thiếu điều kiện, tải lỗi và phản hồi cũ.
const assert = require('node:assert/strict');
const {chromium} = require('playwright-core');
const base = process.env.CHILLORA_TEST_URL?.replace(/\/$/, '');
if (!base) throw Error('Cần CHILLORA_TEST_URL trỏ tới bản demo kiểm thử.');
(async () => {
 const browser = await chromium.launch({headless:true, ...(process.env.CHILLORA_CHROME_PATH ? {executablePath:process.env.CHILLORA_CHROME_PATH} : {})});
 try {
  const page = await browser.newPage({viewport:{width:1440,height:1100}}), errors = [];
  page.on('pageerror', e => errors.push(e.message));
  await page.goto(base+'/#product/13');await page.locator('.detail h1').waitFor();
  await page.locator('[data-act="detail-add"]').click();await page.locator('#cartBtn').click();await page.locator('.cart-line').waitFor();
  const ten = '[data-act="choose-coupon"][data-code="CHILL10"]', fifty = '[data-act="choose-coupon"][data-code="CHILL50"]';
  await page.locator(ten).waitFor();assert.equal(await page.locator('aside h2').textContent(), 'Đơn hàng');
  assert.equal(await page.locator('#couponInput').count(),0);assert.ok(await page.locator('.coupon-option').count()>=2);
  assert.ok(await page.locator(ten).isDisabled());assert.match(await page.locator('.coupon-option').first().textContent(), /Đã dùng \d+\/\d+ lượt/);
  assert.match(await page.locator('.coupon-option').first().textContent(), /Đơn tối thiểu/);
  const catalog = await page.evaluate(() => api('/catalog'));
  const unit = catalog.products.find(p=>p.id===13).price, qty = Math.ceil(500000/unit);
  const quoted = await page.evaluate(qty => api('/coupons/available','POST',{items:[{id:13,qty}],subtotal:1}), qty);
  assert.equal(quoted.subtotal,unit*qty,'API phải tự tính giá, bỏ tổng tiền do trình duyệt gửi');
  assert.ok(quoted.coupons.find(c=>c.code==='CHILL10').eligible);
  const forced = await page.evaluate(() => api('/coupons/check','POST',{code:'CHILL10',items:[{id:13,qty:1}],subtotal:99999999}).then(()=>200).catch(e=>e.status));
  assert.equal(forced,400,'Bỏ qua nút khóa vẫn phải bị API từ chối khi thiếu điều kiện');
  for (let n=1; n<qty; n++) {await page.locator('.cart-line [data-act="add"]').click();await page.waitForFunction(n=>document.querySelector('.cart-line .qty span')?.textContent===String(n), n+1);}
  await page.locator(ten+':not(:disabled)').waitFor();await page.locator(ten).click();
  await page.waitForFunction(()=>document.querySelector('#couponFeedback')?.textContent.includes('Đã áp dụng CHILL10'));
  assert.equal(await page.locator(ten).getAttribute('aria-pressed'),'true');
  assert.ok(await page.locator('#discountLine').isVisible());
  await page.locator(fifty+':not(:disabled)').click();await page.waitForFunction(()=>document.querySelector('#couponFeedback')?.textContent.includes('Đã áp dụng CHILL50'));
  assert.equal(await page.locator('.is-selected').count(),1);assert.equal(await page.locator(fifty).getAttribute('aria-pressed'),'true');
  assert.equal(await page.locator('#discountValue').textContent(), '−'+new Intl.NumberFormat('vi-VN',{style:'currency',currency:'VND'}).format(50000));
  await page.locator('#removeCoupon').click();assert.ok(await page.locator('#discountLine').isHidden());assert.equal(await page.locator('.is-selected').count(),0);
  // Bỏ mã khi API đang chậm: phản hồi đến sau không được tự áp lại.
  let release, reached;
  const held = new Promise(r=>release=r), started = new Promise(r=>reached=r);
  const delayed = async route => {const path=new URL(route.request().url()).searchParams.get('path');if(path!=='/api/coupons/check')return route.continue();const response=await route.fetch();reached();await held;await route.fulfill({response});};
  await page.route('**/api.php?*', delayed);await page.locator(ten).click();await started;
  await page.locator('#removeCoupon').click();release();await page.unrouteAll({behavior:'wait'});
  assert.ok(await page.locator('#discountLine').isHidden());assert.equal(await page.locator('.is-selected').count(),0);
  await page.locator(ten+':not(:disabled)').click();await page.waitForFunction(()=>document.querySelector('#couponFeedback')?.textContent.includes('Đã áp dụng CHILL10'));
  for (let n=qty; n>1; n--) {await page.locator('.cart-line [data-act="minus"]').click();await page.waitForFunction(n=>document.querySelector('.cart-line .qty span')?.textContent===String(n), n-1);}
  await page.locator(ten).waitFor();await page.waitForFunction(()=>!JSON.parse(localStorage.getItem('chillora_coupon')));
  assert.ok(await page.locator(ten).isDisabled());assert.ok(await page.locator('#discountLine').isHidden());
  // Trạng thái lỗi và tải lại danh sách.
  const unavailable = route => new URL(route.request().url()).searchParams.get('path')==='/api/coupons/available' ? route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({error:'Chưa tải được mã thử nghiệm.'})}) : route.continue();
  await page.route('**/api.php?*',unavailable);await page.reload();await page.locator('[data-act="retry-coupons"]').waitFor();
  await page.unroute('**/api.php?*',unavailable);await page.locator('[data-act="retry-coupons"]').click();await page.locator(ten).waitFor();
  const empty = route => new URL(route.request().url()).searchParams.get('path')==='/api/coupons/available' ? route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({coupons:[],subtotal:unit})}) : route.continue();
  await page.route('**/api.php?*',empty);await page.reload();await page.getByText('Hiện chưa có mã giảm giá.',{exact:true}).waitFor();
  await page.unroute('**/api.php?*',empty);await page.reload();await page.locator(ten).waitFor();
  await page.setViewportSize({width:390,height:844});
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
  if(process.env.CHILLORA_SCREENSHOTS) {const fs=require('node:fs');fs.mkdirSync(process.env.CHILLORA_SCREENSHOTS,{recursive:true});await page.screenshot({path:process.env.CHILLORA_SCREENSHOTS+'/coupon-cart-mobile.png',fullPage:true});await page.setViewportSize({width:1440,height:1100});await page.screenshot({path:process.env.CHILLORA_SCREENSHOTS+'/coupon-cart-desktop.png',fullPage:true});}
  assert.deepEqual(errors,[]);
  console.log('PASS: Đơn hàng; danh sách/điều kiện/lượt dùng; chọn/đổi/bỏ mã; đổi số lượng tự kiểm tra lại; phản hồi chậm; lỗi/tải lại; mobile.');
 } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
