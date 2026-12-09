// India vs China US landed cost. Same formula as app/Services/LandedCost.php: keep both in sync.
(function () {
  var form = document.getElementById('calc-form');
  if (!form) return;
  var S = JSON.parse(document.getElementById('calc-settings').textContent);
  var usd = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });
  var usd2 = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function num(name) {
    var el = form.elements[name];
    if (!el || el.value === '') return null;
    var v = parseFloat(el.value);
    return isNaN(v) || v < 0 ? null : v;
  }
  function set(id, text) { var el = document.getElementById(id); if (el) el.textContent = text; }
  function pct(v) { return (Math.round(v * 10) / 10) + '%'; }

  function landed(origin, unit) {
    var qty = Math.max(1, Math.floor(num('quantity') || 1));
    var fob = (unit || 0) * qty;
    var mode = form.elements.mode.value;
    var freight = num('freight_usd');
    if (freight === null) freight = fob * S.freight_rate / 100;
    var insurance = fob * S.insurance_rate / 100;
    var mfn = num('mfn_rate') || 0;
    var extra = origin === 'china' ? S.china_extra_tariff + (parseFloat(form.elements.china_list_rate.value) || 0) : S.india_extra_tariff;
    var rate = mfn + extra;
    var duty = fob * rate / 100;
    var mpf = fob > 0 ? Math.min(Math.max(fob * S.mpf_rate / 100, S.mpf_min), S.mpf_max) : 0;
    var hmf = mode === 'sea' ? fob * S.hmf_rate / 100 : 0;
    var broker = num('broker_usd'); if (broker === null) broker = S.broker_fee;
    var inland = num('inland_usd') || 0;
    var fee = origin === 'india' && form.elements.include_fee.checked ? Math.max(fob * S.service_fee_rate / 100, S.min_service_fee) : 0;
    var total = fob + freight + insurance + duty + mpf + hmf + broker + inland + fee;
    return { fob: fob, freight: freight, ins: insurance, rate: rate, duty: duty, mpf: mpf, hmf: hmf, broker: broker + inland, fee: fee, total: total, unit: total / qty };
  }

  function show(prefix, r) {
    set(prefix + 'fob', usd.format(r.fob));
    set(prefix + 'freight', usd.format(r.freight));
    set(prefix + 'ins', usd.format(r.ins));
    set(prefix + 'rate', pct(r.rate));
    set(prefix + 'duty', usd.format(r.duty));
    set(prefix + 'mpf', usd.format(r.mpf));
    set(prefix + 'hmf', usd.format(r.hmf));
    set(prefix + 'broker', usd.format(r.broker));
    if (prefix === 'r-in-') set('r-in-fee', usd.format(r.fee));
    set(prefix + 'total', usd.format(r.total));
    set(prefix + 'unit', usd2.format(r.unit));
  }

  function pickCategory() {
    var opt = form.elements.category.options[form.elements.category.selectedIndex];
    if (!opt) return;
    form.elements.mfn_rate.value = opt.dataset.mfn;
    var list = opt.dataset.list;
    var sel = form.elements.china_list_rate;
    for (var i = 0; i < sel.options.length; i++) if (parseFloat(sel.options[i].value) === parseFloat(list)) sel.selectedIndex = i;
    set('hts-hint', opt.dataset.hts ? 'Typical HTS: ' + opt.dataset.hts + '. Starting estimate; your exact code may differ.' : '');
    var note = document.getElementById('label-note');
    note.hidden = !opt.dataset.note;
    note.textContent = opt.dataset.note || '';
  }

  function calc() {
    var i = landed('india', num('price_india'));
    var c = landed('china', num('price_china'));
    show('r-in-', i);
    show('r-cn-', c);
    var diff = c.unit - i.unit;
    set('r-verdict', !isFinite(diff) || (i.fob === 0 && c.fob === 0) ? '' :
      diff > 0.005 ? 'India is ' + usd2.format(diff) + ' per unit cheaper landed.' :
      diff < -0.005 ? 'China is ' + usd2.format(-diff) + ' per unit cheaper landed at these prices.' : 'About the same landed cost.');
  }

  form.elements.category.addEventListener('change', function () { pickCategory(); calc(); });
  form.addEventListener('input', calc);
  form.addEventListener('change', calc);
  form.addEventListener('submit', function (e) { e.preventDefault(); calc(); });
  pickCategory();
  calc();
})();
