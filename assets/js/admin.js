jQuery(document).ready(function($) {
    let formFieldIndex = $('#whatschat-form-fields-repeater .whatschat-accordion-item').length;
    let regionIndex = $('#whatschat-regions-repeater .whatschat-accordion-item').length;

    function refreshConditionalFields() {
        if ($('#whatschat-gdpr-enabled').length) {
            let gdprEnabled = $('#whatschat-gdpr-enabled').is(':checked');

            if (gdprEnabled) {
                $('.whatschat-gdpr-area').show();
            } else {
                $('.whatschat-gdpr-area').hide();
            }
        }

        if ($('#whatschat-privacy-mode').length) {
            let privacyMode = $('#whatschat-privacy-mode').val();

            if (privacyMode === 'page') {
                $('.whatschat-privacy-page-row').css('display', 'grid');
                $('.whatschat-privacy-url-row').hide();
            } else if (privacyMode === 'url') {
                $('.whatschat-privacy-page-row').hide();
                $('.whatschat-privacy-url-row').css('display', 'grid');
            }
        }

        if ($('#whatschat-show-on').length) {
            let showOn = $('#whatschat-show-on').val();

            if (showOn === 'selected_pages' || showOn === 'exclude_pages') {
                $('.whatschat-selected-pages-row').css('display', 'grid');
            } else {
                $('.whatschat-selected-pages-row').hide();
            }
        }

        if ($('#whatschat-contact-display-type').length) {
            let displayType = $('#whatschat-contact-display-type').val();

            if (displayType === 'custom') {
                $('.whatschat-contact-photo-row').css('display', 'grid');
            } else {
                $('.whatschat-contact-photo-row').hide();
            }
        }

        if ($('#whatschat-contact-availability-enabled').length) {
            let availabilityEnabled = $('#whatschat-contact-availability-enabled').is(':checked');

            if (availabilityEnabled) {
                $('.whatschat-contact-availability-area').show();
            } else {
                $('.whatschat-contact-availability-area').hide();
            }
        }
    }

    function refreshAccordionTitles() {
        // Títulos de campos de formulário
        $('#whatschat-form-fields-repeater .whatschat-accordion-item').each(function(index) {
            let labelField = $(this).find('input[name*="[label]"]').first().val();
            let title = (index + 1) + '. ' + (labelField ? labelField : 'Campo sem nome');
            $(this).find('.whatschat-accordion-trigger span').first().text(title);
        });

        // Títulos de regiões
        $('#whatschat-regions-repeater .whatschat-accordion-item').each(function(index) {
            let labelField = $(this).find('input[name*="[name]"]').first().val();
            let title = labelField ? labelField : 'Nova Região';
            $(this).find('.whatschat-accordion-trigger span').first().text(title);
        });
    }

    function initSortableContacts() {
        if ($('#whatschat-sortable-contacts').length) {
            $('#whatschat-sortable-contacts').sortable({
                handle: '.whatschat-drag-handle',
                placeholder: 'whatschat-sortable-placeholder'
            });
        }
    }

    refreshConditionalFields();
    refreshAccordionTitles();
    initSortableContacts();

    $(document).on('change input', '#whatschat-gdpr-enabled, #whatschat-privacy-mode, #whatschat-show-on, #whatschat-contact-display-type, #whatschat-contact-availability-enabled', function() {
        refreshConditionalFields();
    });

    $(document).on('input', '#whatschat-form-fields-repeater input[name*="[label]"], #whatschat-regions-repeater input[name*="[name]"]', function() {
        refreshAccordionTitles();
    });

    $(document).on('click', '.whatschat-accordion-trigger', function(e) {
        e.preventDefault();

        let item = $(this).closest('.whatschat-accordion-item');
        let parent = item.parent();

        if (item.hasClass('active')) {
            item.removeClass('active');
        } else {
            parent.find('.whatschat-accordion-item').removeClass('active');
            item.addClass('active');
        }
    });

    // Lógica adicionar campo formulário
    $('#whatschat-add-form-field').on('click', function(e) {
        e.preventDefault();
        let number = formFieldIndex + 1;
        // INJEÇÃO: Adicionados novos tipos de campos e o campo de opções no HTML injetado (Versão 2.6.0)
        let html = `
            <div class="whatschat-accordion-item active">
                <button type="button" class="whatschat-accordion-trigger">
                    <span>${number}. Novo Campo</span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="whatschat-accordion-content">
                    <div class="whatschat-field-grid">
                        <div><label>ID</label><input type="text" name="whatschat_form_fields[${formFieldIndex}][id]" value="text_${number}"></div>
                        <div><label>Tipo do campo</label><select name="whatschat_form_fields[${formFieldIndex}][type]" class="whatschat-field-type"><option value="text">Texto</option><option value="email">E-mail</option><option value="textarea">Textarea</option><option value="whatsapp">WhatsApp (PRO)</option><option value="select">Seleção / Dropdown (PRO)</option><option value="radio">Radio Buttons (PRO)</option><option value="checkbox">Checkbox (PRO)</option></select></div>
                        <div><label>Label</label><input type="text" name="whatschat_form_fields[${formFieldIndex}][label]" value=""></div>
                        <div><label>Placeholder</label><input type="text" name="whatschat_form_fields[${formFieldIndex}][placeholder]" value=""></div>
                        
                        <div class="whatschat-field-options-row" style="grid-column: span 2; display:none;">
                            <label>Opções do campo (Separadas por vírgula) <span class="wc-pro-badge">PRO</span></label>
                            <input type="text" name="whatschat_form_fields[${formFieldIndex}][options]" placeholder="Opção 1, Opção 2, Opção 3">
                        </div>

                        <div><label>Mensagem de validação personalizada</label><input type="text" name="whatschat_form_fields[${formFieldIndex}][validation_message]" value=""></div>
                        <div class="whatschat-check-group">
                            <label><input type="checkbox" name="whatschat_form_fields[${formFieldIndex}][required]"> Obrigatório</label>
                            <label><input type="checkbox" name="whatschat_form_fields[${formFieldIndex}][show_label]" checked> Exibir label</label>
                        </div>
                    </div>
                    <p><button type="button" class="button whatschat-remove-form-field">Remover campo</button></p>
                </div>
            </div>`;
        $('#whatschat-form-fields-repeater .whatschat-accordion-item').removeClass('active');
        $('#whatschat-form-fields-repeater').append(html);
        formFieldIndex++;
        refreshAccordionTitles();
    });

    // Lógica adicionar região
    $('#whatschat-add-region').on('click', function(e) {
        e.preventDefault();
        let number = regionIndex + 1;
        let regionId = 'reg_' + Date.now();
        let html = `
            <div class="whatschat-accordion-item active">
                <button type="button" class="whatschat-accordion-trigger">
                    <span>Nova Região</span>
                    <span class="dashicons dashicons-arrow-down-alt2"></span>
                </button>
                <div class="whatschat-accordion-content">
                    <div class="whatschat-field-grid" style="grid-template-columns: 1fr;">
                        <div>
                            <label>Nome da Região / Cidade</label>
                            <input type="hidden" name="regions[region_list][${regionIndex}][id]" value="${regionId}">
                            <input type="text" class="whatschat-input" name="regions[region_list][${regionIndex}][name]" value="" placeholder="Ex: São Paulo">
                        </div>
                    </div>
                    <p><button type="button" class="button whatschat-remove-region" style="color: #b32d2e;">Remover Região</button></p>
                </div>
            </div>`;
        $('#whatschat-regions-repeater .whatschat-accordion-item').removeClass('active');
        $('#whatschat-regions-repeater').append(html);
        regionIndex++;
        refreshAccordionTitles();
    });

    $(document).on('click', '.whatschat-remove-form-field', function(e) {
        e.preventDefault();
        $(this).closest('.whatschat-accordion-item').remove();
        refreshAccordionTitles();
    });

    $(document).on('click', '.whatschat-remove-region', function(e) {
        e.preventDefault();
        $(this).closest('.whatschat-accordion-item').remove();
        refreshAccordionTitles();
    });

    $(document).on('change', '.whatschat-field-type', function() {
        let type = $(this).val();
        let wrapper = $(this).closest('.whatschat-accordion-content');
        let idInput = wrapper.find('input[name*="[id]"]');
        let currentVal = idInput.val();
        let number = currentVal.split('_').pop();
        if (!number || isNaN(number)) number = 1;
        idInput.val(type + '_' + number);

        // INJEÇÃO: Mostrar/Esconder linha de opções (Versão 2.6.0)
        let optionsRow = wrapper.find('.whatschat-field-options-row');
        if (['select', 'radio', 'checkbox'].includes(type)) {
            optionsRow.show();
        } else {
            optionsRow.hide();
        }
    });

    $('#whatschat-upload-contact-photo').on('click', function(e) {
        e.preventDefault();
        let frame = wp.media({
            title: 'Selecionar imagem',
            button: { text: 'Usar esta imagem' },
            multiple: false
        });
        frame.on('select', function() {
            let attachment = frame.state().get('selection').first().toJSON();
            $('#whatschat_contact_photo').val(attachment.url);
        });
        frame.open();
    });

    $(document).on('click', '.whatschat-select-all', function(e) {
        e.preventDefault();
        $('.whatschat-pages-checklist input[type="checkbox"]').prop('checked', true).trigger('change');
    });

    $(document).on('click', '.whatschat-deselect-all', function(e) {
        e.preventDefault();
        $('.whatschat-pages-checklist input[type="checkbox"]').prop('checked', false).trigger('change');
    });

    $(document).on('change', '.whatschat-availability-day-row input[type="checkbox"]', function() {
        let row = $(this).closest('.whatschat-availability-day-row');
        let times = row.find('input[type="time"]');
        if ($(this).is(':checked')) {
            times.prop('disabled', false).css('opacity', '1');
        } else {
            times.prop('disabled', true).css('opacity', '0.5');
        }
    });
});