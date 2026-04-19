jQuery(function ($) {
  'use strict';

  if (!window.ApplePaySession) {
    return;
  }
  // --- Insert Apple Pay button Top -- Express Checkout ---
  if (amp_apple_pay.position === '1') {

    const buttonHtml = `
      <div class="express-checkout-container" id="express_checkout_container">
        <div class="express-checkout-title"><span>Express Checkout</span></div>
        <div class="express-checkout-buttons">
          <div id="apple_pay_button"></div>
        </div>
        <div class="express-checkout-divider">
          <span>Or continue below</span>
        </div>
      </div>
    `;
    function isBlockCheckout() {
      return document.querySelector('form.wc-block-components-form, form.wc-block-checkout__form');
    }

    function isClassicCheckout() {
      return document.querySelector('form.woocommerce-checkout');
    }
    function isClassicCheckoutReady() {
      const total = document.querySelector('.order-total .amount, .order-total .woocommerce-Price-amount');
      return total && total.textContent.trim().length > 0;
    }
    function isBlockCheckoutReady() {
      if (!window.wp || !wp.data) return false;

      try {
        const cart = wp.data.select('wc/store/cart');
        const totals = cart?.getCartTotals?.();
        return totals && totals.currency_code;
      } catch (e) {
        return false;
      }
    }
    function isCheckoutFullyReady() {
      if (isBlockCheckout()) {
        return isBlockCheckoutReady();
      }

      if (isClassicCheckout()) {
        return isClassicCheckoutReady();
      }

      return false;
    }

    // --- Detect both classic and block checkout ---
    const interval = setInterval(() => {

      if (!isCheckoutFullyReady()) {
        return; // ⏳ wait for currency & totals
      }

      const container = document.querySelector(
        'form.wc-block-components-form, form.wc-block-checkout__form, form.woocommerce-checkout'
      );

      if (!container || document.getElementById('apple_pay_button')) {
        return;
      }

      container.insertAdjacentHTML('afterbegin', buttonHtml);

      clearInterval(interval);

      attachApplePayHandler();

      if (isBlockCheckout()) {
        observeBlockCheckoutUpdates();
      }

    }, 300);

    // --- Handle Apple Pay button click ---
    function attachApplePayHandler() {
      const applePayButton = document.getElementById("apple_pay_button");
      if (!applePayButton) return;

      let totalAmount = 0;
      let billingData = {};

      // Block-based checkout (modern)
      if (typeof wp !== "undefined" && wp.data && wp.data.select("wc/store/cart")) {
        const { select } = wp.data;
        const cartStore = select("wc/store/cart");
        const cartTotals = cartStore.getCartTotals();
        billingData = cartStore.getCustomerData()?.billingAddress || {};

        if (cartTotals && cartTotals.total_price) {
          totalAmount = parseInt(cartTotals.total_price, 10) / 10 ** cartTotals.currency_minor_unit;
        }
      }

      // Classic checkout (fallback)
      if (!totalAmount || isNaN(totalAmount)) {
        const classicTotal = $(".order-total .amount, #order_review .order-total .woocommerce-Price-amount")
          .text()
          .trim();

        const normalized = classicTotal
          .replace(/[^\d.,]/g, "")
          .replace(/,/g, ".")
          .replace(/[^\d.]/g, "")
          .replace(/\.{2,}/g, ".")
          .replace(/^\.*/, "");

        totalAmount = parseFloat(normalized) || 0;

        billingData = {
          first_name: $("#billing_first_name").val(),
          last_name: $("#billing_last_name").val(),
          email: $("#billing_email").val(),
          phone: $("#billing_phone").val(),
          address: $("#billing_address_1").val(),
          city: $("#billing_city").val(),
          postcode: $("#billing_postcode").val(),
          country: $("#billing_country").val(),
          state: $("#billing_state").val(),
        };
      }
      if (totalAmount <= 0) {
        displayWooCommerceError('Unable to get order total.');
        return;
      }

      loadApplePayButton(billingData, totalAmount);
    }

    // --- Block-based checkout observer ---
    function observeBlockCheckoutUpdates() {
      if (
        typeof wp === "undefined" ||
        typeof wp.data === "undefined" ||
        !wp.data.select("wc/store/cart")
      ) {
        return;
      }

      const { select, subscribe } = wp.data;
      const cartStore = select("wc/store/cart");
      let previousTotal = cartStore.getCartTotals()?.total_price;

      subscribe(() => {
        const newTotals = cartStore.getCartTotals();
        const newTotal = newTotals?.total_price;

        if (newTotal && newTotal !== previousTotal) {
          previousTotal = newTotal;

          const billingData = cartStore.getCustomerData()?.billingAddress;
          const updatedAmount = newTotal / 10 ** newTotals.currency_minor_unit;
          const emailCheck = $('#billing_email').val()?.trim().toLowerCase();
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(emailCheck)) {
            return;
          }
          if (document.getElementById("apple_pay_button")) {
            clearApplePayButton();
            loadApplePayButton(billingData, updatedAmount);
          }
        }
      });
    }
    function clearApplePayButton() {
      document.getElementById("apple_pay_button").innerHTML = "";
    }
    // --- Classic checkout total updates ---
    window.previousTotal = null;
    jQuery(document).on("updated_checkout", function () {
      var billingData = {
        first_name: jQuery("#billing_first_name").val(),
        last_name: jQuery("#billing_last_name").val(),
        email: jQuery("#billing_email").val(),
        phone: jQuery("#billing_phone").val(),
        address: jQuery("#billing_address_1").val(),
        city: jQuery("#billing_city").val(),
        postcode: jQuery("#billing_postcode").val(),
        country: jQuery("#billing_country").val(),
        state: jQuery("#billing_state").val(),
      };
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(billingData.email)) {
        return;
      }
      var totalElement = jQuery(".order-total .amount").text().replace(/[^0-9.]/g, "");
      if (totalElement == null) {
        totalElement = jQuery("#order_review").find(".order-total .woocommerce-Price-amount").text();
      }

      if (totalElement.length) {
        const currentTotal = totalElement.replace(/[^0-9.]/g, "");
        if (window.previousTotal !== null && window.previousTotal !== currentTotal) {
          if (document.getElementById("apple_pay_button")) {
            clearApplePayButton();
            loadApplePayButton(billingData, currentTotal);
          }
        }
        window.previousTotal = currentTotal;
      }
    });
  }
  // --- Insert Apple Pay button Bottom ---
  if (amp_apple_pay.position === '2') {
    // block based checkout for after place order button reload
    (function () {
      const interval = setInterval(() => {
        const placeOrderBtn = document.querySelector(
          '.wp-block-woocommerce-checkout-actions-block'
        );

        if (placeOrderBtn && !document.getElementById('place_order_apple_pay_button')) {
          const bottomHtml = `<div id="amwal-applepay-after-placeorder" style="margin-top: 12px;">
                  <div id="place_order_apple_pay_button"></div>
              </div>`;
          placeOrderBtn.insertAdjacentHTML("beforebegin", bottomHtml);
          clearInterval(interval);
        }
      }, 500);
    })();


    (function () {

      if (
        (typeof wp === 'undefined' ||
          !wp.data ||
          !wp.data.select('wc/store/cart') && isBlockCheckout())
      ) {
        return;
      }

      const { select, subscribe } = wp.data;
      const cartStore = select('wc/store/cart');

      let previousSignature = null;
      let debounceTimer = null;
      let ajaxInProgress = false;

      function getBillingData() {
        const customer = cartStore.getCustomerData()?.billingAddress || {};

        return {
          first_name: (customer.first_name || '').toLowerCase(),
          last_name: (customer.last_name || '').toLowerCase(),
          email: (customer.email || '').toLowerCase(),
          phone: customer.phone || '',
          address: (customer.address_1 || '').toLowerCase(),
          city: (customer.city || '').toLowerCase(),
          postcode: customer.postcode || '',
          country: customer.country || '',
          state: customer.state || ''
        };
      }

      function getOrderTotal() {
        const totals = cartStore.getCartTotals();
        if (!totals || !totals.total_price) {
          return '';
        }

        return (
          parseInt(totals.total_price, 10) /
          Math.pow(10, totals.currency_minor_unit)
        ).toFixed(2);
      }

      function buildSignature(billingData, total) {
        return JSON.stringify(billingData) + '|' + total;
      }
      function hasCheckoutErrors() {
        const errors = select('wc/store/validation').getValidationErrors();
        return Object.keys(errors).length > 0;
      }
      function hasBlockValidationErrors() {
        return document.querySelectorAll(
          '.wc-block-components-validation-error'
        ).length > 0;
      }

      // 🔥 Subscribe to cart changes
      subscribe(() => {

        clearTimeout(debounceTimer);

        debounceTimer = setTimeout(() => {

          // ❌ Prevent parallel reloads
          if (ajaxInProgress) {
            return;
          }

          const billingData = getBillingData();
          const currentTotal = getOrderTotal();
          if (!currentTotal) {
            return;
          }

          if (hasCheckoutErrors() || hasBlockValidationErrors()) {
            return;
          }

          const signature = buildSignature(billingData, currentTotal);

          // ❌ Nothing changed → exit
          if (signature === previousSignature) {
            return;
          }

          previousSignature = signature;
          ajaxInProgress = true;
          if (document.getElementById('place_order_apple_pay_button')) {
            $('#place_order_apple_pay_button').empty();
            loadApplePayButton(billingData, currentTotal, true);
          }

          ajaxInProgress = false;

        }, 600); // ⏳ debounce

      });

    })();

    // classic checkout after place order button reload
    (function ($) {

      let previousSignature = null;
      let debounceTimer = null;
      let debounceTimer2 = null;
      let ajaxInProgress = false;

      function getBillingData() {
        return {
          first_name: $('#billing_first_name').val()?.trim().toLowerCase() || '',
          last_name: $('#billing_last_name').val()?.trim().toLowerCase() || '',
          email: $('#billing_email').val()?.trim().toLowerCase() || '',
          phone: $('#billing_phone').val()?.trim() || '',
          address: $('#billing_address_1').val()?.trim().toLowerCase() || '',
          city: $('#billing_city').val()?.trim().toLowerCase() || '',
          postcode: $('#billing_postcode').val()?.trim() || '',
          country: $('#billing_country').val() || '',
          state: $('#billing_state').val() || ''
        };
      }

      function getOrderTotal() {
        let total = $('.order-total .amount').first().text();

        if (!total) {
          total = $('#order_review')
            .find('.order-total .woocommerce-Price-amount')
            .first()
            .text();
        }

        return total ? total.replace(/[^0-9.]/g, '') : '';
      }

      function buildSignature(billingData, total) {
        return JSON.stringify(billingData) + '|' + total;
      }

      // 🔥 GENERIC VALIDATION BASED ON WOO ATTRIBUTES
      function isCheckoutFormValid() {

        // Validate only visible required checkout fields
        const invalidFields = $('form.checkout [aria-required="true"][aria-invalid="true"]')
          .filter(':visible')              // ignore hidden fields
          .not('.create-account input');   // ignore account creation section

        if (invalidFields.length > 0) {
          return false;
        }

        // Billing email validation
        let emailField = $('form.checkout input[name="billing_email"]:visible');

        if (emailField.length) {
          const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
          if (!emailRegex.test(emailField.val()?.trim())) {
            return false;
          }
        }

        return true;
      }

      $(document).on('updated_checkout', function () {

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () {

          const billingData = getBillingData();
          const currentTotal = getOrderTotal();

          if (!currentTotal) {
            return;
          }
          // 🔥 USE NEW GENERIC VALIDATION
          if (!isCheckoutFormValid()) {
            $('#place_order_apple_pay_button').empty();
            return;
          }
          const signature = buildSignature(billingData, currentTotal);

          // ❌ Nothing changed → exit
          if (signature === previousSignature) {
            return;
          }

          previousSignature = signature;

          // ❌ Prevent parallel reloads
          if (ajaxInProgress) {
            return;
          }

          ajaxInProgress = true;

          if ($('#place_order_apple_pay_button').length) {
            $('#place_order_apple_pay_button').empty();
            loadApplePayButton(billingData, currentTotal, true);
          }

          ajaxInProgress = false;

        }, 600); // ⏳ debounce delay

      });

      // 🔥 GENERIC EVENT LISTENER FOR ANY REQUIRED FIELD
      $(document).on(
        'input change',
        'form.checkout input, form.checkout select, form.checkout textarea',
        function () {
          clearTimeout(debounceTimer2);
          debounceTimer2 = setTimeout(function () {
            $(document.body).trigger('updated_checkout');
          }, 600);
        }
      );

      $(document).on('checkout_error', function () {
        $('#place_order_apple_pay_button').empty();
      });

    })(jQuery);
  }
  function placeOrderApplePayButton() {
    let applePayData = typeof amp_apple_pay.appleJsonData === 'string'
      ? JSON.parse(amp_apple_pay.appleJsonData)
      : { ...amp_apple_pay.appleJsonData };
    // ✅ Replace ApplePayElementId
    applePayData.ApplePayElementId = 'place_order_apple_pay_button';
    // ✅ Remove unwanted fields
    delete applePayData.RequiredBillingContactFields;
    delete applePayData.RequiredShippingContactFields;
    return JSON.stringify(applePayData);
  }
  // --- Load applepay / Ajax call ---
  function loadApplePayButton(billingData, totalAmount, afterPlaceOrder = false) {
    if (afterPlaceOrder) {
      var applePayData = placeOrderApplePayButton();
    } else {
      var applePayData = amp_apple_pay.appleJsonData;
    }

    jQuery.ajax({
      url: amp_apple_pay.ajax_url,
      type: "POST",
      data: {
        action: "amwalpay_process_apple_pay",
        security: amp_apple_pay.apple_pay_nonce,
        billing_data: billingData,
        total_amount: totalAmount,
        product_id: amp_apple_pay.product_id,
        apple_data: applePayData,
      },
      success: function (response) {
        if (response.success) {
          var data = JSON.parse(response.data.apple_data);
          callApplePaySmartBox(data);
        } else {
          if (response.data.success === 0) {
            return;
          }
          displayWooCommerceError(response.data);
        }
      },
    });
  }

  // --- SmartBox configuration ---
  function callApplePaySmartBox(data) {
    if (document.getElementById("apple_pay_button")) {
      $('#apple_pay_button').empty();
    }
    if (document.getElementById("place_order_apple_pay_button")) {
      $('#place_order_apple_pay_button').empty();
    }

    configure(data, true);
    SmartBox.Checkout.addPayWithApplePayButton();
  }
});