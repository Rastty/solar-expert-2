/** Explicit one-tab transfer of a personalized Builder result to the educational kit choice. */
function solar_expert_builder_kit_handoff_v1(){
 if(is_admin()||!(is_page('solarni-sestava-na-chatu')||is_single('sady-pro-solarni-napajeni-kompletni-pruvodce')))return;
 echo <<<'HTML'
<script id="se-builder-kit-handoff-js-v1">
(function(){
'use strict';
const source='/solarni-sestava-na-chatu/',target='/sady-pro-solarni-napajeni-kompletni-pruvodce/',anchor='#se-kit-choice-title',key='se-builder-kit-handoff-v1';
const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:3});
function valid(v){
 return !!v&&v.version===1&&Number.isFinite(v.at)&&Date.now()-v.at>=0&&Date.now()-v.at<=120000&&
 Number.isFinite(v.energy)&&v.energy>=0.1&&v.energy<=40&&Number.isInteger(v.power)&&v.power>=1&&v.power<=15000&&
 [1.6,2.8,4.2].includes(v.sun)&&[1,2].includes(v.days);
}
function getModel(s){
 if(!s||s.step!==4||s.previewMode!==false||!s.result||s.inputError||typeof s.validateSelections!=='function'||s.validateSelections())return null;
 const r=s.result;
 if(typeof r.energyWh!=='number'||typeof r.runningWatts!=='number'||r.energyWh!==s.dailyWh||r.runningWatts!==s.runningWatts)return null;
 const v={version:1,at:Date.now(),energy:r.energyWh/1000,power:r.runningWatts,sun:r.psh,days:Number(s.autonomy)};
 if(v.sun!==({summer:4.2,three:2.8,year:1.6})[s.season]||!valid(v))return null;
 return v;
}
function wireSource(){
 const root=document.querySelector('#builder[x-data="solarExpertBuilder()"]');
 const card=document.querySelector('[data-se-builder-decision-links-v1="1"] a[href="'+target+anchor+'"]');
 const A=window.Alpine;
 if(!root||!card||!A||typeof A.$data!=='function'||typeof A.effect!=='function'||document.querySelector('[data-se-kit-transfer-button]'))return;
 const s=A.$data(root);
 if(!s)return;
 const wrap=document.createElement('div');wrap.hidden=true;wrap.style.cssText='margin-top:8px;min-width:0';
 const button=document.createElement('button');button.type='button';button.className='se-btn se-btn-primary';
 button.setAttribute('data-se-kit-transfer-button','1');button.style.cssText='min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere;cursor:pointer';
 button.textContent='Použít můj výpočet v poradci →';
 const note=document.createElement('p');note.setAttribute('role','status');note.style.cssText='font-size:.9em;margin:8px 0 0';
 wrap.append(button,note);card.insertAdjacentElement('afterend',wrap);
 A.effect(function(){
   const v=getModel(s);wrap.hidden=!v;button.disabled=!v;
   if(v)note.textContent=fmt.format(v.energy)+' kWh/den · '+fmt.format(v.power)+' W trvale · '+fmt.format(v.sun)+' h · '+v.days+' dny. Bez rozběhové špičky a bez potvrzení kompatibility.';
 });
 button.addEventListener('click',function(e){
   if(!e.isTrusted)return;
   const v=getModel(s);if(!v)return;
   try{sessionStorage.setItem(key,JSON.stringify(v));}
   catch(_){note.textContent='Prohlížeč nepovolil přenos. Použijte běžný odkaz a zadejte hodnoty ručně.';return;}
   location.assign(target+anchor);
 });
}
function wireTarget(){
 if(location.hash!==anchor)return;
 const root=document.querySelector('[data-se-complete-kit-choice-v1="1"]');
 if(!root||root.querySelector('[data-se-kit-transfer-note]'))return;
 const controls=root.querySelector('[data-kc-controls]');
 const fields=['energy','power','sun','days'].map(k=>root.querySelector('#se-kc-'+k));
 if(!controls||controls.hidden||fields.some(f=>!f))return;
 let v;
 try{
   const raw=sessionStorage.getItem(key);if(!raw)return;
   sessionStorage.removeItem(key);if(raw.length>500)return;
   v=JSON.parse(raw);
 }catch(_){return;}
 // Only this explicit same-tab handoff; reject unrelated or stale navigation.
 if(!valid(v))return;
 let ref;
 try{ref=new URL(document.referrer);}catch(_){return;}
 if(ref.origin!==location.origin||ref.pathname!==source)return;
 const values=[v.energy,v.power,v.sun,v.days];
 if(fields.some((f,i)=>values[i]<Number(f.min)||values[i]>Number(f.max)))return;
 fields.forEach((f,i)=>{f.value=String(values[i]);});
 fields[0].dispatchEvent(new Event('input',{bubbles:true}));
 const note=document.createElement('p');note.setAttribute('data-se-kit-transfer-note','1');note.setAttribute('role','status');
 note.style.cssText='padding:12px;background:#fff;border:1px solid #c9ddd9;border-radius:8px;overflow-wrap:anywhere';
 note.textContent='Převzato z vašeho výpočtu v Builderu: '+fmt.format(v.energy)+' kWh/den, '+fmt.format(v.power)+' W trvale, '+fmt.format(v.sun)+' ekvivalentní hodiny slunce, rezerva '+v.days+' dny. Tento poradce používá vlastní energetický model; rozběh, BMS a kompatibilitu ověřte zvlášť. Hodnoty můžete upravit nebo obnovit.';
 controls.insertAdjacentElement('beforebegin',note);
 fields.forEach(f=>f.addEventListener('input',()=>{note.textContent='Původní výpočet z Builderu byl převzat. Nyní pracujete s vlastními upravenými hodnotami; ověřte rozběh a kompatibilitu.';},{once:true}));
 root.querySelectorAll('[data-kc-preset],[data-kc-reset]').forEach(b=>b.addEventListener('click',()=>{note.textContent='Původní výpočet z Builderu byl nahrazen hodnotami tohoto poradce.';},{once:true}));
}
if(location.pathname===source){
 document.addEventListener('alpine:initialized',wireSource,{once:true});
 if(document.readyState!=='loading'&&window.Alpine)wireSource();
}else if(location.pathname===target){
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',wireTarget,{once:true});
 else wireTarget();
}
})();
</script>
HTML;
}
add_action('wp_footer','solar_expert_builder_kit_handoff_v1',99);
