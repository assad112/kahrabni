jQuery(function ($) {
    'use strict';
    // Function to get query parameter by name
    function getQueryParam(error) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(error);
    }
    // Check if "error" parameter exists in the URL
    const errorMessage = getQueryParam('error');
    if (errorMessage) {
        displayWooCommerceError(decodeURIComponent(errorMessage))
    }
});
function displayWooCommerceError(message) {
    // Remove any existing error messages
    jQuery('.error-message').remove();
    // Create the error message container
    const errorMessage = jQuery(`
        <div class="error-message">
            <p>${message}</p>
            <button class="close-error">&times;</button>
        </div>
    `);
    // Append the error message to the body
    jQuery('body').append(errorMessage);
    // Add functionality to close the error message when the close button is clicked
    errorMessage.find('.close-error').on('click', function () {
        errorMessage.css({ opacity: 0, transform: 'translateX(100%)' });
        setTimeout(() => errorMessage.remove(), 300); // Wait for the transition to finish
    });
}
function displayOverlay() {
    const loaderOverlay = document.createElement('div');
    loaderOverlay.id = 'amwal-loader-overlay';
    // 🚫 Prevent clicks and scrolling
    document.body.style.pointerEvents = 'none';
    document.body.style.overflow = 'hidden';
    document.body.appendChild(loaderOverlay);
  }