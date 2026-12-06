/* Solar Expert Builder: exact, reversible custom-appliance fast result v1.
 * WordPress Code Snippets inline extension. No local storage, no network,
 * no outside merchant requests, no price/offer/tech formula overrides.
 */
(function () {
  'use strict';
  var MARKER='v1';
  function mount() {
    var root=document.querySelector('#builder[x-data="solarExpertBuilder()"]');
    var alpine=window.Alpine;
    if(!root||!alpine||typeof alpine.$data!=='function')return false;
    if(root.querySelector('[data-se-builder-custom-fast="v1"]'))return true;
    var region=root.querySelector('[x-show="step===2"]');
    var actions=region&&region.querySelector('.se-actions');
    if(!actions)return false;
    var primary=actions.querySelector('button.se-btn-primary');
    var state=alpine.$data(root);
    if(!primary||!state||typeof state.calc!=='function'||
       typeof state.validateSelections!=='function'||
       typeof state.advanceToUsage!=='function'||
       !Array.isArray(state.appliances)||
       !String(primary.textContent||'').includes('Pokračovat'))return false;

    var fast=document.createElement('button');
    fast.type='button';
    fast.className='se-btn se-btn-primary';
    fast.textContent='Spočítat vlastní sestavu →';
    fast.setAttribute('data-se-builder-custom-fast',MARKER);
    fast.setAttribute('aria-describedby','se-builder-fast-defaults-v1');
    actions.insertBefore(fast,primary);

    // Preserve Alpine's original event handler, which still drives the
    // optional manual season and battery-autonomy form.
    primary.textContent='Upřesnit sezónu a rezervu →';
    primary.classList.remove('se-btn-primary');
    primary.type='button';
    primary.setAttribute('data-se-builder-advanced-choice','v1');

    var note=document.createElement('p');
    note.id='se-builder-fast-defaults-v1';
    note.className='se-muted';
    note.style.marginTop='10px';
    note.textContent='Rychlý výpočet: sezóna jaro–podzim a baterie na 1 den. Váš příkon, počet spotřebičů a doba provozu zůstanou beze změny. Pro jiné nastavení použijte Upřesnit sezónu a rezervu.';
    actions.insertAdjacentElement('afterend',note);

    // Give mobile users a clear next action before the long editable list.
    var toolbar=document.createElement('div');
    toolbar.setAttribute('data-se-builder-next-step-v2','1');
    toolbar.style.cssText='display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:14px;margin:12px 0 16px;border:1px solid #c9ddd9;border-radius:12px;background:#eff8f5;color:#142e2b;min-width:0;box-sizing:border-box;overflow-wrap:anywhere';
    var summary=document.createElement('div');summary.style.cssText='flex:1 1 165px;min-width:0';
    var label=document.createElement('strong');label.textContent='Vaše zvolená spotřeba';
    var value=document.createElement('div');value.style.cssText='font-size:1.25rem;font-weight:700;color:#205d53';
    var detail=document.createElement('small');detail.textContent='Model: jaro–podzim, rezerva 1 den. Spotřebiče můžete upravit níže.';
    summary.append(label,value,detail);
    var top=document.createElement('button');top.type='button';top.className='se-btn se-btn-primary';
    top.textContent='Spočítat sestavu →';top.style.cssText='min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere';
    top.setAttribute('data-se-builder-next-calculate-v2','1');
    var settings=document.createElement('button');settings.type='button';settings.className='se-btn';
    settings.textContent='Změnit sezónu a rezervu';settings.style.cssText='min-height:44px;max-width:100%;white-space:normal;overflow-wrap:anywhere';
    settings.setAttribute('data-se-builder-next-settings-v2','1');
    var buttons=document.createElement('div');buttons.style.cssText='display:flex;flex-wrap:wrap;gap:8px;align-items:center;min-width:0;max-width:100%';
    buttons.append(top,settings);toolbar.append(summary,buttons);
    region.insertBefore(toolbar,region.firstChild);

    function allowed() {
      return Boolean(state.selectedAppliances?.length) &&
        Number.isFinite(Number(state.dailyWh))&&Number(state.dailyWh)>0;
    }
    function refresh(){
      var valid=allowed(),wh=Number(state.dailyWh),count=state.selectedAppliances?.length||0;
      fast.disabled=top.disabled=settings.disabled=!valid;
      value.textContent=Number.isFinite(wh)&&wh>=0?(wh/1000).toLocaleString('cs-CZ',{maximumFractionDigits:3})+' kWh/den · '+count+' vybraných typů':'Zkontrolujte vstupy';
    }
    refresh();
    if(typeof alpine.effect==='function')alpine.effect(refresh);
    else {root.addEventListener('change',refresh);root.addEventListener('input',refresh);}
    settings.addEventListener('click',function(e){
      if(!e.isTrusted||state.step!==2||!allowed())return;
      state.advanceToUsage();
    });
    function calculate(e){
      if(!e.isTrusted||state.step!==2||!allowed())return;
      state.inputError=state.validateSelections();
      if(state.inputError){state.step=2;return;}
      // The user explicitly selected this documented default. Do not carry
      // a hidden stale manual peak from an earlier advanced edit.
      state.season='three';
      state.autonomy=1;
      state.manualPeak=null;
      // User-initiated PERSONALIZED calculation. Never call quickPreview()
      // or send synthetic tool, lead, affiliate or conversion events.
      state.calc(false);
      if(state.step!==4)return;
      var focusResult=function(){
        var heading=root.querySelector('h2[tabindex="-1"]');
        if(heading&&typeof heading.focus==='function'){
          heading.focus({preventScroll:true});
        }
      };
      if(typeof alpine.nextTick==='function')alpine.nextTick(focusResult);
      else Promise.resolve().then(focusResult);
    }
    fast.addEventListener('click',calculate);
    top.addEventListener('click',calculate);
    return true;
  }
  var attempts=0,timer=null;
  function retry(){
    if(mount()||++attempts>=60){if(timer!==null)clearInterval(timer);timer=null;}
  }
  function start(){if(timer!==null)return;retry();if(!document.querySelector('[data-se-builder-next-step-v2]')&&attempts<60)timer=setInterval(retry,250);}
  document.addEventListener('alpine:initialized',start,{once:true});
  if(document.readyState!=='loading')start();
  else document.addEventListener('DOMContentLoaded',start,{once:true});
})();
