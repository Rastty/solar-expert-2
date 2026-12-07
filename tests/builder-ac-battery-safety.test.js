'use strict';
/** Builder and Battery Selector must use the same AC energy/DC BMS model.
 * This is an offline regression: no real clicks, price edits or WP writes.
 */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const {mock}=require('node:test');
mock.timers.enable({apis:['Date'],now:new Date('2026-11-17T12:00:00Z')});
global.window={SolarExpertConfig:{affiliateMap:{products:{}},affiliateBases:{}},dataLayer:[]};
require('../assets/js/product-matcher.js');
require('../assets/js/bundle-composer.js');
require('../assets/js/selectors.js');
require('../assets/js/builder.js');

const catalog=require('../data/product-seed.json');
const builder=()=>{
  const b=window.solarExpertBuilder();
  b.catalog=catalog.products;
  b.bundleDeals=catalog.bundle_deals;
  return b;
};
const B=window.SolarExpertBundleComposer;

for(const [scenario,wh,nominalKwh,dcW] of [
  ['chata',1448,2.1,334],
  ['offgrid',1718,2.4,445],
  ['backup',1188,1.7,334],
  ['pond',840,1.2,334]
]){
  const b=builder();
  b.preset(scenario);
  b.calc();
  assert.equal(b.result.energyWh,wh);
  assert.equal(b.result.batteryKwh,nominalKwh,
    `${scenario}: AC nominal energy = rounded Wh / (0.80*0.90)`);
  assert.equal(b.result.batteryDcW,dcW,
    `${scenario}: DC BMS discharge screen = ceil(inverter AC W / 0.90)`);
  assert(b.primaryShoppingList && b.primaryShoppingList.total>0,
    `${scenario}: existing proven purchase path stays intact`);
  assert.equal(b.primaryShoppingList.total,b.primaryBundle.totalPrice,
    `${scenario}: never invent or change a seller quote`);
}

const s=window.solarExpertBatterySelector();
s.voltage=24;s.dailyKwh=.7;s.autonomy=1;s.inverterW=900;
const b=builder();
b.selectPresetAppliances('chata');
b.appliances.forEach(x=>{x.selected=false;});
b.appliances.find(x=>x.id==='lights').selected=true;
b.appliances.find(x=>x.id==='lights').watts=70;
b.appliances.find(x=>x.id==='lights').hours=10;
b.manualPeak=900;
b.calc();
// Builder sizing preserves AC output W in its own calculator, and passes the
// DC-side requirement as a separate field to the battery-bank matcher.
assert.equal(b.result.batteryKwh,s.requiredBatteryKwh);
assert.equal(b.result.batteryDcW,Math.ceil(b.result.inverterW/.9));
assert.equal(s.requiredBatteryDcW,1000);

const base=catalog.products.find(p=>p.id==='battery-goowei-24-50');
assert(base && base.max_discharge_a===40);
const lowBms={...base,parallel_max_units:1};
const dcOnly={voltage:24,batteryKwh:1,inverterW:900,batteryDcW:1000};
assert(B.batteryBankCandidatesAll([lowBms],{...dcOnly,batteryDcW:undefined}).length>0,
  'Legacy caller with 900W DC requirement remains accepted at 24V*40A=960W');
assert.equal(B.batteryBankCandidatesAll([lowBms],dcOnly).length,0,
  '900W AC with 1000W DC battery draw must reject 24V 40A BMS');
assert(B.batteryBankCandidatesAll([lowBms],{...dcOnly,inverterW:800,batteryDcW:889}).length>0,
  '800W AC with 889W DC battery draw may pass if nominal energy is sufficient');

const pumphouse=builder();
pumphouse.preset('chata');pumphouse.toggle('pump');pumphouse.calc();
assert.equal(pumphouse.result.batteryKwh,2.6);
assert.equal(pumphouse.result.nominalVoltage,24);
assert.equal(pumphouse.completeBundles.length,0);
assert.equal(pumphouse.primaryShoppingList,null,
  '2.56kWh nominal stock cannot be falsely sold for a 2.6kWh requirement');
pumphouse.autonomy=.5;
pumphouse.calc();
assert.equal(pumphouse.result.batteryPeakDcW,Math.ceil(pumphouse.result.peak/0.90));
assert.equal(pumphouse.primaryShoppingList,null,
  'Reducing autonomy cannot make a 24V BMS able to supply an unsafe AC well-pump start surge');
