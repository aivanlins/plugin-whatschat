jQuery(document).ready(function($) {
    
    // Funções auxiliares para Cookies
    function setWhatsChatCookie(name, value, days) {
        let expires = "";
        if (days) {
            let date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    }

    function getWhatsChatCookie(name) {
        let nameEQ = name + "=";
        let ca = document.cookie.split(';');
        for (let i = 0; i < ca.length; i++) {
            let c = ca[i];
            while (c.charAt(0) == ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    }

    // 1. Lógica do Popup de Região
    if (typeof WhatsChatData !== 'undefined' && WhatsChatData.regions && WhatsChatData.regions.enabled == 1) {
        
        // Lógica de Cache Busting (Versão 2.4.9)
        let localCacheV = getWhatsChatCookie('whatschat_cv');
        if (localCacheV !== WhatsChatData.cache_v) {
            setWhatsChatCookie('whatschat_selected_region', '', -1); 
            setWhatsChatCookie('whatschat_cv', WhatsChatData.cache_v, 365); 
        }

        let savedRegion = getWhatsChatCookie('whatschat_selected_region');
        
        if (!savedRegion) {
            $('#whatschat-region-overlay').css('display', 'flex').show();
            $('body').addClass('whatschat-lock');
            $('#whatschat-toggle').hide(); 
        }
    }

    // Clique no botão de Confirmar Região
    $(document).on('click', '#whatschat-confirm-region', function() {
        let selectedId = $('#whatschat-region-dropdown').val();
        
        if (!selectedId) {
            alert('Por favor, selecione uma cidade para continuar.');
            $('#whatschat-region-dropdown').css('border-color', 'red');
            return;
        }

        let expiryDays = WhatsChatData.regions.expiry ? parseInt(WhatsChatData.regions.expiry) : 30;
        setWhatsChatCookie('whatschat_selected_region', selectedId, expiryDays);
        
        $('#whatschat-region-overlay').fadeOut();
        $('body').removeClass('whatschat-lock');
        location.reload(); 
    });

    // Remove borda vermelha ao selecionar
    $(document).on('change', '#whatschat-region-dropdown', function() {
        if ($(this).val()) {
            $(this).css('border-color', '#edf2f7');
        }
    });

    // 2. Lógica do Widget de Chat
    function openWidget() {
        $('#whatschat-box').show();
        $('#whatschat-toggle').addClass('whatschat-active').attr('aria-expanded', 'true');
    }

    function closeWidget() {
        $('#whatschat-box').hide();
        $('#whatschat-toggle').removeClass('whatschat-active').attr('aria-expanded', 'false');
        $('#whatschat-dynamic-form-area').hide();
        $('#whatschat-contacts-list').show();
        $('#whatschat-response').html('');
        $('#whatschat-header-subtext').show();
    }

    $(document).on('click', '#whatschat-toggle', function(e) {
        e.preventDefault();
        if ($('#whatschat-box').is(':visible')) {
            closeWidget();
        } else {
            openWidget();
        }
    });

    $(document).on('click', '.whatschat-contact-card', function() {
        let contactCard = $(this);
        let contactId = contactCard.data('contact-id');
        let contactName = contactCard.find('.whatschat-contact-info strong').text();
        let fieldsContainer = $('#whatschat-dynamic-fields');

        $('#whatschat-selected-contact-id').val(contactId);
        $('.whatschat-dynamic-contact-title').text(contactName);

        fieldsContainer.html('');

        contactCard.find('.whatschat-field-config').each(function() {
            let field = $(this);
            let id = field.data('id');
            let type = field.data('type');
            let label = field.data('label');
            let placeholder = field.data('placeholder');
            let required = field.data('required') == 1;
            let showLabel = field.data('show-label') == 1;
            let optionsStr = field.data('options') || '';
            let options = optionsStr.split(',').map(s => s.trim()).filter(s => s.length > 0);

            let html = '<div class="whatschat-form-group">';
            if (showLabel) {
                html += '<label for="' + id + '">' + label + (required ? ' *' : '') + '</label>';
            }

            if (type === 'select') {
                html += '<select id="' + id + '" name="fields[' + id + ']"' + (required ? ' required' : '') + ' class="whatschat-input">';
                html += '<option value="">' + placeholder + '</option>';
                options.forEach(opt => {
                    html += '<option value="' + opt + '">' + opt + '</option>';
                });
                html += '</select>';
            } else if (type === 'radio') {
                html += '<div class="whatschat-radio-group">';
                options.forEach((opt, idx) => {
                    html += '<label class="whatschat-radio-item"><input type="radio" name="fields[' + id + ']" value="' + opt + '"' + (required && idx === 0 ? ' required' : '') + '> ' + opt + '</label>';
                });
                html += '</div>';
            } else if (type === 'checkbox') {
                html += '<div class="whatschat-checkbox-group">';
                options.forEach(opt => {
                    html += '<label class="whatschat-checkbox-item"><input type="checkbox" name="fields[' + id + '][]" value="' + opt + '"> ' + opt + '</label>';
                });
                html += '</div>';
            } else if (type === 'textarea') {
                html += '<textarea id="' + id + '" name="fields[' + id + ']" placeholder="' + placeholder + '"' + (required ? ' required' : '') + '></textarea>';
            } else if (type === 'whatsapp') {
                html += '<input type="tel" maxlength="11" id="' + id + '" name="fields[' + id + ']" placeholder="' + placeholder + '"' + (required ? ' required' : '') + '>';
            } else {
                html += '<input type="' + type + '" id="' + id + '" name="fields[' + id + ']" placeholder="' + placeholder + '"' + (required ? ' required' : '') + '>';
            }
            html += '</div>';
            fieldsContainer.append(html);
        });

        $('#whatschat-header-subtext').hide();
        $('#whatschat-contacts-list').hide();
        $('#whatschat-dynamic-form-area').show();
    });

    $(document).on('click', '#whatschat-back-to-contacts', function() {
        $('#whatschat-dynamic-form-area').hide();
        $('#whatschat-contacts-list').show();
        $('#whatschat-response').html('');
        $('#whatschat-header-subtext').show();
    });

    $(document).on('submit', '#whatschat-form', function(e) {
        e.preventDefault();
        let form = $(this);
        let responseBox = form.find('.whatschat-response');
        if (responseBox.length === 0) responseBox = $('#whatschat-response');

        responseBox.html('<div style="font-size:11px; opacity:0.7;">Enviando...</div>');

        let data = {
            action: 'whatschat_submit_form',
            nonce: WhatsChatData.nonce,
            contact_id: form.find('input[name="contact_id"]').val(),
            // INJEÇÃO: Captura explícita da URL e Título real da página (Versão 2.7.1)
            current_url: window.location.href, 
            current_title: document.title,
            st_form_id: form.find('input[name="st_form_id"]').val() || '',
            fields: {}
        };

        form.find('[name^="fields["]').each(function() {
            let name = $(this).attr('name');
            let val = $(this).val();
            let match = name.match(/fields\[(.*?)\]/);
            
            if (match && match[1]) {
                let fieldId = match[1].replace('[]', '');
                if (name.includes('[]')) {
                    if (!data.fields[fieldId]) data.fields[fieldId] = [];
                    if ($(this).is(':checked')) data.fields[fieldId].push(val);
                } else {
                    if ($(this).attr('type') === 'radio') {
                        if ($(this).is(':checked')) data.fields[fieldId] = val;
                    } else {
                        data.fields[fieldId] = val;
                    }
                }
            }
        });

        if (form.find('input[name="gdpr_accept"]').length) {
            data.gdpr_accept = form.find('input[name="gdpr_accept"]').is(':checked') ? 1 : '';
        }

        $.post(WhatsChatData.ajaxUrl, data)
            .done(function(response) {
                if (response.success) {
                    responseBox.html('<div class="success">' + response.data.message + '</div>');
                    // INJEÇÃO: Somente redireciona se o servidor enviou uma URL (Versão 2.7.1)
                    if (response.data.redirect) {
                        setTimeout(function() {
                            window.open(response.data.redirect, '_blank');
                            form[0].reset();
                        }, 500);
                    } else {
                        form[0].reset();
                    }
                } else {
                    responseBox.html('<div class="error">' + (response.data.message || 'Erro ao enviar.') + '</div>');
                }
            })
            .fail(function() {
                responseBox.html('<div class="error">Erro ao enviar o formulário.</div>');
            });
    });
});