(function() {
  'use strict';
  const wire = function() {
    const root = document.querySelector('#builder[x-data="solarExpertBuilder()"]');
    if (!root || !window.Alpine || !window.Alpine.effect ||
        !window.Alpine.$data) return;
    const insertionPoint = root.querySelector('#builder-offers');
    if (!insertionPoint || root.querySelector('[data-se-builder-recovery="v1"]')) return;
    const note = document.createElement('aside');
    note.className = 'se-note se-builder-recovery-note';
    note.setAttribute('data-se-builder-recovery', 'v1');
    note.setAttribute('role', 'status');
    note.setAttribute('aria-live', 'polite');
    note.setAttribute('hidden', '');
    note.style.marginTop = '16px';
    note.style.padding = '16px';
    note.style.boxSizing='border-box';note.style.minWidth='0';note.style.overflowWrap='anywhere';
    note.setAttribute('data-se-builder-recovery-buying-v2','1');
    note.innerHTML =
      '<strong>Váš výpočet je hotový. Kompletní ověřenou sestavu zatím nemáme.</strong>' +
      '<p data-se-recovery-summary></p>' +
      '<p class="se-muted" data-se-recovery-12v>Pro tento 12V výpočet katalog nenabízí dostatečně doloženou kombinaci. To neznamená, že vhodná baterie není na trhu skladem. ' +
      'Nepřevádějte samotnou baterii na jiné napětí bez návrhu celé sestavy.</p>' +
      '<p class="se-muted" data-se-recovery-general>Pro toto zadání nemáme v katalogu dost doložených komponent ' +
      'pro kompletní bezpečně doporučenou sestavu.</p>' +
      '<p>Vyberte další krok podle toho, co právě potřebujete. Cenu, sklad a kompatibilitu vždy ověřte před objednáním.</p>' +
      '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:12px;min-width:0">' +
      '<div style="padding:12px;border:1px solid #c9ddd9;border-radius:10px;min-width:0"><strong>Porovnat hotové solární sady</strong><p>Vlastní spotřebu zadejte do průvodce sadami; porovnáte velikost systému, rezervu i konkrétní nabídky.</p><a class="se-btn se-btn-primary" style="min-height:44px;display:inline-flex;align-items:center;white-space:normal;max-width:100%" href="/sady-pro-solarni-napajeni-kompletni-pruvodce/#se-kit-choice-title" data-se-recovery-kit>Porovnat solární sady →</a></div>' +
      '<div style="padding:12px;border:1px solid #c9ddd9;border-radius:10px;min-width:0"><strong>Prověřit baterii na modelu chaty</strong><p>Samostatný příklad 24 V, 1,448 kWh/den a 1 den rezervy. Nepřenáší váš individuální výpočet.</p><a class="se-btn" style="min-height:44px;display:inline-flex;align-items:center;white-space:normal;max-width:100%" href="/vyber-baterii/?scenario=builder-chata" data-se-recovery-destination>Prohlédnout modelový výběr baterie →</a></div></div>' +
      '<p class="se-muted">Jde o jiný ilustrační příklad, ne náhradní hotovou sestavu. ' +
      'Před nákupem upravte spotřebu, výkon a ověřte kompatibilitu baterie, měniče i MPPT.</p>';
    insertionPoint.insertAdjacentElement('afterend', note);
    const state = window.Alpine.$data(root);
    const twelveVolt = note.querySelector('[data-se-recovery-12v]');
    const generic = note.querySelector('[data-se-recovery-general]');
    const summary=note.querySelector('[data-se-recovery-summary]');
    const fmt=new Intl.NumberFormat('cs-CZ',{maximumFractionDigits:3});
    window.Alpine.effect(function() {
      const result = state.result;
      const safe = Array.isArray(state.completeBundles) &&
        state.completeBundles.length > 0;
      const show = state.step === 4 && !!state.catalogReady &&
        !state.catalogError && !!result && !safe;
      note.hidden = !show;
      if(show){const wh=Number(result.energyWh);summary.textContent=(Number.isFinite(wh)&&wh>0?'Výsledek: '+fmt.format(wh/1000)+' kWh/den. ':'')+(state.previewMode===false?'Vychází z vašeho nastavení.':'Vychází z modelového příkladu.');}
      twelveVolt.hidden = !show || Number(result?.voltage) !== 12;
      generic.hidden = !show || Number(result?.voltage) === 12;
    });
  };
  document.addEventListener('alpine:initialized', wire, {once:true});
})();
