jQuery(document).ready(function($) {
    $('#taics-activate-license-btn').on('click', function(e) {
        e.preventDefault();
        const licenseKey = $('#taics-license-input').val().trim();
        if (!licenseKey) {
            alert('Please enter a license key.');
            return;
        }

        $.ajax({
            url: taics_license.ajax_url,
            type: 'POST',
            data: {
                action: 'taics_activate_license',
                license_key: licenseKey,
                nonce: taics_license.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('License activated successfully. Please refresh the page.');
                    window.location.reload();
                } else {
                    alert('License activation failed: ' + response.data);
                }
            },
            error: function() {
                alert('License activation AJAX error.');
            }
        });
    });
});
