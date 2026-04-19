( function () {
    'use strict';
    
    const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
    const { createElement } = window.wp.element;
    const { decodeEntities } = window.wp.htmlEntities;
    const { __ } = window.wp.i18n;

    // Load settings from PHP
    const settings = window.wc.wcSettings.getSetting('amwal_data', {});

    // Gateway label
    const label = decodeEntities(settings.title) || __('Amwal Pay', 'amwalpay-for-woocommerce');

    // Description (shown in block checkout)
    const Content = () => createElement('p', {}, decodeEntities(settings.description || ''));

    // Icon component
    const Icon = () =>
        settings.icon
            ? createElement('img', {
                  src: settings.icon,
                  id: 'amwal-logo',
                  style: {
                      maxWidth: '70px',
                      float: 'right',
                      paddingTop: '6px',
                  },
              })
            : null;

    // Label with icon inline
    const LabelWithIcon = () =>
        createElement(
            'span',
            { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', width: '100%' } },
            label,
            createElement(Icon)
        );

    // Payment method registration object
    const Block_Gateway = {
        name: 'amwal',
        label: createElement(LabelWithIcon),
        content: createElement(Content),
        edit: createElement(Content),
        canMakePayment: () => true, // Here you can add checks (e.g., currency, country)
        ariaLabel: label,
        supports: {
            features: settings.supports,
        },
    };

    // Register payment method
    registerPaymentMethod(Block_Gateway);
})();
