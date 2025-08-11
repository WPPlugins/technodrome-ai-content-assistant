/**
 * Technodrome AI Content Assistant - WordPress Admin JavaScript v1.0.0
 * 
 * @package TAICS_Content_Assistant
 * @version 1.0.0
 * @author Technodrome
 * @copyright © 2025 Technodrome. All rights reserved.
 * @license GPL v2 or later
 */

jQuery(document).ready(function($) {
    
    // Global variables
    var publishEnabled = true;
    var currentProvider = "demo";
    var selectedLanguage = "en-US";
    var isLanguageLocked = false;
    
    // COMPREHENSIVE 40+ LANGUAGE DATABASE WITH FLAGS - IDENTICAL TO JOOMLA
    var languages = [
        {code: "en-US", name: "English (United States)", flag: "🇺🇸", search: ["english", "us", "usa", "united states", "american"]},
        {code: "en-GB", name: "English (United Kingdom)", flag: "🇬🇧", search: ["english", "uk", "britain", "british", "united kingdom"]},
        {code: "es-ES", name: "Spanish (Spain)", flag: "🇪🇸", search: ["spanish", "spain", "español", "es"]},
        {code: "es-MX", name: "Spanish (Mexico)", flag: "🇲🇽", search: ["spanish", "mexico", "mexican", "mx"]},
        {code: "fr-FR", name: "French (France)", flag: "🇫🇷", search: ["french", "france", "français", "fr"]},
        {code: "de-DE", name: "German (Germany)", flag: "🇩🇪", search: ["german", "germany", "deutsch", "de"]},
        {code: "it-IT", name: "Italian (Italy)", flag: "🇮🇹", search: ["italian", "italy", "italiano", "it"]},
        {code: "pt-BR", name: "Portuguese (Brazil)", flag: "🇧🇷", search: ["portuguese", "brazil", "português", "br"]},
        {code: "pt-PT", name: "Portuguese (Portugal)", flag: "🇵🇹", search: ["portuguese", "portugal", "português", "pt"]},
        {code: "ru-RU", name: "Russian (Russia)", flag: "🇷🇺", search: ["russian", "russia", "русский", "ru"]},
        {code: "zh-CN", name: "Chinese (Simplified)", flag: "🇨🇳", search: ["chinese", "china", "中文", "cn", "mandarin"]},
        {code: "zh-TW", name: "Chinese (Traditional)", flag: "🇹🇼", search: ["chinese", "taiwan", "中文", "tw"]},
        {code: "ja-JP", name: "Japanese (Japan)", flag: "🇯🇵", search: ["japanese", "japan", "日本語", "jp"]},
        {code: "ko-KR", name: "Korean (South Korea)", flag: "🇰🇷", search: ["korean", "korea", "한국어", "kr"]},
        {code: "ar-SA", name: "Arabic (Saudi Arabia)", flag: "🇸🇦", search: ["arabic", "saudi", "العربية", "sa"]},
        {code: "hi-IN", name: "Hindi (India)", flag: "🇮🇳", search: ["hindi", "india", "हिन्दी", "in"]},
        {code: "nl-NL", name: "Dutch (Netherlands)", flag: "🇳🇱", search: ["dutch", "netherlands", "nederlands", "nl"]},
        {code: "sv-SE", name: "Swedish (Sweden)", flag: "🇸🇪", search: ["swedish", "sweden", "svenska", "se"]},
        {code: "da-DK", name: "Danish (Denmark)", flag: "🇩🇰", search: ["danish", "denmark", "dansk", "dk"]},
        {code: "no-NO", name: "Norwegian (Norway)", flag: "🇳🇴", search: ["norwegian", "norway", "norsk", "no"]},
        {code: "fi-FI", name: "Finnish (Finland)", flag: "🇫🇮", search: ["finnish", "finland", "suomi", "fi"]},
        {code: "pl-PL", name: "Polish (Poland)", flag: "🇵🇱", search: ["polish", "poland", "polski", "pl"]},
        {code: "cs-CZ", name: "Czech (Czech Republic)", flag: "🇨🇿", search: ["czech", "czechia", "čeština", "cz"]},
        {code: "sk-SK", name: "Slovak (Slovakia)", flag: "🇸🇰", search: ["slovak", "slovakia", "slovenčina", "sk"]},
        {code: "hu-HU", name: "Hungarian (Hungary)", flag: "🇭🇺", search: ["hungarian", "hungary", "magyar", "hu"]},
        {code: "ro-RO", name: "Romanian (Romania)", flag: "🇷🇴", search: ["romanian", "romania", "română", "ro"]},
        {code: "bg-BG", name: "Bulgarian (Bulgaria)", flag: "🇧🇬", search: ["bulgarian", "bulgaria", "български", "bg"]},
        {code: "hr-HR", name: "Croatian (Croatia)", flag: "🇭🇷", search: ["croatian", "croatia", "hrvatski", "hr"]},
        {code: "sr-RS", name: "Serbian (Serbia)", flag: "🇷🇸", search: ["serbian", "serbia", "српски", "rs", "srbija"]},
        {code: "sl-SI", name: "Slovenian (Slovenia)", flag: "🇸🇮", search: ["slovenian", "slovenia", "slovenščina", "si"]},
        {code: "tr-TR", name: "Turkish (Turkey)", flag: "🇹🇷", search: ["turkish", "turkey", "türkçe", "tr"]},
        {code: "el-GR", name: "Greek (Greece)", flag: "🇬🇷", search: ["greek", "greece", "ελληνικά", "gr"]},
        {code: "he-IL", name: "Hebrew (Israel)", flag: "🇮🇱", search: ["hebrew", "israel", "עברית", "il"]},
        {code: "th-TH", name: "Thai (Thailand)", flag: "🇹🇭", search: ["thai", "thailand", "ไทย", "th"]},
        {code: "vi-VN", name: "Vietnamese (Vietnam)", flag: "🇻🇳", search: ["vietnamese", "vietnam", "tiếng việt", "vn"]},
        {code: "uk-UA", name: "Ukrainian (Ukraine)", flag: "🇺🇦", search: ["ukrainian", "ukraine", "українська", "ua"]},
        {code: "et-EE", name: "Estonian (Estonia)", flag: "🇪🇪", search: ["estonian", "estonia", "eesti", "ee"]},
        {code: "lv-LV", name: "Latvian (Latvia)", flag: "🇱🇻", search: ["latvian", "latvia", "latviešu", "lv"]},
        {code: "lt-LT", name: "Lithuanian (Lithuania)", flag: "🇱🇹", search: ["lithuanian", "lithuania", "lietuvių", "lt"]},
        {code: "is-IS", name: "Icelandic (Iceland)", flag: "🇮🇸", search: ["icelandic", "iceland", "íslenska", "is"]},
        {code: "mt-MT", name: "Maltese (Malta)", flag: "🇲🇹", search: ["maltese", "malta", "malti", "mt"]}
    ];
    
    // LATEST 2025 AI MODELS DATABASE - IDENTICAL TO JOOMLA
    var aiModels = {
        openai: [
            {id: "gpt-4.1", name: "GPT-4.1 (Latest 2025)", description: "Most advanced reasoning & coding"},
            {id: "gpt-4.1-mini", name: "GPT-4.1 Mini", description: "Fast & cost-effective"},
            {id: "gpt-4o", name: "GPT-4o", description: "Multimodal flagship"},
            {id: "gpt-4-turbo", name: "GPT-4 Turbo", description: "Legacy high-performance"},
            {id: "gpt-3.5-turbo", name: "GPT-3.5 Turbo", description: "Fast & affordable"}
        ],
        anthropic: [
            {id: "claude-4-opus-20250514", name: "Claude 4 Opus (Latest)", description: "Most powerful reasoning"},
            {id: "claude-4-sonnet-20250514", name: "Claude 4 Sonnet", description: "Best balance speed/quality"},
            {id: "claude-3-5-sonnet-20241022", name: "Claude 3.5 Sonnet", description: "Previous generation"}
        ],
        google: [
            {id: "gemini-2.5-pro", name: "Gemini 2.5 Pro (Latest)", description: "Advanced reasoning & multimodal"},
            {id: "gemini-2.0-flash", name: "Gemini 2.0 Flash", description: "Fast multimodal processing"},
            {id: "gemini-1.5-pro", name: "Gemini 1.5 Pro", description: "Large context window"},
            {id: "gemini-1.5-flash", name: "Gemini 1.5 Flash", description: "Fast & efficient"}
        ],
        deepseek: [
            {id: "deepseek-r1", name: "DeepSeek R1 (Latest)", description: "Advanced reasoning at low cost"},
            {id: "deepseek-v3", name: "DeepSeek V3", description: "General purpose model"},
            {id: "deepseek-coder", name: "DeepSeek Coder", description: "Coding specialist"}
        ],
        cohere: [
            {id: "command-r-plus", name: "Command R+ (Latest)", description: "Enhanced capabilities"},
            {id: "command-r", name: "Command R", description: "General conversation"},
            {id: "command-light", name: "Command Light", description: "Fast & lightweight"}
        ]
    };
    
    // ================== LANGUAGE MANAGEMENT FUNCTIONS ==================
    
    function lockLanguageField() {
        $("#aca-language").addClass("aca-locked").prop("readonly", true);
        isLanguageLocked = true;
    }
    
    function unlockLanguageField() {
        $("#aca-language").removeClass("aca-locked").prop("readonly", false);
        isLanguageLocked = false;
    }
    
    function loadSavedLanguage() {
        var savedLang = localStorage.getItem('taics_content_language');
        if (savedLang) {
            var lang = languages.find(l => l.code === savedLang);
            if (lang) {
                selectedLanguage = lang.code;
                $("#aca-language").val(lang.name);
                $("#selected-flag").text(lang.flag);
                $("#language-status").text("✅ Default language: " + lang.name + ". Press Clear to change.");
                lockLanguageField();
            }
        } else {
            $("#aca-language").val(""); // START WITH EMPTY FIELD
            $("#language-status").text("Choose your default language and press Save to remember it.");
            unlockLanguageField();
        }
    }
    
    function filterLanguages(query) {
        if (!query) return languages.slice(0, 10);
        
        query = query.toLowerCase();
        return languages.filter(lang => {
            return lang.search.some(term => term.includes(query)) ||
                   lang.name.toLowerCase().includes(query) ||
                   lang.code.toLowerCase().includes(query);
        }).slice(0, 8);
    }
    
    function showLanguageDropdown(filteredLangs) {
        if (isLanguageLocked) return;
        
        var dropdown = $("#language-dropdown");
        dropdown.empty();
        
        if (filteredLangs.length === 0) {
            dropdown.append('<div class="aca-language-option">No languages found</div>');
        } else {
            filteredLangs.forEach(function(lang) {
                var option = $('<div class="aca-language-option" data-code="' + lang.code + '">' +
                             '<span>' + lang.flag + '</span>' +
                             '<span>' + lang.name + '</span>' +
                             '</div>');
                dropdown.append(option);
            });
        }
        
        dropdown.show();
    }
    
    function hideLanguageDropdown() {
        $("#language-dropdown").hide();
    }
    
    // ================== API STATUS MANAGEMENT ==================
    
    function updateApiStatus(status, text) {
        var statusEl = $("#aca-api-status");
        var indicator = $("#api-indicator");
        
        statusEl.removeClass('aca-demo aca-connected aca-error aca-disconnected');
        statusEl.addClass('aca-' + status);
        
        switch(status) {
            case 'connected':
                indicator.css('background', '#28a745');
                break;
            case 'error':
            case 'disconnected':
                indicator.css('background', '#dc3545');
                break;
            default:
                indicator.css('background', '#ffc107');
        }
        
        $("#api-status-text").text(text);
    }
    
    function updateSettingsStatus(status, text) {
        var statusEl = $("#aca-settings-status");
        statusEl.removeClass('aca-status-demo aca-status-saved aca-status-unsaved');
        statusEl.addClass('aca-status-' + status).text(text);
    }
    
    // ================== SETTINGS MANAGEMENT ==================
    
    function loadSavedSettings() {
        var savedProvider = localStorage.getItem('taics_provider');
        var savedModel = localStorage.getItem('taics_model');
        var savedApiKey = localStorage.getItem('taics_api_key');
        var savedContext = localStorage.getItem('taics_conversation');
        
        if (savedProvider && savedProvider !== 'demo') {
            $("#aca-provider").val(savedProvider).trigger('change');
            
            if (savedModel) {
                setTimeout(function() {
                    $("#aca-model").val(savedModel);
                }, 200);
            }
            
            if (savedApiKey) {
                $("#aca-api-key").val(savedApiKey);
                updateSettingsStatus('saved', 'Settings Saved ✅');
                updateApiStatus('connected', savedProvider.charAt(0).toUpperCase() + savedProvider.slice(1) + ' - Connected');
            }
            
            if (savedContext) {
                $("#aca-conversation").val(savedContext);
            }
        }
    }
    
    // ================== EVENT HANDLERS ==================
    
    // Tab navigation
    $(".aca-tab-button").click(function() {
        var targetTab = $(this).data("tab");
        $(".aca-tab-button").removeClass("active");
        $(".aca-tab-panel").removeClass("active");
        $(this).addClass("active");
        $("#" + targetTab).addClass("active");
    });
    
    // Language input events
    $("#aca-language").on('input focus', function() {
        if (isLanguageLocked) return;
        
        var query = $(this).val();
        var filtered = filterLanguages(query);
        showLanguageDropdown(filtered);
    });
    
    $("#aca-language").on('blur', function() {
        setTimeout(hideLanguageDropdown, 200);
    });
    
    // Language option click
    $(document).on('click', '.aca-language-option', function() {
        if (isLanguageLocked) return;
        
        var code = $(this).data('code');
        if (code) {
            var lang = languages.find(l => l.code === code);
            if (lang) {
                selectedLanguage = lang.code;
                $("#aca-language").val(lang.name);
                $("#selected-flag").text(lang.flag);
                hideLanguageDropdown();
            }
        }
    });
    
    // Save language preference
    $("#save-language").click(function() {
        localStorage.setItem('taics_content_language', selectedLanguage);
        var lang = languages.find(l => l.code === selectedLanguage);
        $("#language-status").text("✅ Default language: " + lang.name + ". Press Clear to change.");
        lockLanguageField();
        alert(taics_ajax.strings.language_saved + ": " + lang.name);
    });
    
    // Clear language preference  
    $("#clear-language").click(function() {
        localStorage.removeItem('taics_content_language');
        selectedLanguage = "en-US";
        $("#aca-language").val("").focus(); // EMPTY + FOCUS
        $("#selected-flag").text("🇺🇸");
        $("#language-status").text("Choose your default language and press Save to remember it.");
        unlockLanguageField();
        alert(taics_ajax.strings.language_cleared);
    });
    
    // Close dropdown when clicking outside
    $(document).click(function(e) {
        if (!$(e.target).closest('.aca-language-selector').length) {
            hideLanguageDropdown();
        }
    });
    
    // AI Provider change
    $("#aca-provider").change(function() {
        currentProvider = $(this).val();
        var modelSelect = $("#aca-model");
        
        if (currentProvider === "demo") {
            $(".aca-api-field").addClass("aca-hidden");
            updateApiStatus('demo', 'Demo Mode');
            $("#provider-info").text("Demo Mode - No API key required.");
            updateSettingsStatus('demo', 'Demo Mode');
        } else {
            $(".aca-api-field").removeClass("aca-hidden");
            updateApiStatus('disconnected', $(this).find("option:selected").text() + " - Not Connected");
            updateSettingsStatus('unsaved', 'Settings Not Saved');
            
            modelSelect.empty();
            
            if (aiModels[currentProvider]) {
                aiModels[currentProvider].forEach(function(model) {
                    modelSelect.append('<option value="' + model.id + '" title="' + model.description + '">' + model.name + '</option>');
                });
            }
            
            var providerInfo = {
                openai: "🧠 OpenAI GPT models - Latest: GPT-4.1<br><a href='https://platform.openai.com' target='_blank'>Get API key</a>",
                anthropic: "🎯 Anthropic Claude models - Latest: Claude 4<br><a href='https://console.anthropic.com' target='_blank'>Get API key</a>", 
                google: "🌟 Google Gemini models - Latest: Gemini 2.5 Pro<br><a href='https://ai.google.dev' target='_blank'>Get API key</a>",
                deepseek: "🔍 DeepSeek models - Latest: R1 with advanced reasoning<br><a href='https://platform.deepseek.com' target='_blank'>Get API key</a>",
                cohere: "⚡ Cohere Command models - Latest: R+<br><a href='https://dashboard.cohere.ai' target='_blank'>Get API key</a>"
            };
            
            $("#provider-info").html(providerInfo[currentProvider] || "API provider information");
        }
    });
    
    // API settings change detection
    $("#aca-model, #aca-api-key, #aca-conversation").on('change input', function() {
        if (currentProvider !== 'demo') {
            updateSettingsStatus('unsaved', 'Settings Not Saved');
            updateApiStatus('disconnected', $("#aca-provider option:selected").text() + " - Not Connected");
        }
    });
    
    // Save AI settings
    $("#aca-save-settings").click(function() {
        var provider = $("#aca-provider").val();
        var model = $("#aca-model").val();
        var apiKey = $("#aca-api-key").val().trim();
        var context = $("#aca-conversation").val();
        
        if (provider === 'demo') {
            alert("Demo mode doesn't require saving settings.");
            return;
        }
        
        if (!apiKey) {
            alert("Please enter an API key first!");
            $("#aca-api-key").focus();
            return;
        }
        
        localStorage.setItem('taics_provider', provider);
        localStorage.setItem('taics_model', model);
        localStorage.setItem('taics_api_key', apiKey);
        localStorage.setItem('taics_conversation', context);
        
        updateSettingsStatus('saved', 'Settings Saved ✅');
        updateApiStatus('connected', $("#aca-provider option:selected").text() + " - Connected");
        
        alert(taics_ajax.strings.settings_saved);
    });
    
    // Clear AI settings
    $("#aca-clear-settings").click(function() {
        if (confirm("🗑️ Clear all saved AI settings?")) {
                    localStorage.removeItem('taics_provider');
        localStorage.removeItem('taics_model');
        localStorage.removeItem('taics_api_key');
        localStorage.removeItem('taics_conversation');
            
            $("#aca-provider").val('demo').trigger('change');
            $("#aca-model").val('');
            $("#aca-api-key").val('');
            $("#aca-conversation").val('');
            
            updateSettingsStatus('demo', 'Demo Mode');
            updateApiStatus('demo', 'Demo Mode');
            alert("✅ All AI settings cleared! Back to demo mode.");
        }
    });
    
    // Publish toggle
    $(".aca-toggle-switch").click(function() {
        publishEnabled = !publishEnabled;
        if (publishEnabled) {
            $(this).removeClass("aca-off");
            $(this).next("span").text("Publish: ON");
        } else {
            $(this).addClass("aca-off");
            $(this).next("span").text("Publish: OFF");
        }
    });
    
    // ================== CONTENT GENERATION ==================
    
    $("#aca-generate-btn").click(function() {
        var topic = $("#aca-topic").val().trim();
        if (!topic) {
            alert(taics_ajax.strings.topic_required);
            $("#aca-topic").focus();
            return;
        }
        
        var provider = $("#aca-provider").val();
        if (provider !== 'demo') {
            var apiKey = $("#aca-api-key").val().trim();
            if (!apiKey) {
                alert(taics_ajax.strings.api_key_required.replace('%s', provider));
                $("#aca-api-key").focus();
                return;
            }
        }
        
        $(this).prop("disabled", true).text(taics_ajax.strings.generating);
        updateApiStatus('connected', 'Generating Content...');
        
        // Prepare data for WordPress AJAX
        var ajaxData = {
            action: 'taics_generate_content',
            nonce: taics_ajax.nonce,
            topic: topic,
            type: $("#aca-type").val(),
            word_count: $("#aca-word-count").val(),
            tone: $("#aca-tone").val(),
            category: $("#aca-category").val(),
            provider: provider,
            api_key: $("#aca-api-key").val(),
            model: $("#aca-model").val(),
            conversation_id: $("#aca-conversation").val(),
            language: selectedLanguage,
            publish: publishEnabled ? 1 : 0
        };
        
        $.ajax({
            url: taics_ajax.ajax_url,
            method: "POST",
            data: ajaxData,
            success: function(response) {
                if (response.success) {
                    alert(taics_ajax.strings.success + ": " + response.data.title);
                    $("#aca-topic").val("");
                    updateApiStatus('connected', currentProvider === 'demo' ? 'Demo Mode' : $("#aca-provider option:selected").text() + " - Connected");
                    
                    // Refresh page to show new content in history
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    alert(taics_ajax.strings.error + ": " + response.data);
                    updateApiStatus('error', 'Generation Failed');
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX Error:", error);
                console.log("Response:", xhr.responseText);
                alert(taics_ajax.strings.error);
                updateApiStatus('error', 'Connection Error');
            },
            complete: function() {
                $("#aca-generate-btn").prop("disabled", false).text("🤖 Generate Content");
            }
        });
    });
    
    // ================== INITIALIZATION ==================
    
    // Initialize all components
    loadSavedSettings();
    loadSavedLanguage();
    
    // Set initial states
    updateApiStatus('demo', 'Demo Mode');
    updateSettingsStatus('demo', 'Demo Mode');
    
    console.log("🤖 AI Content Assistant v1.0.0 - WordPress Plugin Loaded!");
    console.log("📊 Languages available:", languages.length);
    console.log("🚀 AI Providers:", Object.keys(aiModels).length);
    
});

// Global delete post function for History tab
function deletePost(postId, title) {
    if (confirm("Are you sure you want to trash: " + title + "?")) {
        jQuery.ajax({
            url: taics_ajax.ajax_url,
            method: "POST",
            data: {
                            action: 'taics_delete_post',
            nonce: taics_ajax.nonce,
                post_id: postId
            },
            success: function(response) {
                if (response.success) {
                    alert("✅ Post moved to trash!");
                    window.location.reload();
                } else {
                    alert("❌ Failed to move post to trash: " + response.data);
                }
            },
            error: function() {
                alert("❌ Failed to move post to trash.");
            }
        });
    }
}