// [VOUCHER-TK] Kỳ Anh | Test ghi dữ liệu CHỈ trên bản demo riêng: hai tài khoản, giới hạn riêng, hủy đơn trả lượt.
const assert=require('node:assert/strict');
const {request}=require('playwright-core');
const base=process.env.CHILLORA_TEST_URL?.replace(/\/$/,'');
if(!base||process.env.CHILLORA_WRITE_TESTS!=='1')throw Error('Cần CHILLORA_TEST_URL và CHILLORA_WRITE_TESTS=1 trên DB test riêng.');
(async()=>{
 const contexts=[];
 async function client(){const context=await request.newContext();contexts.push(context);let csrf='';return async(path,method='GET',data,expected=200)=>{const url=new URL(base+'/api.php');url.searchParams.set('path','/api'+path);const response=await context.fetch(url.href,{method,headers:{'X-CSRF-Token':csrf},...(data===undefined?{}:{data})});const body=await response.json();if(body.csrf)csrf=body.csrf;assert.equal(response.status(),expected,`${path}: ${JSON.stringify(body)}`);return body;};}
 try{
  const admin=await client(),a=await client(),b=await client(),suffix=Date.now()+Math.random().toString(36).slice(2,6),code='QA-TK-'+suffix.toUpperCase();
  for(const api of [admin,a,b])await api('/me');
  await admin('/login','POST',{email:'admin@chillora.local',password:'Chillora@2026'});
  const emailA='a'+suffix+'@chillora.test',emailB='b'+suffix+'@chillora.test';
  const userA=(await a('/register','POST',{name:'QA Account A',email:emailA,password:'ChilloraQa2026'})).user;
  const userB=(await b('/register','POST',{name:'QA Account B',email:emailB,password:'ChilloraQa2026'})).user;
  const coupon={code,type:'fixed',value:10000,min:0,max:0,limit:1,active:1,start:'2020-01-01T00:00',end:'2036-01-01T00:00'};
  await admin('/admin/coupons','POST',coupon);
  const p=(await a('/catalog')).products[0],items=[{id:p.id,qty:1}];
  async function option(api,extra={}){return(await api('/coupons/available','POST',{items,...extra})).coupons.find(c=>c.code===code);}
  for(const api of [a,b]){const c=await option(api);assert.equal(c.used,0);assert.equal(c.remaining,1);assert.equal(c.eligible,true);}
  const order=(api,email)=>api('/orders','POST',{name:'QA Coupon Account',email,phone:'0901234567',note:'Dữ liệu test riêng',items,coupon:code,expected_total:p.price-10000});
  const first=await order(a,emailA);
  const used=await option(a,{user_id:userB.id});assert.equal(used.used,1);assert.equal(used.remaining,0);assert.equal(used.eligible,false,'Không được giả ID người dùng để vượt lượt');
  await a('/coupons/check','POST',{code,items,user_id:userB.id},400);
  await a('/orders','POST',{name:'QA A',email:emailA,phone:'0901234567',note:'',items,coupon:code,expected_total:p.price-10000},400);
  const fresh=await option(b);assert.equal(fresh.used,0);assert.equal(fresh.eligible,true);await order(b,emailB);
  const data=await admin('/admin/data'),saved=data.coupons.find(c=>c.code===code);
  assert.equal(saved.used,2);await admin('/admin/coupons','PUT',{...coupon,id:saved.id});
  const row=data.orders.find(o=>o.code===first.code);await admin('/admin/orders/'+row.id,'PUT',{status:'Đã hủy'});
  const restored=await option(a);assert.equal(restored.used,0);assert.equal(restored.remaining,1);assert.equal(restored.eligible,true);
  const stillUsed=await option(b);assert.equal(stillUsed.used,1);assert.equal(stillUsed.eligible,false);
  console.log('PASS: mỗi TK dùng 1 lần độc lập; không giả ID/vượt lượt; Admin sửa mức 1 dù tổng đã dùng 2; hủy đơn trả đúng lượt cho TK đó.');
 }finally{for(const context of contexts)await context.dispose();}
})().catch(error=>{console.error(error);process.exitCode=1;});