assert(pumphouse.result.riskFlags.some(w=>w.includes('BMS')),
  'Explain the distinct battery surge-current constraint rather than silently dropping the bill');


 // Reviewed single-unit current-limited models require a known non-charging
 // standalone inverter and a controller whose full rated output fits.
 const limited={...base,id:'limited-fixture',charge_limit_required:true,max_charge_a:20,parallel_max_units:4};
 const bank={product:limited,quantity:1};
 const inverter={type:'inverter',charger:false};
 const mppt={type:'mppt',rated_charge_a:20};
 assert.equal(B.batteryChargeCompatible(bank,inverter,mppt,false),true);
 assert.equal(B.batteryChargeCompatible(bank,inverter,{...mppt,rated_charge_a:20.01},false),false);
 assert.equal(B.batteryChargeCompatible(bank,inverter,{...mppt,rated_charge_a:0},false),false);
 assert.equal(B.batteryChargeCompatible(bank,inverter,{...mppt,rated_charge_a:undefined},false),false);
 assert.equal(B.batteryChargeCompatible(bank,{type:'inverter'},mppt,false),false);
 assert.equal(B.batteryChargeCompatible(bank,{...inverter,charger:true},mppt,false),false);
 assert.equal(B.batteryChargeCompatible(bank,{...inverter,ups:true},mppt,false),false);
 assert.equal(B.batteryChargeCompatible(bank,{...inverter,integrated_mppt:{}},mppt,false),false);
 assert.equal(B.batteryChargeCompatible(bank,inverter,mppt,true),false);
 assert.equal(B.batteryChargeCompatible({...bank,quantity:2},inverter,mppt,false),false);
 assert.equal(B.batteryChargeCompatible({product:{...limited,max_charge_a:null},quantity:1},inverter,mppt,false),false);
 assert.equal(B.batteryChargeCompatible({product:base,quantity:1},{type:'inverter'},mppt,false),true,
   'Legacy preliminary recommendations retain existing semantics');
 assert.equal(B.batteryBankCandidatesAll([limited],{voltage:24,batteryKwh:2,inverterW:200}).length,0,
   'Reviewed single-unit models cannot be combined merely because a parallel count exists');
 const bankProduct={...limited,tier:'best',max_charge_a:10,energy_wh:2560,max_discharge_a:100};
 const safeInv={...catalog.products.find(p=>p.id==='inverter-victron-24-1200'),tier:'best',charger:false};
 const setup={voltage:24,batteryKwh:1,inverterW:300,peak:500,mpptA:10,panelWp:190};
 const small=catalog.products.find(p=>p.id==='mppt-victron-100-20');
 const panel=catalog.products.find(p=>p.id==='panel-victron-190');
 const actual=B.compose([bankProduct,safeInv,{...small,tier:'best'},panel],setup);
 assert(!actual.some(x=>x.complete),'Composer cannot publish a complete bundle above the charging ceiling');
 assert(actual.some(x=>x.missing?.some(m=>m.includes('nabíjecího proudu'))),'Buyer gets charging constraint reason');


 const newModels=['20','38','50','75','250'].map(ah=>catalog.products.find(p=>p.id==='battery-goowei-12-'+ah));
 assert(newModels.every(p=>p&&p.charge_limit_required===true&&p.parallel_max_units===1&&p.offers.length===2));
 assert.deepEqual(newModels.map(p=>p.max_charge_a),[10,19,25,37.5,120]);
 assert.deepEqual(newModels.map(p=>p.max_discharge_a),[20,20,40,60,120]);
 assert.deepEqual(newModels.map(p=>p.energy_wh),[256,486.4,640,947.2,3200]);
 const verifiedInverter=catalog.products.find(p=>p.id==='inverter-victron-12-375');
 assert.equal(verifiedInverter.charger,false);
 const mppt20=catalog.products.find(p=>p.id==='mppt-victron-100-20');
 assert.deepEqual(newModels.map(product=>B.batteryChargeCompatible({product,quantity:1},verifiedInverter,mppt20,false)),[false,false,true,true,true]);

const html=fs.readFileSync(path.join(__dirname,'..','template-parts/solar-builder.php'),'utf8');
assert(html.includes('data-se-builder-ac-battery-assumptions="true"'));
assert(html.includes('80 % využitelné') && html.includes('90 % účinností'));
assert(html.includes('result?.batteryDcW'));
assert(html.includes('klidový odběr měniče'));
console.log('PASS: Builder AC-to-DC battery capacity and BMS guard parity, exact catalog and honest incomplete quote');
