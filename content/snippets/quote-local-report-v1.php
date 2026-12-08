/** Scope: existing Quote Checker page only. No storage, network or lead event. */
add_action('wp_footer',function(){
 if(is_admin()||!is_page('quote-checker'))return;
 echo <<<'SE_QUOTE_REPORT'
<script id="se-quote-local-report-v1">
(function(){
 'use strict';
 function init(){
 const root=document.querySelector('[x-data="solarExpertQuoteChecker()"]');
 if(!root||document.querySelector('[data-se-quote-local-report-v1]'))return;
 const summaries=root.querySelectorAll('.se-quote-summary'), checkLists=root.querySelectorAll('.se-checks');
 if(summaries.length!==1||checkLists.length!==1)return;
 const result=summaries[0].parentElement,checks=checkLists[0];
 if(!result||!result.contains(checks)||!root.contains(result)||result===root)return;
 const fields=[...root.querySelectorAll('.se-formgrid input,.se-formgrid select')];
 if(fields.length!==12)return;
 const buttons=[...root.querySelectorAll('button')],calc=buttons.find(b=>(b.getAttribute('@click')||b.getAttribute('x-on:click')||'').includes('evaluate()'));
 if(!calc)return;
 const panel=document.createElement('section');
 panel.className='se-note';panel.setAttribute('data-se-quote-local-report-v1','1');
 panel.style.cssText='margin-top:14px;min-width:0;overflow-wrap:anywhere;box-sizing:border-box';
 panel.innerHTML='<h3 style="margin:0 0 8px">Připravte podklady pro dodavatele</h3><p>Stáhněte si vlastní vstupy, orientační cíle a seznam kontrol jako textový soubor. Údaje zůstávají ve vašem prohlížeči; nic se neodesílá.</p><div class="se-actions"><button type="button" class="se-btn se-btn-primary" data-se-quote-download disabled style="min-height:44px;white-space:normal">Stáhnout kontrolní protokol (.txt) ↓</button><a class="se-btn" href="/vyber-baterii/" style="min-height:44px;white-space:normal">Prověřit baterii →</a><a class="se-btn" href="/mppt-kalkulacka/" style="min-height:44px;white-space:normal">Prověřit MPPT →</a></div><p role="status" aria-live="polite" data-se-quote-report-status style="margin:10px 0 0">Nejprve proveďte výpočet.</p><p style="font-size:.9em;margin-bottom:0">Pro běžnou síťovou FVE na rodinném domě použijte <a href="/kolik-stoji-fotovoltaika/#kontrola-domovni-fve">kontrolu domovní nabídky</a>. Tento výpočet je pro ostrovní a záložní napájení.</p>';
 checks.after(panel);
 const summaryNotice=document.createElement('p');summaryNotice.className='se-note';summaryNotice.hidden=true;summaryNotice.setAttribute('role','status');summaryNotice.textContent='Vstupy se změnily. Zobrazený výsledek patří předchozímu výpočtu; před nákupem znovu prověřte nabídku.';
 result.prepend(summaryNotice);
 const next=result.querySelector('.se-quote-next');
 if(next){const scope=document.createElement('p');scope.style.fontSize='.9em';scope.textContent='Partnerská poptávka domovní FVE je určena pro běžnou instalaci na rodinném domě. Nejde o potvrzení nabídky ostrovní sestavy.';next.append(scope);}
 const button=panel.querySelector('[data-se-quote-download]'),status=panel.querySelector('[data-se-quote-report-status]');
 const fieldState=()=>JSON.stringify(fields.map(f=>f.value));
 let snapshot=null,pending=0;
 function current(){return window.Alpine&&typeof Alpine.$data==='function'?Alpine.$data(root):null;}
 function invalidate(message){snapshot=null;button.disabled=true;status.textContent=message;}
 function formatField(f){
  const label=f.id?root.querySelector('label[for="'+f.id+'"]')||f.closest('.se-field')?.querySelector('label'):f.closest('.se-field')?.querySelector('label');
  return (label?label.textContent.trim():f.id)+': '+(f.tagName==='SELECT'?(f.selectedOptions[0]?.textContent.trim()||'nezadáno'):(f.value||'nezadáno'));
 }
 function build(){
  const d=current();if(!d?.result||!Array.isArray(d.checks)||!d.checks.length)return null;
  const r=d.result;if(!['pass','warn','fail'].includes(r.status))return null;
  const fieldsText=fields.map(formatField);
  const label={pass:'OK',warn:'OVĚŘIT',fail:'PROBLÉM',info:'INFO'};
  const missingBms=!(Number(d.batteryBmsA)>0);
  const summary=r.status==='fail'?'Zásadní rozpor':r.status==='warn'||missingBms?'Vyžaduje doplnění / ověření':'Základní sizing orientačně vychází';
  return ['Solar Expert — kontrolní protokol ostrovní nebo záložní sestavy',
   'Datum výpočtu: '+new Date().toLocaleDateString('cs-CZ'),
   'Výsledek: '+summary,'','Zadané parametry:',...fieldsText,'',
   'Orientační cíle: '+r.recommendedPanelWp+' Wp; '+r.recommendedBatteryKwh+' kWh nominálně; měnič ≥ '+r.recommendedInverterW+' W; typicky '+r.recommendedVoltage+' V; BMS ≥ '+r.recommendedBmsA+' A.',
   '', 'Jednotlivé kontroly:',...d.checks.map(c=>(label[c.status]||'INFO')+' — '+c.label+': '+c.message),
   '', 'Vyžádejte si od dodavatele: přesné objednací kódy, datasheety, rozsah dodávky, průběh rozběhu, trvalý nabíjecí a vybíjecí proud BMS, návrh PV stringů (Voc za chladu, Vmp za tepla, Isc), jištění, kabeláž, montáž, servis a záruky.',
   'Nejde o revizi, schválení kompatibility, cenový posudek ani návrh síťové FVE. Před nákupem ověřte konkrétní zařízení s odborníkem.',
   'Zdroj: https://solar-expert.cz/quote-checker/'].join('\n');
 }
 root.addEventListener('input',e=>{if(fields.includes(e.target)){pending++;summaryNotice.hidden=!current()?.result;invalidate('Vstupy se změnily. Pro nový protokol znovu prověřte nabídku.');}},true);
 root.addEventListener('change',e=>{if(fields.includes(e.target)){pending++;invalidate('Vstupy se změnily. Pro nový protokol znovu prověřte nabídku.');}},true);
 calc.addEventListener('click',()=>{const token=++pending;summaryNotice.hidden=true;invalidate('Připravuji výsledek…');requestAnimationFrame(()=>{if(token!==pending)return;const value=build();if(!value){invalidate('Výpočet není platný. Opravte vstupy.');return;}snapshot={key:fieldState(),value};button.disabled=false;status.textContent='Protokol je připravený. Před objednávkou ověřte uvedené podmínky.';});},true);
 root.addEventListener('click',e=>{const b=e.target.closest('button');if(b&&b!==calc&&(b.getAttribute('@click')||b.getAttribute('x-on:click')||'').includes('reset()')){pending++;summaryNotice.hidden=true;invalidate('Výsledek byl vymazán.');}},true);
 button.addEventListener('click',()=>{
  if(!snapshot||snapshot.key!==fieldState()||!current()?.result){invalidate('Výpočet již není aktuální. Znovu prověřte nabídku.');return;}
  const url=URL.createObjectURL(new Blob(['\ufeff',snapshot.value],{type:'text/plain;charset=utf-8'}));
  const a=document.createElement('a');a.href=url;a.download='solar-expert-kontrola-nabidky.txt';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
  status.textContent='Protokol byl připraven ke stažení.';
 });

 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
</script>
SE_QUOTE_REPORT;
},99);
