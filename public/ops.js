(function () {
  'use strict';

  var DEMO_TELEMETRY = {
    total_minted: 1250,
    total_activated: 984,
    flagged_serials: 3,
    anomaly_events: 4,
    recent_serials: [
      { serial: 'PMBPRO-27Q1-0001-9F4A2C1E', sku: 'PMBPRO', status: 'ACTIVATED', customer_ref: 'CORP-TABRIZ-014', scan_count: 1, counterfeit_flag: false },
      { serial: 'PMBPRO-27Q1-0002-7B18E40D', sku: 'PMBPRO', status: 'ACTIVATED', customer_ref: 'CORP-TEHRAN-088', scan_count: 3, counterfeit_flag: true },
      { serial: 'PMBPRO-27Q1-0003-4C92D17A', sku: 'PMBPRO', status: 'MINTED', customer_ref: '—', scan_count: 0, counterfeit_flag: false },
      { serial: 'PMBPRO-27Q1-0004-E205A66B', sku: 'PMBPRO', status: 'ACTIVATED', customer_ref: 'DIST-ARAS-005', scan_count: 1, counterfeit_flag: false },
      { serial: 'PMBPRO-27Q1-0005-18D3F920', sku: 'PMBPRO', status: 'MINTED', customer_ref: '—', scan_count: 0, counterfeit_flag: false }
    ],
    anomalies: [
      { ts: '2027-01-01T08:14:22Z', serial: 'PMBPRO-27Q1-0002-7B18E40D', code: 'DUPLICATE_ACTIVATION', detail: 'Serial already activated by CORP-TEHRAN-088 (scan #3).' },
      { ts: '2027-01-01T07:52:09Z', serial: 'PMBPRO-27Q1-0099-DEADBEEF', code: 'SIGNATURE_MISMATCH', detail: 'Cryptographic HMAC-SHA256 verification failed — suspected counterfeit label.' },
      { ts: '2027-01-01T06:40:11Z', serial: 'PMBPRO-26Q4-0412-00112233', code: 'UNREGISTERED_SERIAL', detail: 'Serial absent from authoritative warehouse mint ledger.' }
    ]
  };

  function renderTelemetry(t) {
    document.getElementById('m-minted').textContent = t.total_minted;
    document.getElementById('m-activated').textContent = t.total_activated;
    document.getElementById('m-anomalies').textContent = t.anomaly_events;

    var tbody = document.getElementById('serials-body');
    tbody.innerHTML = '';
    (t.recent_serials || []).forEach(function (r) {
      var tr = document.createElement('tr');
      var stClass = r.counterfeit_flag ? 'st-flg' : (r.status === 'ACTIVATED' ? 'st-act' : 'st-mnt');
      var stLabel = r.counterfeit_flag ? 'FLAGGED' : r.status;
      tr.innerHTML =
        '<td>' + r.serial + '</td><td>' + r.sku + '</td><td class="' + stClass + '">' + stLabel +
        '</td><td>' + (r.customer_ref || '—') + '</td><td>' + r.scan_count + '</td>';
      tbody.appendChild(tr);
    });

    var list = document.getElementById('anomaly-list');
    list.innerHTML = '';
    (t.anomalies || []).forEach(function (a) {
      var li = document.createElement('li');
      li.innerHTML = '<strong>' + a.code + ' · ' + a.serial + '</strong><span>' + a.detail + ' (' + a.ts + ')</span>';
      list.appendChild(li);
    });
  }

  function refresh() {
    fetch('api.php?action=telemetry')
      .then(function (r) { if (!r.ok) throw new Error('offline'); return r.json(); })
      .then(function (d) { renderTelemetry(d.telemetry || DEMO_TELEMETRY); })
      .catch(function () {
        document.getElementById('api-mode').textContent = 'PREVIEW TELEMETRY';
        renderTelemetry(DEMO_TELEMETRY);
      });
  }

  document.getElementById('mint-btn').addEventListener('click', function () {
    fetch('api.php?action=mint', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        sku: document.getElementById('sku-input').value,
        batch_id: document.getElementById('batch-input').value,
        count: 5
      })
    }).then(refresh).catch(refresh);
  });

  document.getElementById('verify-btn').addEventListener('click', function () {
    var serial = document.getElementById('verify-input').value;
    fetch('api.php?action=activate', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ serial: serial, customer_ref: 'CONSOLE-CHECK' })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        document.getElementById('verify-result').textContent = '[' + res.code + '] ' + res.message;
        refresh();
      })
      .catch(function () {
        document.getElementById('verify-result').textContent = '[PREVIEW] Run `php -S 127.0.0.1:8080 -t public` for live HMAC verification.';
      });
  });

  refresh();
})();
