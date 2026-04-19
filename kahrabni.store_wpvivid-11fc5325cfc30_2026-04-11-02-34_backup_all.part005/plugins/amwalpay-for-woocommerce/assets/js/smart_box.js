( function () {
    'use strict';
    // Parse JSON string to JavaScript object
    var data = JSON.parse(sm.jsonData);
    configure(data, false);
    if (sm.payment_view === '3') {
        window.location.href = SmartBox.Checkout.getSmartBoxUrl();
        } else {
            SmartBox.Checkout.showSmartBox();
        }
})();