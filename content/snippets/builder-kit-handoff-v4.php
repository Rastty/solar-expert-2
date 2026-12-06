/** Explicit personalized Builder handoff to three fixed first-party calculators. */
function solar_expert_builder_kit_handoff_v1(){
 if(is_admin()||!(is_page('solarni-sestava-na-chatu')||is_single(array('sady-pro-solarni-napajeni-kompletni-pruvodce','jakou-baterii-k-solarnimu-panelu-400w','jakou-baterii-a-mppt-k-solarnim-panelum-800w'))))return;
 echo <<<'HTML'
<script id="se-builder-kit-handoff-js-v1">
(function(){
'use strict';
const source='/solarni-sestava-na-chatu/',key='se-builder-kit-handoff-v1';
const targets={
 kit:{path:'/sady-pro-solarni-napajeni-kompletni-pruvodce/',anchor:'#se-kit-choice-title',root:'[data-se-complete-kit-choice-v1]',controls:'[data-kc-controls]',fields:['se-kc-energy','se-kc-power','se-kc-sun','se-kc-days'],reset:'[data-kc-preset],[data-kc-reset]',values:v=>[v.wh/1000,v.power,v.sun,v.days],limits:v=>v.wh>=100&&v.wh<=40000&&v.power<=15000},
 panel400:{path:'/jakou-baterii-k-solarnimu-panelu-400w/',anchor:'#se-b400-recharge-title',root:'[data-se-battery400-recharge-v1]',controls:'[data-br-controls]',fields:['se-br-load','se-br-idle','se-br-sun','se-br-days'],reset:'[data-br-sun],[data-br-reset]',values:v=>[v.wh,0,v.sun,v.days],limits:v=>v.wh<=20000},
 panel800:{path:'/jakou-baterii-a-mppt-k-solarnim-panelum-800w/',anchor:'#se-800-bank-title',root:'[data-se-800wp-bank-sizing-v1]',controls:'[data-bank-controls]',fields:['se-bank-energy','se-bank-days','se-bank-power','se-bank-idle'],reset:'[data-bank-preset],[data-bank-reset]',values:v=>[v.wh,v.days,v.power,0],limits:v=>v.wh<=20000&&v.power<=10000}
};
const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:3});
function valid(v,id){
 return !!v&&Object.prototype.hasOwnProperty.call(targets,id)&&v.target===id&&v.version===2&&Number.isFinite(v.at)&&Date.now()-v.at>=0&&Date.now()-v.at<=120000&&
 Number.isInteger(v.wh)&&v.wh>0&&Number.isInteger(v.power)&&v.power>0&&[1.6,2.8,4.2].includes(v.sun)&&[1,2].includes(v.days)&&targets[id].limits(v);
}
function getModel(s,id){
 if(!s||s.step!==4||s.previewMode!==false||!s.result||s.inputError||typeof s.validateSelections!=='function'||s.validateSelections())return null;
 const r=s.result;
 if(typeof r.energyWh!=='number'||typeof r.runningWatts!=='number'||r.energyWh!==s.dailyWh||r.runningWatts!==s.runningWatts)return null;
 const v={version:2,target:id,at:Date.now(),wh:r.energyWh,power:r.runningWatts,sun:r.psh,days:Number(s.autonomy)};
 return v.sun===({summer:4.2,three:2.8,year:1.6})[s.season]&&valid(v,id)?v:null;
}
function describe(v,id){
 const parts=[fmt.format(v.wh/1000)+' kWh/den'];
 if(id!=='panel400')parts.push(fmt.format(v.power)+' W trvale');
 if(id!=='panel800')parts.push(fmt.format(v.sun)+' ekvivalentní h slunce');
 parts.push('rezerva '+v.days+(v.days===1?' den':' dny'));
 return parts.join(' · ');
}
function wireSource(){
 const root=document.querySelector('#builder'),A=window.Alpine;
 if(!root||!A||typeof A.$data!=='function'||typeof A.effect!=='function')return false;
 const s=A.$data(root);
 // The Alpine global can exist before its native component has initialized.
 if(!s||typeof s.preset!=='function'||typeof s.validateSelections!=='function'||!Number.isInteger(s.step))return false;
 let mounted=0;
 for(const [id,t] of Object.entries(targets)){
 const card=document.querySelector('[data-se-builder-decision-links-v1] a[href="'+t.path+t.anchor+'"]');
 if(!card||!card.parentElement)continue;
 if(card.parentElement.querySelector('[data-se-kit-transfer-button="'+id+'"]')){mounted++;continue;}
 const wrap=document.createElement('div');wrap.hidden=true;wrap.style.cssText='margin-top:8px;min-width:0';
 const button=document.createElement('button');button.type='button';button.className='se-btn se-btn-primary';
 button.setAttribute('data-se-kit-transfer-button',id);button.style.cssText='min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;cursor:pointer';
 button.textContent='Použít můj výpočet →';
 const note=document.createElement('p');note.setAttribute('role','status');note.style.cssText='font-size:.9em;margin:8px 0 0';
 wrap.append(button,note);card.insertAdjacentElement('afterend',wrap);
 A.effect(function(){
   const v=getModel(s,id);wrap.hidden=!v;button.disabled=!v;
   if(v)note.textContent=describe(v,id)+'. Přepočet v samostatném modelu, bez potvrzení kompatibility.';
 });
 button.addEventListener('click',function(e){
   if(!e.isTrusted)return;
   const v=getModel(s,id);if(!v)return;
   try{sessionStorage.setItem(key,JSON.stringify(v));}
   catch(_){note.textContent='Přenos není dostupný. Použijte běžný odkaz a zadejte hodnoty ručně.';return;}
   location.assign(t.path+t.anchor);
 });
 mounted++;
 }
 return mounted===Object.keys(targets).length;
}
function wireTarget(id,t){
 if(location.hash!==t.anchor)return;
 const root=document.querySelector(t.root);
 if(!root||root.querySelector('[data-se-kit-transfer-note]'))return;
 const controls=root.querySelector(t.controls),fields=t.fields.map(k=>root.querySelector('#'+k));
 if(!controls||controls.hidden||fields.some(f=>!f))return;
 let v;
 try{const raw=sessionStorage.getItem(key);if(!raw)return;sessionStorage.removeItem(key);if(raw.length>500)return;v=JSON.parse(raw);}catch(_){return;}
 if(!valid(v,id))return;
 let ref;try{ref=new URL(document.referrer);}catch(_){return;}
 if(ref.origin!==location.origin||ref.pathname!==source)return;
 const values=t.values(v);
 if(fields.some((f,i)=>!Number.isFinite(values[i])||values[i]<Number(f.min)||values[i]>Number(f.max)))return;
 fields.forEach((f,i)=>{f.value=String(values[i]);});
 fields[0].dispatchEvent(new Event('input',{bubbles:true}));
 const note=document.createElement('p');note.setAttribute('data-se-kit-transfer-note',id);note.setAttribute('role','status');
 note.style.cssText='padding:12px;background:#fff;border:1px solid #c9ddd9;border-radius:8px;overflow-wrap:anywhere';
 note.textContent='Převzato z vašeho výpočtu: '+describe(v,id)+'. '+(id==='kit'?'': 'Spotřeba je předběžně na straně 230 V; doplňte další DC/klidový odběr (výchozí 0 Wh). ')+(id==='panel800'?'Jde o samostatný model 24 V, nikoli převzetí napětí Builderu. ':'')+'Poradce má vlastní předpoklady. Ověřte rozběh, BMS a kompatibilitu. Hodnoty lze upravit.';
 controls.insertAdjacentElement('beforebegin',note);
 fields.forEach(f=>f.addEventListener('input',()=>{note.textContent='Nyní pracujete s upravenými hodnotami. Ověřte rozběh a kompatibilitu.';},{once:true}));
 root.querySelectorAll(t.reset).forEach(b=>b.addEventListener('click',()=>{note.textContent='Původní výpočet byl nahrazen hodnotami tohoto poradce.';},{once:true}));
}
if(location.pathname===source){
 // Both event orders are valid; finish only after all three actual cards are wired.
 let timer=null,attempts=0,done=false;
 function mountSource(){
   if(done||timer!==null)return;
   if(wireSource()){done=true;return;}
   if(attempts++<60)timer=window.setTimeout(()=>{timer=null;mountSource();},250);
 }
 document.addEventListener('alpine:initialized',mountSource,{once:true});
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mountSource,{once:true});
 else mountSource();
}else{
 const entry=Object.entries(targets).find(([,t])=>location.pathname===t.path);
 if(entry){const mount=()=>wireTarget(...entry);if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();}
}
})();
</script>
HTML;
}
add_action('wp_footer','solar_expert_builder_kit_handoff_v1',99);
