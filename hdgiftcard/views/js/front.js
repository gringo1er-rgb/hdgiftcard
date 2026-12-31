/* HDGiftCard — Live Preview Configurator + Checkout AJAX Balance Verification */
(function () {
  'use strict';

  /* ---------- 1. LIVE CONFIGURATOR ---------- */
  var cfgEl = document.getElementById('hdgc-configurator');
  if (cfgEl) {
    var addUrl = cfgEl.getAttribute('data-add-url');
    var minAmt = parseFloat(cfgEl.getAttribute('data-min') || '10');
    var maxAmt = parseFloat(cfgEl.getAttribute('data-max') || '500');

    var liveCard = document.getElementById('hdgc-live-card');
    var prevAmt = document.getElementById('hdgc-prev-amount');
    var prevRec = document.getElementById('hdgc-prev-recipient');
    var prevSender = document.getElementById('hdgc-prev-sender');
    var prevMsg = document.getElementById('hdgc-prev-message');
    var btnAmt = document.getElementById('hdgc-btn-amount');

    var designBtns = Array.prototype.slice.call(cfgEl.querySelectorAll('.hdgc-design-btn'));
    var amtBtns = Array.prototype.slice.call(cfgEl.querySelectorAll('.hdgc-amt-btn'));
    var customAmtEl = document.getElementById('hdgc-custom-amount');
    var recNameEl = document.getElementById('hdgc-recipient-name');
    var recEmailEl = document.getElementById('hdgc-recipient-email');
    var senderEl = document.getElementById('hdgc-sender-name');
    var sendDateEl = document.getElementById('hdgc-send-date');
    var msgEl = document.getElementById('hdgc-message');
    var errEl = document.getElementById('hdgc-form-error');
    var addBtn = document.getElementById('hdgc-add-btn');

    var selectedDesignId = designBtns.length ? parseInt(designBtns[0].getAttribute('data-id'), 10) : 1;
    var selectedAmt = 50;
    amtBtns.forEach(function (b) {
      if (b.classList.contains('is-selected')) {
        selectedAmt = parseFloat(b.getAttribute('data-amount') || '50');
      }
    });

    function fmtAmt(v) {
      return Number(v).toLocaleString('fr-FR', { minimumFractionDigits: v % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 }) + ' €';
    }

    function updateAmountUI(val) {
      selectedAmt = val;
      var txt = fmtAmt(val);
      if (prevAmt) prevAmt.textContent = txt;
      if (btnAmt) btnAmt.textContent = txt;
    }

    designBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        designBtns.forEach(function (b) { b.classList.remove('is-selected'); });
        btn.classList.add('is-selected');
        selectedDesignId = parseInt(btn.getAttribute('data-id'), 10);
        if (liveCard) {
          liveCard.style.backgroundImage = 'url("' + btn.getAttribute('data-img') + '")';
          liveCard.style.color = btn.getAttribute('data-text-color') || '#FFFFFF';
        }
      });
    });

    amtBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        amtBtns.forEach(function (b) { b.classList.remove('is-selected'); });
        btn.classList.add('is-selected');
        if (customAmtEl) customAmtEl.value = '';
        updateAmountUI(parseFloat(btn.getAttribute('data-amount') || '50'));
      });
    });

    if (customAmtEl) {
      customAmtEl.addEventListener('input', function () {
        var v = parseFloat(customAmtEl.value);
        if (!isNaN(v) && v > 0) {
          amtBtns.forEach(function (b) { b.classList.remove('is-selected'); });
          updateAmountUI(v);
        }
      });
    }

    if (recNameEl && prevRec) {
      recNameEl.addEventListener('input', function () {
        prevRec.textContent = recNameEl.value.trim() || 'Votre proche';
      });
    }
    if (senderEl && prevSender) {
      senderEl.addEventListener('input', function () {
        prevSender.textContent = senderEl.value.trim() || 'Vous';
      });
    }
    if (msgEl && prevMsg) {
      msgEl.addEventListener('input', function () {
        prevMsg.textContent = msgEl.value.trim() ? ('« ' + msgEl.value.trim() + ' »') : '« Un petit plaisir à choisir librement sur la boutique… »';
      });
    }

    if (addBtn) {
      addBtn.addEventListener('click', function () {
        errEl.style.display = 'none';
        if (isNaN(selectedAmt) || selectedAmt < minAmt || selectedAmt > maxAmt) {
          errEl.textContent = 'Le montant doit être compris entre ' + minAmt + ' € et ' + maxAmt + ' €.';
          errEl.style.display = 'block';
          return;
        }

        addBtn.disabled = true;
        fetch(addUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            id_design: selectedDesignId,
            amount: selectedAmt,
            recipient_name: recNameEl ? recNameEl.value.trim() : '',
            recipient_email: recEmailEl ? recEmailEl.value.trim() : '',
            sender_name: senderEl ? senderEl.value.trim() : '',
            send_date: sendDateEl ? sendDateEl.value : '',
            message: msgEl ? msgEl.value.trim() : ''
          })
        })
          .then(function (r) { return r.json(); })
          .then(function (data) {
            if (!data.ok || !data.checkout_url) {
              errEl.textContent = data.error || 'Impossible d’ajouter la carte cadeau au panier.';
              errEl.style.display = 'block';
              addBtn.disabled = false;
              return;
            }
            window.location.href = data.checkout_url;
          })
          .catch(function () {
            errEl.textContent = 'Erreur réseau. Merci de réessayer.';
            errEl.style.display = 'block';
            addBtn.disabled = false;
          });
      });
    }
  }

  /* ---------- 2. CHECKOUT PAYMENT BALANCE CHECK ---------- */
  var payForm = document.getElementById('hdgc-payment-form');
  if (payForm) {
    var checkUrl = payForm.getAttribute('data-check-url');
    var mixedEnabled = payForm.getAttribute('data-mixed-enabled') === '1';
    var codeInput = document.getElementById('hdgc-pay-code');
    var checkBtn = document.getElementById('hdgc-pay-check-btn');
    var fb = document.getElementById('hdgc-pay-feedback');

    function doCheck() {
      var code = (codeInput ? codeInput.value : '').trim();
      if (!code) return;
      fb.style.display = 'block';
      fb.className = 'hdgc-pay-feedback';
      fb.textContent = 'Vérification du solde en cours…';

      fetch(checkUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code: code })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data.ok) {
            fb.className = 'hdgc-pay-feedback hdgc-pay-feedback--err';
            fb.textContent = data.error || 'Carte cadeau invalide.';
            return;
          }
          if (data.covers_full) {
            fb.className = 'hdgc-pay-feedback hdgc-pay-feedback--ok';
            fb.innerHTML = '<strong>Carte valide !</strong> Solde disponible : <strong>' + data.balance_formatted + '</strong> (valable jusqu’au ' + data.expires_fr + ').<br>' +
              'Votre commande de <strong>' + data.cart_total_formatted + '</strong> sera réglée intégralement (solde restant après achat : <strong>' + data.remaining_after_formatted + '</strong>). Cliquez sur <strong>Commander</strong> pour valider.';
          } else if (mixedEnabled) {
            fb.className = 'hdgc-pay-feedback hdgc-pay-feedback--mixed';
            fb.innerHTML = '<strong>Paiement en 2 temps disponible :</strong> votre carte cadeau couvre <strong>' + data.balance_formatted + '</strong> sur votre panier de ' + data.cart_total_formatted + '.<br>' +
              'Reste à régler pour compléter votre panier : <strong>' + data.missing_formatted + '</strong> (par Carte Bancaire, PayPal ou tout autre moyen, sans frais de port supplémentaires).<br>' +
              'Cliquez sur <strong>Commander</strong> pour régler ce complément de panier de ' + data.missing_formatted + ' — votre commande complète sera validée automatiquement dès confirmation du règlement.';
          } else {
            fb.className = 'hdgc-pay-feedback hdgc-pay-feedback--err';
            fb.textContent = 'Solde insuffisant : ' + data.balance_formatted + ' disponibles pour un panier de ' + data.cart_total_formatted + '.';
          }
        })
        .catch(function () {
          fb.className = 'hdgc-pay-feedback hdgc-pay-feedback--err';
          fb.textContent = 'Impossible de vérifier le code pour le moment.';
        });
    }

    if (checkBtn) {
      checkBtn.addEventListener('click', doCheck);
    }
  }
})();
