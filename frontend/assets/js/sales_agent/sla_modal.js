/**
 * SLA contract modal controller.
 *
 * - Existing-contract check: GET /api/sales/sla/check/{inquiry_id}
 * - Templates:               GET /api/sales/sla-templates/?active_only=true
 * - Submit:                  native POST to my_leads.php (action=create_sla)
 *                            handled by frontend/src/controllers/sales_agent/sla_route.php
 *
 * Kung may existing SLA na, read-only ang modal at hindi pinapayagang
 * gumawa ng duplicate.
 */
(function () {
  'use strict';

  const MODAL_ID = 'slaModal';
  const FORM_ID = 'slaForm';

  let currentLead = null;

  function byId(id) {
    return document.getElementById(id);
  }

  function getModal() {
    return byId(MODAL_ID);
  }

  function getForm() {
    return byId(FORM_ID);
  }

  function apiBase() {
    const config = window.APP_CONFIG || {};
    return String(config.API_BASE_URL || '').replace(/\/$/, '');
  }

  function authHeaders() {
    const config = window.APP_CONFIG || {};
    return {
      'Authorization': 'Bearer ' + (config.ACCESS_TOKEN || ''),
      'Content-Type': 'application/json'
    };
  }

  function setValue(name, value) {
    const form = getForm();
    if (!form || !form.elements[name]) return;
    form.elements[name].value = value === null || value === undefined ? '' : value;
  }

  function showState(activeId) {
    ['slaLoadingState', 'slaErrorState', 'slaExistingState', 'slaForm'].forEach(function (id) {
      const el = byId(id);
      if (el) el.classList.add('hidden');
    });

    const active = byId(activeId);
    if (active) active.classList.remove('hidden');
  }

  function showError(message) {
    const text = byId('slaErrorText');
    if (text) text.textContent = message || 'Unknown error.';
    showState('slaErrorState');
  }

  function toDateInput(date) {
    const pad = function (n) {
      return String(n).padStart(2, '0');
    };
    return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
  }

  function setDefaultDates() {
    const today = new Date();
    const next = new Date(today);
    next.setFullYear(next.getFullYear() + 1);
    setValue('start_date', toDateInput(today));
    setValue('end_date', toDateInput(next));
  }

  function deriveMode(lead) {
    const haystack = String(
      (lead && (lead.service_type || lead.freight_mode || lead.service)) || ''
    ).toLowerCase();

    if (haystack.indexOf('sea') !== -1) return 'SEA';
    if (
      haystack.indexOf('land') !== -1 ||
      haystack.indexOf('ftl') !== -1 ||
      haystack.indexOf('ltl') !== -1
    ) {
      return 'LAND';
    }
    return 'AIR';
  }

  function prefillFromLead(lead) {
    if (!lead) return;

    setValue('inquiry_id', lead.id || lead.lead_id || '');
    setValue('mode', deriveMode(lead));
    setValue('origin', lead.origin || '');
    setValue('destination', lead.destination || '');
    setValue('rate_basis', lead.rate_basis || 'per kg');
    setValue('payment_terms', lead.payment_terms || 'NET 30');

    const amount = parseFloat(lead.estimated_amount ?? lead.estimated_price ?? lead.agreed_price ?? 0);
    if (amount > 0) {
      setValue('rate', amount);
    }

    const reasonInput = byId('modalSlaReasonInput');
    setValue('sla_reason', reasonInput ? reasonInput.value : (lead.sla_reason || ''));

    const codeEl = byId('slaInquiryCode');
    if (codeEl) {
      codeEl.textContent = lead.inquiry_code || ('INQ-' + String(lead.id || '').substring(0, 8));
    }

    const companyEl = byId('slaInquiryCompany');
    if (companyEl) {
      companyEl.textContent = lead.company_name || '—';
    }
  }

  function formatDate(value) {
    if (!value) return '—';
    const date = new Date(value);
    if (isNaN(date.getTime())) return String(value);
    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function renderExisting(contract) {
    const noEl = byId('slaExistingContractNo');
    if (noEl) noEl.textContent = contract.contract_no || '—';

    const statusEl = byId('slaExistingStatus');
    if (statusEl) statusEl.textContent = contract.status || '—';

    const createdEl = byId('slaExistingCreated');
    if (createdEl) createdEl.textContent = formatDate(contract.created_at);

    const pdfEl = byId('slaExistingPdf');
    if (pdfEl) pdfEl.textContent = contract.pdf_path || 'Not generated';
  }

  async function fetchExisting(leadId) {
    const res = await fetch(apiBase() + '/api/sales/sla/check/' + encodeURIComponent(leadId), {
      method: 'GET',
      headers: authHeaders()
    });

    const result = await res.json().catch(function () {
      return {};
    });

    if (!res.ok) {
      throw new Error(result.detail || result.message || 'Failed to check SLA contract.');
    }

    return result;
  }

  async function loadTemplates() {
    const select = byId('slaTemplateSelect');
    if (!select || select.dataset.loaded === '1') return;

    try {
      const res = await fetch(apiBase() + '/api/sales/sla-templates/?active_only=true', {
        method: 'GET',
        headers: authHeaders()
      });

      const result = await res.json().catch(function () {
        return {};
      });

      if (!res.ok) return;

      const templates = Array.isArray(result.data) ? result.data : [];
      templates.forEach(function (template) {
        if (!template || !template.id) return;
        const option = document.createElement('option');
        option.value = template.id;
        option.textContent = template.name + (template.mode ? ' (' + template.mode + ')' : '');
        option.dataset.template = JSON.stringify(template);
        select.appendChild(option);
      });

      select.dataset.loaded = '1';
    } catch (err) {
      // Manual entry pa rin ang fallback kapag hindi ma-load ang templates.
      console.warn('SLA templates fetch failed:', err);
    }
  }

  function applyTemplate(template) {
    if (!template) return;

    const fields = [
      'mode',
      'transit_days',
      'pickup_window_hours',
      'ontime_target_pct',
      'tracking_interval_hours',
      'claims_response_hours',
      'late_credit_pct_per_day',
      'credit_cap_pct',
      'liability_limit_pct'
    ];

    fields.forEach(function (key) {
      if (template[key] !== undefined && template[key] !== null) {
        setValue(key, template[key]);
      }
    });
  }

  async function runCheck() {
    const leadId = currentLead && (currentLead.id || currentLead.lead_id);
    if (!leadId) {
      showError('Walang inquiry ID na naipasa para sa SLA contract.');
      return;
    }

    showState('slaLoadingState');

    try {
      const result = await fetchExisting(leadId);
      if (result.exists && result.data) {
        renderExisting(result.data);
        showState('slaExistingState');
      } else {
        showState('slaForm');
        loadTemplates();
      }
    } catch (err) {
      showError(err && err.message ? err.message : 'Failed to check SLA contract.');
    }
  }

  window.openSlaModal = function (lead) {
    const modal = getModal();
    if (!modal) return;

    currentLead = lead || null;
    prefillFromLead(currentLead);
    setDefaultDates();

    const submitBtn = byId('slaSubmitBtn');
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="fa-solid fa-file-contract"></i><span>Create SLA Contract</span>';
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    runCheck();
  };

  window.closeSlaModal = function () {
    const modal = getModal();
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  };

  window.retrySlaCheck = function () {
    runCheck();
  };

  document.addEventListener('DOMContentLoaded', function () {
    const templateSelect = byId('slaTemplateSelect');
    if (templateSelect) {
      templateSelect.addEventListener('change', function () {
        const option = this.options[this.selectedIndex];
        if (!option || !option.dataset.template) return;
        try {
          applyTemplate(JSON.parse(option.dataset.template));
        } catch (err) {
          console.warn('Invalid SLA template payload:', err);
        }
      });
    }

    const form = getForm();
    if (form) {
      form.addEventListener('submit', function () {
        const submitBtn = byId('slaSubmitBtn');
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Creating...</span>';
        }
      });
    }
  });
})();