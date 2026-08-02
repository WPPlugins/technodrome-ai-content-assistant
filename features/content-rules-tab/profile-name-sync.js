(function($) {
    'use strict';

    const TAICS_Profile_Name_Sync = {
        activeProfile: 1,
        isSaving: false,
        syncTimeout: null,
        isLoading: false, // FIX: Use this flag instead of checking non-existent flag

        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            // DVT v4.0.5.2: Listen for ALL profiles loaded event - updates ALL button labels
            $(document).off('taics_all_profiles_loaded.profile-name');
            $(document).on('taics_all_profiles_loaded.profile-name', (e, profiles) => {
                this.updateAllProfileButtonLabels();
            });

            // DVT v4.0.5.2: Listen for ALL profile loads (both initial and changes)
            $(document).off('taics_profile_loaded.taics-all-profiles');
            $(document).on('taics_profile_loaded.taics-all-profiles', (e) => {
                // After any profile load, update ALL profile button labels
                this.updateAllProfileButtonLabels();
            });

            // Listen for FIRST profile load to load the Structure Name from profile data
            $(document).off('taics_profile_loaded.profile-name');
            $(document).on('taics_profile_loaded.profile-name', (e, profileNumber, profileData) => {
                this.isLoading = true;
                this.activeProfile = profileNumber;
                this.loadStructureNameFromProfile(profileData);
                setTimeout(() => { this.isLoading = false; }, 50);
            });

            // DVT v4.0.5.2: Listen for PROFILE CHANGES to load the Structure Name from profile data
            $(document).off('taics_profile_changed.profile-name');
            $(document).on('taics_profile_changed.profile-name', (e, profileNumber) => {
                this.isLoading = true;
                this.activeProfile = profileNumber;
                
                // Get profile data from TAICS_Profile_Buttons
                let actualProfileData = null;
                if (window.TAICS_Profile_Buttons && window.TAICS_Profile_Buttons.profiles) {
                    actualProfileData = window.TAICS_Profile_Buttons.profiles[profileNumber];
                }
                
                this.loadStructureNameFromProfile(actualProfileData);
                setTimeout(() => { this.isLoading = false; }, 50);
            });

            // Listen for Structure Name changes and sync to profile button
            $('#taics-structure-name').off('input.profile-name blur.profile-name');
            $('#taics-structure-name').on('input.profile-name blur.profile-name', () => {
                // Only sync if NOT currently loading profile data
                if (!this.isLoading) {
                    this.syncProfileName();
                }
            });
        },

        // DVT v4.0.5.2: Update ALL profile button labels based on their Structure Names
        updateAllProfileButtonLabels: function() {
            if (!window.TAICS_Profile_Buttons || !window.TAICS_Profile_Buttons.profiles) {
                (window.taicsDebugLog || function(){} )('TAICS: profiles not loaded yet, skipping');
                return;
            }
            
            const profiles = window.TAICS_Profile_Buttons.profiles;
            for (const profileNum in profiles) {
                if (profiles.hasOwnProperty(profileNum)) {
                    const profileData = profiles[profileNum];
                    const structureName = profileData.content_rules?.structure_name || '';
                    this.updateButtonLabelForProfile(profileNum, structureName);
                }
            }
        },
        
        updateButtonLabelForProfile: function(profileNumber, customName) {
            // DVT v4.0.5.2: Add defensive check - ensure button element exists
            const $profileBtn = $(`.taics-profile-btn-wide[data-profile="${profileNumber}"]`);
            if ($profileBtn.length === 0) {
                (window.taicsDebugLog || function(){} )('TAICS: Button for profile ' + profileNumber + ' does not exist yet, skipping label update');
                return;
            }
            
            let displayLabel = customName.substring(0, 7).toUpperCase();
            displayLabel = displayLabel || 'PROFILE';

            // DVT v4.0.5.2: Direct DOM manipulation to ensure label updates
            const $profileLabel = $profileBtn.find('.taics-profile-text');
            if ($profileLabel.length === 0) {
                return;
            }
            
            // Force text update - using both jQuery and native DOM methods
            $profileLabel.text(displayLabel);
            $profileLabel[0].textContent = displayLabel; // Native DOM update

            const titleText = `Profile ${profileNumber} (${displayLabel})`;
            $profileBtn.attr('title', titleText);
            $profileBtn[0].title = titleText; // Native DOM update
        },

        loadStructureNameFromProfile: function(profileData) {
            if (profileData && profileData.content_rules && profileData.content_rules.structure_name) {
                const structureName = profileData.content_rules.structure_name;
                $('#taics-structure-name').val(structureName);
                this.updateButtonLabel(structureName);
            } else {
                $('#taics-structure-name').val('');
                this.updateButtonLabel('');
            }
        },

        updateButtonLabel: function(customName) {
            let displayLabel = customName.substring(0, 7).toUpperCase();
            displayLabel = displayLabel || 'PROFILE';

            const $profileBtn = $(`.taics-profile-btn-wide[data-profile="${this.activeProfile}"]`);
            const $profileLabel = $profileBtn.find('.taics-profile-text');
            $profileLabel.text(displayLabel);

            const titleText = `Profile ${this.activeProfile} (${displayLabel})`;
            $profileBtn.attr('title', titleText);
        },

        syncProfileName: function() {
            let value = $('#taics-structure-name').val().trim();
            value = value.substring(0, 7).toUpperCase();
            const displayLabel = value || 'PROFILE';

            const $profileBtn = $(`.taics-profile-btn-wide[data-profile="${this.activeProfile}"]`);
            const $profileLabel = $profileBtn.find('.taics-profile-text');
            $profileLabel.text(displayLabel);

            const titleText = `Profile ${this.activeProfile} (${displayLabel})`;
            $profileBtn.attr('title', titleText);

            // Simple debounced save
            clearTimeout(this.syncTimeout);
            this.syncTimeout = setTimeout(() => {
                this.saveProfileNameToServer(value);
            }, 500); // Reduced delay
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
        TAICS_Profile_Name_Sync.init();
        window.TAICS_Profile_Name_Sync = TAICS_Profile_Name_Sync;
    });

    window.TAICS_Profile_Name_Sync = TAICS_Profile_Name_Sync;

})(jQuery);

