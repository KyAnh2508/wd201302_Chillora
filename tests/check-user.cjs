// [GD3-43] Phụ trách: Kỳ Anh | Kiểm tra trình duyệt User và tích hợp Admin trên CSDL kiểm thử riêng.
// CHILLORA_WRITE_TESTS=1 cho phép tạo tài khoản/đơn/đánh giá giả; xem docs/features/kiem-thu-user.md.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright-core');
const base = process.env.CHILLORA_TEST_URL?.replace(/\/$/, '');
if (!base) throw Error('Cần CHILLORA_TEST_URL trỏ tới bản kiểm thử.');
const writes = process.env.CHILLORA_WRITE_TESTS === '1';
const screenshots = process.env.CHILLORA_SCREENSHOTS;
const apiPath = request => (new URL(request.url()).searchParams.get('path') || '').split('?')[0];
async function fit(page) {
 assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false, 'Trang bị tràn ngang');
 assert.ok(await page.locator('.product-photo img').evaluateAll(imgs => imgs.every(img => img.clientHeight <= img.parentElement.clientHeight && img.clientWidth <= img.parentElement.clientWidth)), 'Ảnh hộp game tràn khung');
}
async function shot(page, name) {
  if (!screenshots) return;
  fs.mkdirSync(screenshots, {recursive:true});
  await page.screenshot({path:path.join(screenshots, name+'.png'),fullPage:true});
}
(async () => {
 const browser = await chromium.launch({headless:true,...(process.env.CHILLORA_CHROME_PATH ? {executablePath:process.env.CHILLORA_CHROME_PATH} : {})});
 try {
  const context = await browser.newContext({viewport:{width:1440,height:1000}}), page = await context.newPage();
  const errors=[];
  page.setDefaultTimeout(12000);page.on('pageerror',e=>errors.push(e.message));
  await page.goto(base+'/');await page.locator('.product').first().waitFor();
  const name=await page.locator('.product-name').first().textContent(), productLink=await page.locator('.product-photo').first().getAttribute('href');
  assert.equal(await page.locator('.hero').count(),1);await fit(page);await shot(page,'home');
  await page.locator('.category').first().click();await page.locator('#filters').waitFor();
  assert.notEqual(await page.locator('#filter-category').inputValue(),'');
  await page.goto(base+'/#shop');await page.waitForFunction(()=>document.querySelector('#filter-category')?.value==='');
  await page.locator('#filter-q').fill(name);await page.locator('#filters button[type="submit"]').click();
  await page.waitForFunction(query => document.querySelector('#filter-q')?.value === query && document.querySelector('#app')?.getAttribute('aria-busy') === 'false' && document.querySelectorAll('.product').length > 0 && [...document.querySelectorAll('.product-name')].every(node => node.textContent.toLowerCase().includes(query.toLowerCase())), name);
  await page.locator('#sort').selectOption('high');await page.locator('#sort option[value="high"]:checked').waitFor({state:'attached'});
  await page.locator('#filter-q').fill('QA-no-match-987654321');await page.locator('#filters button[type="submit"]').click();
  await page.getByText('Không tìm thấy sản phẩm phù hợp.',{exact:true}).waitFor();
  await page.goto(base+'/'+productLink);await page.locator('.detail h1').waitFor();assert.equal(await page.title(),name+' — Chillora');
  await page.goto(base+'/#product/99999999');await page.locator('[data-act="reload-view"]').waitFor();
  await page.goto(base+'/#cart');await page.getByText('Giỏ hàng của bạn đang trống.',{exact:true}).waitFor();
  await page.goto(base+'/#shop');await page.locator('#filters').waitFor();
  // Phản hồi trang cũ bị giữ lại cho tới khi đã chuyển về trang chủ.
  let release, reached;
  const held=new Promise(r=>release=r), started=new Promise(r=>reached=r);
  const delayed=async route=>{if(apiPath(route.request())!=='/api/products')return route.continue();const response=await route.fetch();reached();await held;await route.fulfill({response});};
  await page.route('**/api.php?*',delayed);await page.goto(base+'/#shop?q='+encodeURIComponent(name));await started;
  assert.equal(await page.locator('#app').getAttribute('aria-busy'),'true');
  await page.locator('.header nav a[href="#home"]').click();await page.locator('.hero').waitFor();release();await page.unrouteAll({behavior:'wait'});
  assert.equal(await page.locator('.hero').count(),1);
  console.log('PASS: View trang chủ/sản phẩm/chi tiết; lọc/sắp xếp/rỗng/ID sai; phản hồi chậm.');
  if (writes) {
   const email='userqa'+Date.now()+'@chillora.test';
   await page.goto(base+'/'+productLink);await page.locator('[data-act="detail-add"]').click();
   await page.locator('#cartBtn').click();await page.locator('.cart-line').waitFor();
   await page.locator('.cart-line [data-act="add"]').click();await page.waitForFunction(()=>document.querySelector('.cart-line .qty span')?.textContent==='2');
   await page.locator('.cart-line [data-act="minus"]').click();await page.waitForFunction(()=>document.querySelector('.cart-line .qty span')?.textContent==='1');
   await page.locator('[data-act="open-coupons"]').click();await page.getByRole('radio',{name:'Chọn mã CHILL10',exact:true}).check();await page.locator('#confirmCoupon').click();
   await page.waitForFunction(()=>document.querySelector('#couponFeedback')?.textContent.includes('Đã áp dụng'));
   await page.getByRole('link',{name:'Đặt hàng',exact:true}).click();await page.locator('#authForm').waitFor();
   await page.locator('[data-act="auth-switch"]').click();await page.locator('#f-name').fill('QA User');await page.locator('#f-email').fill(email);await page.locator('#f-password').fill('ChilloraQa2026');
   await page.locator('#authForm button').click();await page.locator('#checkoutForm').waitFor();
   await page.waitForFunction(()=>document.querySelector('#couponFeedback')?.textContent.includes('Đã áp dụng'));
   await page.locator('#f-phone').fill('abc');await page.locator('#checkoutForm button[type="submit"]').click();
   await page.getByText('Vui lòng nhập họ tên và số điện thoại hợp lệ.',{exact:true}).waitFor();
   await page.locator('#f-phone').fill('0901234567');await page.locator('#orderNote').fill('<img src=x onerror=alert(1)> QA ghi chú');
   let simulated=false, posts=0;
   const conflict=async route=>{if(apiPath(route.request())==='/api/orders'&&route.request().method()==='POST'){posts++;if(!simulated){simulated=true;return route.fulfill({status:409,contentType:'application/json',body:JSON.stringify({error:'Giá đã thay đổi.'})});}}return route.continue();};
   await page.route('**/api.php?*',conflict);await page.locator('#checkoutForm button[type="submit"]').click();
   await page.getByText('Giá hoặc ưu đãi đã thay đổi. Kiểm tra tổng tiền mới rồi xác nhận lại.',{exact:true}).waitFor();
   assert.equal(await page.locator('#f-phone').inputValue(),'0901234567');assert.match(await page.locator('#orderNote').inputValue(),/QA ghi chú/);
   await page.waitForFunction(()=>document.querySelector('#couponFeedback')?.textContent.includes('Đã áp dụng'));
   await page.evaluate(()=>{const b=document.querySelector('#checkoutForm button[type="submit"]');b.click();b.click();});
   await page.getByRole('heading',{name:'Đặt hàng thành công.',exact:true}).waitFor();assert.equal(posts,2,'Không được gửi lặp khi bấm hai lần');
   const code=await page.locator('.form-narrow h2').textContent();await page.unroute('**/api.php?*',conflict);
   await page.getByRole('link',{name:'Đơn hàng của tôi',exact:true}).click();await page.locator('#myOrderSearch').waitFor();
   await page.locator('#myOrderSearch').fill(code);assert.equal(await page.locator('.account-order').count(),1);
   assert.equal(await page.locator('[data-act="review"]').count(),0);await page.locator('.account-order summary').click();
   assert.equal(await page.locator('img[src="x"]').count(),0);
   await page.locator('#myOrderStatus').selectOption('Hoàn tất');assert.equal(await page.locator('.account-order').count(),0);await page.locator('#myOrderStatus').selectOption('');
   const adminContext=await browser.newContext({viewport:{width:1440,height:1000}}), admin=await adminContext.newPage();
   admin.on('pageerror',e=>errors.push(e.message));await admin.goto(base+'/admin.php');await admin.locator('#loginForm input[name="email"]').fill('admin@chillora.local');await admin.locator('#loginForm input[name="password"]').fill('Chillora@2026');await admin.locator('#loginForm button').click();await admin.locator('.stats').waitFor();
   await admin.locator('.sidebar [data-key="orders"]').click();await admin.locator('#orderSearch').fill(code);await admin.locator('[data-act="order"]').click();await admin.locator('#a-status').waitFor();
   assert.equal(await admin.locator('img[src="x"]').count(),0);await shot(admin,'admin-order');
   await admin.locator('#a-status').selectOption('Đã xác nhận');await admin.locator('#editForm button[type="submit"]').click();await admin.waitForFunction(()=>!document.querySelector('#dialog').open);
   await admin.locator('#orderSearch').fill(code);await admin.locator('[data-act="order"]').click();await admin.locator('#a-status').waitFor();await admin.locator('#a-status').selectOption('Hoàn tất');await admin.locator('#editForm button[type="submit"]').click();await admin.waitForFunction(()=>!document.querySelector('#dialog').open);
   await page.reload();await page.locator('[data-act="review"]').click();await page.locator('#reviewContent').fill('QA sau mua');await page.locator('#reviewForm button').click();await page.waitForFunction(()=>!document.querySelector('#dialog').open);
   await page.locator('[data-act="review"]').filter({hasText:'Sửa'}).waitFor();
   await page.locator('#myOrderSearch').fill(code);await shot(page,'order-history');
   await admin.setViewportSize({width:390,height:844});await fit(admin);await shot(admin,'admin-mobile');
   console.log('PASS: giỏ → đăng ký → mã giảm → kiểm tra form/409 → tạo đúng 1 đơn → lịch sử → Admin hoàn tất → đánh giá; nội dung được escape.');
  } else console.log('SKIP luồng ghi dữ liệu (đặt CHILLORA_WRITE_TESTS=1 trên CSDL kiểm thử riêng).');
  await page.setViewportSize({width:390,height:844});
  for(const [hash,selector,name] of [['#home','.hero','home-mobile'],['#shop','#filters','shop-mobile'],[productLink,'.detail h1','detail-mobile'],['#cart','#app h1','cart-mobile'],['#account','#app h1','account-mobile']]){await page.goto(base+'/'+hash);await page.locator(selector).waitFor();await fit(page);await shot(page,name);}
  assert.deepEqual(errors,[]);console.log('PASS: responsive 390px, không có lỗi JavaScript.');
 } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exit(1);});
