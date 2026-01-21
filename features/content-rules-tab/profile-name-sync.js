(function($) {
    'use strict';

    const TAICS_Profile_Name_Sync = {
        activeProfile: 1,
        isSaving: false,
        syncTimeout: null,

        init: function() {
            this.bindEvents();
            this.loadCurrentProfileName();
        },

        bindEvents: function() {
            // Listen for profile changes to load the Structure Name from profile data
            $(document).off('taics_profile_loaded.profile-name');
            $(document).on('taics_profile_loaded.profile-name', (e, profileNumber, profileData) => {
                this.activeProfile = profileNumber;
                // Load structure_name from profile data, not from button label
                this.loadStructureNameFromProfile(profileData);
            });

            // Listen for Structure Name changes and sync to profile button
            $('#taics-structure-name').off('input.profile-name blur.profile-name');
            $('#taics-structure-name').on('input.profile-name blur.profile-name', () => {
                // Only sync if NOT currently loading profile data
                // Check flag from profile-buttons.js
                const isLoading = window.TAICS_Profile_Buttons && window.TAICS_Profile_Buttons.isLoadingProfileData;
                if (!isLoading) {
                    this.syncProfileName();
                }
            });
        },

        loadStructureNameFromProfile: function(profileData) {
            // Load structure_name from profile data
            if (profileData && profileData.content_rules && profileData.content_rules.structure_name) {
                // Profile has a custom structure name - use it
                const structureName = profileData.content_rules.structure_name;
                $('#taics-structure-name').val(structureName);
                // Update button label to match loaded name
                this.updateButtonLabel(structureName);
            } else {
                // Profile doesn't have structure name - clear the field
                $('#taics-structure-name').val('');
                // Restore default button label
                this.updateButtonLabel('');
            }
        },

        updateButtonLabel: function(customName) {
            // Apply 7-character limit and UPPERCASE conversion
            let displayLabel = customName.substring(0, 7).toUpperCase();
            // If empty, use "PROFILE" as fallback
            displayLabel = displayLabel || 'PROFILE';

            // Update the profile button label
            const $profileBtn = $(`.taics-profile-btn-wide[data-profile="${this.activeProfile}"]`);
            const $profileLabel = $profileBtn.find('.taics-profile-text');
            $profileLabel.text(displayLabel);

            // Update the title attribute
            const titleText = `Profile ${this.activeProfile} (${displayLabel})`;
            $profileBtn.attr('title', titleText);
        },

        loadCurrentProfileName: function() {
            // This method is no longer used - kept for backward compatibility
        },

        syncProfileName: function() {
            // Get the value from Structure Name field
            let value = $('#taics-structure-name').val().trim();

            // Apply 7-character limit and UPPERCASE conversion
            value = value.substring(0, 7).toUpperCase();

            // If empty, use "PROFILE" as fallback
            const displayLabel = value || 'PROFILE';

            // Update the profile button label in real-time
            const $profileBtn = $(`.taics-profile-btn-wide[data-profile="${this.activeProfile}"]`);
            const $profileLabel = $profileBtn.find('.taics-profile-text');
            $profileLabel.text(displayLabel);

            // Update the title attribute
            const titleText = `Profile ${this.activeProfile} (${displayLabel})`;
            $profileBtn.attr('title', titleText);

            // Debounce the save to server (wait 1 second after user stops typing)
            clearTimeout(this.syncTimeout);
            this.syncTimeout = setTimeout(() => {
                this.saveProfileNameToServer(value);
            }, 1000);
        },

        saveProfileNameToServer: function(customName) {
            if (this.isSaving) {
                return;
            }

            this.isSaving = true;

            const nonce = (window.taicsData && window.taicsData.nonce) ? window.taicsData.nonce : '';
            const ajaxUrl = (window.taicsData && window.taicsData.ajax_url) ? window.taicsData.ajax_url : '/wp-admin/admin-ajax.php';

            if (!nonce) {
                console.error('TAICS: Nonce not found. Cannot save profile name.');
                this.isSaving = false;
                return;
            }

            $.ajax({
                url: ajaxUrl,
                method: 'POST',
                data: {
                    action: 'taics_save_profile_name',
                    nonce: nonce,
                    profile_number: this.activeProfile,
                    profile_name: customName
                },
                success: (response) => {
                    if (response.success) {
                        // Show notification
                        if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                            const displayName = customName || 'PROFILE';
                            window.TAICS_Notifications.show(
                                `Profile ${this.activeProfile} renamed to "${displayName}"`,
                                'success'
                            );
                        }
                    } else {
                        if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                            window.TAICS_Notifications.show(
                                'Failed to save profile name',
                                'error'
                            );
                        }
                    }
                    this.isSaving = false;
                },
                error: (xhr, status, error) => {
                    if (window.TAICS_Notifications && typeof window.TAICS_Notifications.show === 'function') {
                        window.TAICS_Notifications.show(
                            'Error saving profile name',
                            'error'
                        );
                    }
                    this.isSaving = false;
                }
            });
        }
    };

    $(document).ready(function() {
        // Wait 200ms to ensure profile-buttons.js initializes first (it uses 100ms)
        setTimeout(() => {
            TAICS_Profile_Name_Sync.init();
            window.TAICS_Profile_Name_Sync = TAICS_Profile_Name_Sync;
        }, 200);
    });

    window.TAICS_Profile_Name_Sync = TAICS_Profile_Name_Sync;

})(jQuery);
