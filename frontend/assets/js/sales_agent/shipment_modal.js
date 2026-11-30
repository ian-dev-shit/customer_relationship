/**
 * Shipment / Waybill modal controller.
 *
 * Ang initial content at values ay galing sa shipment_controller.php.
 * Ang submit ay direktang AJAX papuntang FastAPI:
 *   POST /api/sales/shipments/sender
 *
 * Pattern reference: assets/js/sales_agent/quote_modal.js
 */
(function () {
  'use strict';

  const MODAL_ID = 'shipmentModal';
  const FORM_ID = 'shipmentForm';

  function getModal() {
    return document.getElementById(MODAL_ID);
  }

  function getForm() {
    return document.getElementById(FORM_ID);
  }

  function fieldValue(name) {
    const form = getForm();
    if (!form || !form.elements[name]) return '';
    return String(form.elements[name].value || '').trim();
  }

  function setFieldValue(name, value) {
    const form = getForm();
    if (!form || !form.elements[name]) return;
    form.elements[name].value = value === null || value === undefined ? '' : value;
  }

  function optionalValue(name) {
    const value = fieldValue(name);
    return value !== '' ? value : null;
  }

  function showError(message) {
    const box = document.getElementById('shipmentFormError');
    const text = document.getElementById('shipmentFormErrorText');
    if (text) text.textContent = message || 'Failed to create shipment.';
    if (box) box.classList.remove('hidden');
  }

  function hideError() {
    const box = document.getElementById('shipmentFormError');
    if (box) box.classList.add('hidden');
  }

  function showSuccess(message) {
    const box = document.getElementById('shipmentFormSuccess');
    const text = document.getElementById('shipmentFormSuccessText');
    if (text) text.textContent = message || 'Shipment created successfully.';
    if (box) box.classList.remove('hidden');
  }

  /**
   * Optional: populate the form from a lead object (JS-triggered path).
   * Sa normal flow, server-rendered values na galing shipment_controller.php
   * ang gamit dahil sa ?shipment_for=<id>.
   */
  function populateShipmentModal(lead) {
    if (!lead) return;

    const id = lead.id || lead.lead_id || '';
    setFieldValue('inquiry_id', id);

    const amount = parseFloat(lead.estimated_amount ?? lead.estimated_price ?? 0);
    if (amount > 0) {
      setFieldValue('declared_value', amount);
    }

    const codeEl = document.getElementById('shipmentInquiryCode');
    if (codeEl) {
      codeEl.textContent = lead.inquiry_code || ('INQ-' + String(id).substring(0, 8));
    }

    const companyEl = document.getElementById('shipmentInquiryCompany');
    if (companyEl) {
      companyEl.textContent = lead.company_name || 'None';
    }
  }

  window.openShipmentModal = function (lead) {
    const modal = getModal();
    if (!modal) return;

    if (lead) {
      populateShipmentModal(lead);
    }

    hideError();
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    const companyInput = getForm() && getForm().elements['consignee_company_name'];
    if (companyInput) {
      setTimeout(function () {
        companyInput.focus();
      }, 60);
    }
  };

  window.closeShipmentModal = function () {
    const modal = getModal();
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    // Kapag galing sa ?shipment_for=<id>, linisin ang URL para hindi na
    // mag-auto-open ang modal kapag nag-refresh ang page.
    const url = new URL(window.location.href);
    if (url.searchParams.has('shipment_for')) {
      url.searchParams.delete('shipment_for');
      window.location.href = url.toString();
    }
  };

  window.handleCreateShipment = async function (event) {
    event.preventDefault();

    const form = getForm();
    if (!form) return;

    const submitBtn = document.getElementById('shipmentSubmitBtn');
    const doneBtn = document.getElementById('shipmentDoneBtn');

    hideError();

    // Required fields (tumutugma sa ShipmentCreateSchema)
    const required = ['inquiry_id', 'consignee_company_name', 'consignee_address'];
    const missing = required.filter(function (name) {
      return fieldValue(name) === '';
    });

    if (missing.length) {
      showError('Kulang ang required fields: ' + missing.join(', ') + '.');
      return;
    }

    const payload = {
      inquiry_id: fieldValue('inquiry_id'),
      // consignment_note_number at shipper_reference ay auto-generated ng backend.

      consignee_company_name: fieldValue('consignee_company_name'),
      consignee_contact_person: optionalValue('consignee_contact_person'),
      consignee_address: fieldValue('consignee_address'),
      consignee_city: optionalValue('consignee_city'),
      consignee_state: optionalValue('consignee_state'),
      consignee_country: optionalValue('consignee_country'),
      consignee_zip_code: optionalValue('consignee_zip_code'),
      consignee_telephone: optionalValue('consignee_telephone'),

      package_type: fieldValue('package_type') || 'PARCEL',
      parcel_size: optionalValue('parcel_size'),
      declared_value: parseFloat(fieldValue('declared_value')) || 0,
      declared_currency: fieldValue('declared_currency') || 'PHP',
      dimensions_cms: optionalValue('dimensions_cms'),
      quantity: parseInt(fieldValue('quantity'), 10) || 1,
      chargeable_weight: fieldValue('chargeable_weight') !== ''
        ? parseFloat(fieldValue('chargeable_weight'))
        : null,

      transport_mode: fieldValue('transport_mode') || 'AIR',
      delivery_speed: fieldValue('delivery_speed') || 'NEXT_DAY',
      handling_terms: optionalValue('handling_terms'),
      notes: optionalValue('notes')
    };

    const originalLabel = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Creating...';
    }

    try {
      const config = window.APP_CONFIG || {};
      const apiBase = String(config.API_BASE_URL || '').replace(/\/$/, '');
      const response = await fetch(apiBase + '/api/sales/shipments/sender', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': 'Bearer ' + (config.ACCESS_TOKEN || '')
        },
        body: JSON.stringify(payload)
      });

      const result = await response.json().catch(function () {
        return {};
      });

      if (!response.ok) {
        let detail = result.detail || result.message || 'Failed to create shipment.';
        if (Array.isArray(detail)) {
          detail = detail.map(function (item) {
            return item.msg || JSON.stringify(item);
          }).join(', ');
        } else if (typeof detail === 'object') {
          detail = JSON.stringify(detail);
        }
        throw new Error(detail);
      }

      const data = result && result.data ? result.data : {};
      const note = data.consignment_note_number || '—';
      const ref = data.shipper_reference || '—';

      // I-lock ang form at ipakita ang success state
      Array.prototype.forEach.call(form.elements, function (el) {
        if (['INPUT', 'SELECT', 'TEXTAREA'].indexOf(el.tagName) !== -1) {
          el.disabled = true;
        }
      });

      if (submitBtn) submitBtn.classList.add('hidden');
      if (doneBtn) doneBtn.classList.remove('hidden');

      showSuccess('Shipment created successfully! Consignment No: ' + note + ' • Shipper Ref: ' + ref);

      if (typeof window.showToast === 'function') {
        window.showToast('Shipment created successfully!', 'success');
      }
    } catch (err) {
      showError(err && err.message ? err.message : 'Failed to create shipment.');
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalLabel;
      }
    }
  };

  document.addEventListener('DOMContentLoaded', function () {
    const modal = getModal();
    if (modal && modal.getAttribute('data-auto-open') === '1') {
      window.openShipmentModal();
    }
  });
})();