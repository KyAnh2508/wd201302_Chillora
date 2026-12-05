// [VI-MA] Kỳ Anh | API thật trên DB demo riêng: thưởng lần sau, ví, hoàn lượt, chống cộng/trừ lặp.
const assert=require('node:assert/strict');const {request}=require('playwright-core');
const base=process.env.CHILLORA_TEST_URL?.replace(/\/$/,'');
if(!base||process.env.CHILLORA_WRITE_TESTS!=='1')throw Error('Chỉ chạy với CHILLORA_TEST_URL và CHILLORA_WRITE_TESTS=1 trên DB test riêng.');
(async()=>{const contexts=[];
 async function client(){const context=await request.newContext();contexts.push(context);let csrf='';return async(path,method='GET',data,expected=200)=>{const url=new URL(base+'/api.php');url.searchParams.set('path','/api'+path);const response=await context.fetch(url.href,{method,headers:{'X-CSRF-Token':csrf},...(data===undefined?{}:{data})});const body=await response.json();if(body.csrf)csrf=body.csrf;assert.ok((Array.isArray(expected)?expected:[expected]).includes(response.status()),path+': '+JSON.stringify(body));return {...body,_status:response.status()};};}
 try {
  const admin=await client(),a=await client(),b=await client(),suffix=Date.now()+Math.random().toString(36).slice(2,5),code='QA-WALLET-'+suffix.toUpperCase();
  for(const call of [admin,a,b])await call('/me');
  await admin('/login','POST',{email:'admin@chillora.local',password:'Chillora@2026'});
  const email='wallet'+suffix+'@chillora.test',password='ChilloraQa2026';
  await a('/register','POST',{name:'QA Wallet A',email,password});await b('/register','POST',{name:'QA Wallet B',email:'other'+email,password});
  const rule={code,type:'fixed',value:10000,min:0,max:0,initial:0,earn_min:500000,earn_qty:2,active:1,start:'2020-01-01T00:00',end:'2036-01-01T00:00'};
  await admin('/admin/coupons','POST',rule);
  const catalog=(await a('/catalog')).products,p=catalog.find(p=>p.id===1),small=catalog.find(p=>p.id===13);
  async function balance(call,which=code){return(await call('/coupons/wallet')).coupons.find(c=>c.code===which).remaining;}
  async function order(call,coupon='',product=p,expected=200){const off=coupon===code?10000:coupon===code+'-NET'?400000:coupon===code+'-ONE'?10000:0;return call('/orders','POST',{name:'QA Wallet',email,phone:'0901234567',note:'Test ví riêng',items:[{id:product.id,qty:1}],coupon,expected_total:product.price-off},expected);}
  async function status(created,value){await admin('/admin/orders/'+created.id,'PUT',{status:value});}
  async function complete(created){await status(created,'Đã xác nhận');await status(created,'Hoàn tất');}
  assert.equal(await balance(a),0);assert.equal(await balance(b),0);
  await a('/coupons/check','POST',{code,items:[{id:p.id,qty:1}]},400);
  const earned=await order(a);assert.equal(await balance(a),0,'Đơn mới không tặng mã ngay');
  await status(earned,'Đã xác nhận');assert.equal(await balance(a),0,'Chưa hoàn tất không tặng mã');
  await status(earned,'Hoàn tất');assert.equal(await balance(a),2);assert.equal(await balance(b),0);
  await status(earned,'Hoàn tất');assert.equal(await balance(a),2,'Hoàn tất lặp không tặng trùng');
  const settings=(await admin('/admin/data')).coupons.find(c=>c.code===code);
  await admin('/admin/coupons','PUT',{...rule,id:settings.id,initial:99});assert.equal(await balance(a),2,'Đổi lượt ban đầu không cấp lại ví');assert.equal(await balance(b),0);await admin('/admin/coupons','PUT',{...rule,id:settings.id});
  const cancelled=await order(a,code);assert.equal(await balance(a),1);await status(cancelled,'Đã hủy');assert.equal(await balance(a),2);await status(cancelled,'Đã hủy');assert.equal(await balance(a),2,'Hủy lặp không hoàn trùng');
  const again=await order(a,code);assert.equal(await balance(a),1);await complete(again);assert.equal(await balance(a),3,'Dùng rồi vẫn có thể tích thêm, không có trần 1/100');
  await a('/orders','POST',{name:'QA Wallet',email,phone:'0901234567',note:'',items:[{id:p.id,qty:1}],coupon:code,expected_total:1},409);assert.equal(await balance(a),3,'Đơn lỗi không mất lượt');
  await complete(await order(a,'',small));assert.equal(await balance(a),3,'Đơn dưới mức không tặng mã');
  const rule2={...rule,code:code+'-NET',initial:1,value:400000,earn_qty:5};await admin('/admin/coupons','POST',rule2);
  const net=await order(a,rule2.code);assert.ok(p.price>=500000&&p.price-400000<500000);await complete(net);assert.equal(await balance(a,rule2.code),0,'Tính mức nhận theo tiền sau giảm');assert.equal(await balance(a),3);
  const one={...rule,code:code+'-ONE',initial:1,earn_min:0};await admin('/admin/coupons','POST',one);assert.equal(await balance(a,one.code),1);
  const a2=await client();await a2('/me');await a2('/login','POST',{email,password});
  const competing=await Promise.all([order(a,one.code,p,[200,400]),order(a2,one.code,p,[200,400])]);
  assert.deepEqual(competing.map(r=>r._status).sort(),[200,400]);assert.equal(await balance(a,one.code),0,'Hai phiên không chi vượt số dư');
  const never=await order(b);await status(never,'Đã hủy');assert.equal(await balance(b),0,'Đơn hủy không tặng mã');
  console.log('PASS: nhận thưởng sau hoàn tất; hai ví độc lập; số dư tích lũy; không tặng/hoàn trùng; không mất lượt khi lỗi; xét tổng sau giảm; hai phiên không chi vượt ví.');
 }finally{for(const context of contexts)await context.dispose();}
})().catch(error=>{console.error(error);process.exitCode=1;});
