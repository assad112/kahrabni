function configure(data, applepay = false) {
    
    if (data["MID"] === "" || data["TID"] === "") {
        displayWooCommerceError('Please ensure you are entering merchant , terminal keys');
        return;
    }
    if (data["RequestSource"] && data["RequestSource"] !== "Checkout_WooCommerce") {
        data["RequestSource"] = "Checkout_WooCommerce";
    }
    var callback =
        (typeof amp_apple_pay !== "undefined" && amp_apple_pay.callback)
            ? amp_apple_pay.callback
            : sm.callback;
    var cancel_url =
        (typeof sm !== "undefined" && sm.cancel_url)
            ? sm.cancel_url
            : false;

    const config = {
        ...data,

        completeCallback: function (data) {
            var dateResponse = data.data.data;

            if (applepay) {
                displayOverlay();
            }
            window.location =
                callback +
                '&amount=' + dateResponse.amount +
                '&currencyId=' + dateResponse.currencyId +
                '&customerId=' + dateResponse.customerId +
                '&customerTokenId=' + dateResponse.customerTokenId +
                '&merchantReference=' + dateResponse.merchantReference +
                '&responseCode=' + data.data.responseCode +
                '&transactionId=' + dateResponse.transactionId +
                '&transactionTime=' + dateResponse.transactionTime +
                '&secureHashValue=' + dateResponse.secureHashValue +
                '&message=' + dateResponse.message +
                '&applePayContactInfo=' + JSON.stringify(dateResponse.applePayContactInfo);
        },

        errorCallback: function (data) {
            console.log(data);
            if (applepay) {
                const errorList = data?.data?.errorList;
                if (Array.isArray(errorList) && errorList.length > 0) {
                    displayWooCommerceError(errorList[0]);
                }
            }
        },
    };
    if (cancel_url) {
        config.cancelCallback = function () {
            window.location = cancel_url;
        }
    }
    delete SmartBox.Checkout.isApplePayPageReadyCallback;

    if (applepay) {
        config.isApplePayPageReadyCallback = function (data) {
            if (data?.data?.canMakeApplePayPayments) {
                const btn = document.getElementById("apple_pay_button");
                if (btn) {
                    document.getElementById("express_checkout_container").style.display = "block";
                }
            }
        };
    }

    SmartBox.Checkout.configure = config;
}
