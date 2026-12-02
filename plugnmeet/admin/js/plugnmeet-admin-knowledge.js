(function ($) {
    'use strict';

    const config = window.plugnmeet_knowledge_data || {};
    const i18n = config.i18n || {};
    const maxSources = parseInt(config.max_sources, 10) || 20;
    const maxBytes = parseInt(config.max_bytes, 10) || 10485760;
    const allowedExt = (config.extensions || []).map(function (ext) {
        return String(ext).toLowerCase();
    });

    let frame = null;

    function wrapper() {
        return $('.pnm-knowledge-files').first();
    }

    function fileRows() {
        return wrapper().find('.pnm-knowledge-file');
    }

    function fieldName() {
        const input = wrapper().find('input[type="hidden"]').first();
        return input.length ? input.attr('name') : config.field_name;
    }

    function urlCount() {
        const field = $('[name="' + config.urls_field + '"]');
        if (!field.length) {
            return 0;
        }

        let count = 0;
        String(field.val() || '').split(/[\r\n]+/).forEach(function (line) {
            if (line.trim() !== '') {
                count++;
            }
        });

        return count;
    }

    function extensionOf(name) {
        const parts = String(name || '').split('.');
        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }

    function humanSize(bytes) {
        if (!bytes) {
            return '';
        }
        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(1) + ' MB';
        }
        if (bytes >= 1024) {
            return Math.round(bytes / 1024) + ' KB';
        }
        return bytes + ' B';
    }

    function fileBytes(attachment) {
        if (attachment.filesizeInBytes) {
            return attachment.filesizeInBytes;
        }
        if (attachment.filesize) {
            return attachment.filesize;
        }
        const full = attachment.sizes && attachment.sizes.full;
        return full && full.filesizeInBytes ? full.filesizeInBytes : 0;
    }

    function hasFile(id) {
        let found = false;
        wrapper().find('input[type="hidden"]').each(function () {
            if (String($(this).val()) === String(id)) {
                found = true;
            }
        });
        return found;
    }

    function report(message) {
        const box = wrapper().find('.pnm-knowledge-message');
        if (message) {
            box.remove();
            $('<p class="pnm-knowledge-message" role="alert"></p>').text(message).appendTo(wrapper());
        } else {
            box.remove();
        }
    }

    function updateCounter() {
        const total = fileRows().length + urlCount();
        const text = String(i18n.counter || '%1$d of %2$d sources')
            .replace('%1$d', total)
            .replace('%2$d', maxSources);

        wrapper().find('.pnm-knowledge-counter').text(text);
    }

    function buildRow(attachment) {
        const name = attachment.filename || attachment.title || '';
        const thumb = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : '';
        const row = $('<li class="pnm-knowledge-file"></li>');

        if (thumb) {
            $('<img class="pnm-knowledge-file-thumb" alt="">').attr('src', thumb).appendTo(row);
        } else {
            $('<span class="pnm-knowledge-file-ext"></span>').text(extensionOf(name).toUpperCase()).appendTo(row);
        }

        $('<span class="pnm-knowledge-file-name"></span>').text(name).appendTo(row);

        const size = humanSize(fileBytes(attachment));
        if (size) {
            $('<span class="pnm-knowledge-file-size"></span>').text(size).appendTo(row);
        }

        $('<button type="button" class="button-link pnm-knowledge-file-remove"></button>').text(i18n.remove || '').appendTo(row);
        $('<input type="hidden">').attr('name', fieldName()).val(attachment.id).appendTo(row);

        return row;
    }

    function addAttachment(attachment, skipped) {
        const name = attachment.filename || attachment.title || '';

        if (hasFile(attachment.id)) {
            return;
        }
        if (allowedExt.indexOf(extensionOf(name || attachment.url)) === -1) {
            skipped.push(String(i18n.type_error || '%1$s').replace('%1$s', name));
            return;
        }
        if (fileBytes(attachment) > maxBytes) {
            skipped.push(String(i18n.size_error || '%1$s').replace('%1$s', name).replace('%2$s', humanSize(maxBytes)));
            return;
        }
        if (fileRows().length + urlCount() >= maxSources) {
            skipped.push(String(i18n.limit_error || '%d').replace('%d', maxSources));
            return;
        }

        wrapper().find('.pnm-knowledge-file-list').append(buildRow(attachment));
    }

    $(document).on('click', '.pnm-knowledge-add-files', function (e) {
        e.preventDefault();

        if (!window.wp || !wp.media) {
            return;
        }

        if (!frame) {
            frame = wp.media({
                title: i18n.frame_title,
                button: {
                    text: i18n.frame_button
                },
                library: {
                    type: config.mimes || []
                },
                multiple: true
            });

            frame.on('select', function () {
                const skipped = [];
                frame.state().get('selection').toJSON().forEach(function (attachment) {
                    addAttachment(attachment, skipped);
                });

                report(skipped.join(' '));
                updateCounter();
            });
        }

        frame.open();
    });

    $(document).on('click', '.pnm-knowledge-file-remove', function (e) {
        e.preventDefault();
        $(this).closest('.pnm-knowledge-file').remove();
        report('');
        updateCounter();
    });

    $(document).on('input change', '[name="' + config.urls_field + '"]', function () {
        updateCounter();
    });
})(jQuery);
