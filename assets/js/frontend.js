(function($) {
    'use strict';

    function t(key, fallback) {
        return (window.nsolFormFrontend && nsolFormFrontend.i18n && nsolFormFrontend.i18n[key]) || fallback;
    }

    var NSOLForm = {
        init: function() {
            var self = this;

            this.handleSubmit();
            this.handleConditionalLogic();
            this.handleInlineValidation();
            this.handleFileValidation();
            this.handleRating();
            this.handleSignature();
            this.handleMultiStep();

            $('.nsol-form').each(function() {
                var $form = $(this);
                self.applyConditionalLogic($form);
                self.updateProgress($form, 1);
            });
        },

        handleSubmit: function() {
            var self = this;

            $(document).on('submit', '.nsol-form', function(e) {
                e.preventDefault();
                var $form = $(this);
                var $status = $form.find('.nsol-form-status');
                var $submitBtn = $form.find('.nsol-btn-submit');

                if ($submitBtn.prop('disabled')) return;

                $status.hide().removeClass('nsol-success nsol-error');

                if (!self.validate($form, $form)) {
                    self.revealFirstError($form);
                    return;
                }

                var submitLabel = $submitBtn.data('label') || $.trim($submitBtn.text());
                $submitBtn.data('label', submitLabel);
                $submitBtn.prop('disabled', true).addClass('nsol-loading').text(t('submitting', 'Submitting...'));

                var done = function() {
                    $submitBtn.prop('disabled', false).removeClass('nsol-loading').text(submitLabel);
                };

                var resetCaptcha = function() {
                    if (window.grecaptcha && $form.find('.g-recaptcha').length) {
                        try { window.grecaptcha.reset(); } catch (err) {}
                    }
                };

                var send = function() {
                    $.ajax({
                        url: nsolFormFrontend.ajaxUrl,
                        type: 'POST',
                        data: new FormData($form[0]),
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            var data = (response && response.data) || {};
                            done();
                            resetCaptcha();

                            if (response && response.success) {
                                // .text() — never inject server/user supplied strings as HTML.
                                $status.text(data.message).addClass('nsol-success').show().trigger('focus');

                                if (data.redirect_url) {
                                    window.location.href = data.redirect_url;
                                    return;
                                }
                                self.resetForm($form);
                            } else {
                                $status.text(data.message || t('genericError', 'An error occurred.')).addClass('nsol-error').show();

                                if (data.errors) {
                                    self.showFieldErrors($form, data.errors);
                                    self.revealFirstError($form);
                                }
                            }
                        },
                        error: function() {
                            done();
                            $status.text(t('connectionError', 'Connection error. Please try again.')).addClass('nsol-error').show();
                        }
                    });
                };

                // reCAPTCHA v3: obtain a fresh token right before submitting.
                var $v3 = $form.find('.nsol-recaptcha-v3');
                if ($v3.length && window.grecaptcha) {
                    window.grecaptcha.ready(function() {
                        window.grecaptcha.execute($v3.data('sitekey'), { action: 'nsol_form_submit' }).then(function(token) {
                            $v3.val(token);
                            send();
                        }, send);
                    });
                } else {
                    send();
                }
            });
        },

        resetForm: function($form) {
            $form[0].reset();
            this.clearErrors($form);
            $form.find('.nsol-signature-canvas').each(function() {
                this.getContext('2d').clearRect(0, 0, this.width, this.height);
            });
            $form.find('.nsol-signature-input').val('');
            this.showPage($form, 1);
            this.applyConditionalLogic($form);
        },

        fieldLabel: function($field) {
            return $.trim($field.children('.nsol-label').first().text().replace('*', '')) || t('thisField', 'This field');
        },

        setError: function($field, message) {
            $field.addClass('nsol-has-error');
            $field.find('.nsol-field-error').text(message).show();
            $field.find('input, select, textarea').not('[type="hidden"]').attr('aria-invalid', 'true');
        },

        clearError: function($field) {
            $field.removeClass('nsol-has-error');
            $field.find('.nsol-field-error').hide().empty();
            $field.find('[aria-invalid]').removeAttr('aria-invalid');
        },

        clearErrors: function($scope) {
            var self = this;
            $scope.find('.nsol-field').each(function() { self.clearError($(this)); });
        },

        // Validate every visible-by-condition field inside $scope (a form or a single step).
        validate: function($form, $scope) {
            var self = this;
            var valid = true;

            this.clearErrors($scope);

            $scope.find('.nsol-field').each(function() {
                var $field = $(this);
                if ($field.hasClass('nsol-condition-hidden')) return;
                if (!self.validateField($form, $field)) valid = false;
            });

            return valid;
        },

        validateField: function($form, $field) {
            var $required = $field.find('[required]').first();
            var message = '';

            if ($required.length) {
                var empty;
                if ($required.is(':checkbox') || $required.is(':radio')) {
                    empty = !$field.find('input:checked').length;
                } else {
                    var value = $required.val();
                    empty = value === null || $.trim(String(value)) === '';
                }
                if (empty) message = this.fieldLabel($field) + ' ' + t('isRequired', 'is required.');
            }

            var $email = $field.find('input[type="email"]');
            if (!message && $email.length && $.trim($email.val()) && !this.isValidEmail($.trim($email.val()))) {
                message = t('invalidEmail', 'Please enter a valid email address.');
            }

            if (message) {
                this.setError($field, message);
                return false;
            }
            return true;
        },

        handleInlineValidation: function() {
            var self = this;

            // Re-check a field as soon as the visitor fixes it.
            $(document).on('input change', '.nsol-form .nsol-has-error [name]', function() {
                var $field = $(this).closest('.nsol-field');
                var $form = $field.closest('.nsol-form');
                self.clearError($field);
                self.validateField($form, $field);
            });
        },

        showFieldErrors: function($form, errors) {
            var self = this;
            $.each(errors, function(fieldId, message) {
                var $field = $form.find('.nsol-field').filter(function() {
                    return String($(this).attr('data-field-id')) === String(fieldId);
                });
                self.setError($field, message);
            });
        },

        revealFirstError: function($form) {
            var $field = $form.find('.nsol-has-error').first();
            if (!$field.length) return;

            var $page = $field.closest('.nsol-form-page');
            if ($page.length) this.showPage($form, parseInt($page.attr('data-page'), 10));

            $field[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            $field.find('input, select, textarea').not('[type="hidden"]').first().trigger('focus');
        },

        isValidEmail: function(email) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
        },

        handleConditionalLogic: function() {
            var self = this;

            $(document).on('input change', '.nsol-form [name]', function() {
                self.applyConditionalLogic($(this).closest('.nsol-form'));
            });
        },

        applyConditionalLogic: function($form) {
            $form.find('.nsol-field[data-condition="1"]').each(function() {
                var $field = $(this);
                var name = $field.attr('data-condition-field');
                var operator = $field.attr('data-condition-operator');
                var expected = String($field.attr('data-condition-value') || '');

                var $source = $form.find('[name="' + name + '"], [name="' + name + '[]"]').filter(':not(:disabled)');
                var value = '';

                if ($source.is(':checkbox') || $source.is(':radio')) {
                    value = $source.filter(':checked').map(function() { return this.value; }).get().join(',');
                } else if ($source.length) {
                    var raw = $source.val();
                    value = Array.isArray(raw) ? raw.join(',') : String(raw || '');
                }

                var show = true;
                switch (operator) {
                    case 'is':        show = value === expected; break;
                    case 'is_not':    show = value !== expected; break;
                    case 'contains':  show = value.indexOf(expected) !== -1; break;
                    case 'empty':     show = value === ''; break;
                    case 'not_empty': show = value !== ''; break;
                }

                $field.toggle(show).toggleClass('nsol-condition-hidden', !show);
                // Hidden fields are not submitted.
                $field.find('input, select, textarea').prop('disabled', !show);
            });
        },

        handleFileValidation: function() {
            var self = this;

            $(document).on('change', '.nsol-file-input', function() {
                var $input = $(this);
                var maxSize = parseInt($input.data('max-size'), 10) || 2097152;
                var maxFiles = parseInt($input.data('max-files'), 10) || 1;
                var $field = $input.closest('.nsol-field');
                var files = $input[0].files;
                var message = '';

                self.clearError($field);

                if (files.length > maxFiles) {
                    message = t('maxFilesError', 'You can upload a maximum of %d file(s).').replace('%d', maxFiles);
                }
                for (var i = 0; !message && i < files.length; i++) {
                    if (files[i].size > maxSize) {
                        message = t('fileSizeError', 'File size exceeds the maximum allowed size.');
                    }
                }
                if (message) {
                    $input.val('');
                    self.setError($field, message);
                }
            });
        },

        handleRating: function() {
            $(document).on('click', '.nsol-star label', function() {
                $(this).prev('input').prop('checked', true).trigger('change');
            });
        },

        handleSignature: function() {
            $(document).on('mousedown touchstart', '.nsol-signature-canvas', function(e) {
                var canvas = this;
                var ctx = canvas.getContext('2d');
                var rect = canvas.getBoundingClientRect();

                var getPos = function(ev) {
                    var point = (ev.originalEvent && ev.originalEvent.touches && ev.originalEvent.touches[0]) || ev;
                    return {
                        x: (point.clientX - rect.left) * (canvas.width / rect.width),
                        y: (point.clientY - rect.top) * (canvas.height / rect.height)
                    };
                };

                var draw = function(ev) {
                    ev.preventDefault();
                    var pos = getPos(ev);
                    ctx.lineWidth = 2;
                    ctx.lineCap = 'round';
                    ctx.strokeStyle = '#333';
                    ctx.lineTo(pos.x, pos.y);
                    ctx.stroke();
                };

                var stop = function() {
                    $(canvas).off('.nsolsig');
                    $(document).off('.nsolsig');
                    $(canvas).closest('.nsol-signature').find('.nsol-signature-input').val(canvas.toDataURL('image/png')).trigger('change');
                };

                e.preventDefault();
                var start = getPos(e);
                ctx.beginPath();
                ctx.moveTo(start.x, start.y);
                $(canvas).on('mousemove.nsolsig touchmove.nsolsig', draw);
                $(document).on('mouseup.nsolsig touchend.nsolsig touchcancel.nsolsig', stop);
            });

            $(document).on('click', '.nsol-btn-clear-sig', function() {
                var $sig = $(this).closest('.nsol-signature');
                var canvas = $sig.find('.nsol-signature-canvas')[0];
                canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                $sig.find('.nsol-signature-input').val('').trigger('change');
            });
        },

        showPage: function($form, number) {
            var $pages = $form.find('.nsol-form-page');
            if ($pages.length < 2) return;
            $pages.hide().filter('[data-page="' + number + '"]').show();
            // The submit button only makes sense on the last step.
            $form.find('.nsol-btn-submit').toggle(number === $pages.length);
            this.updateProgress($form, number);
        },

        updateProgress: function($form, number) {
            var total = $form.find('.nsol-form-page').length;
            if (total < 2) return;
            $form.find('.nsol-progress-bar-fill').css('width', (number / total * 100) + '%');
            $form.find('.nsol-progress-steps').text(
                t('stepOf', 'Step %1$d of %2$d').replace('%1$d', number).replace('%2$d', total)
            );
            if (number === 1) {
                $form.find('.nsol-btn-submit').hide();
            }
        },

        handleMultiStep: function() {
            var self = this;

            $(document).on('click', '.nsol-btn-next, .nsol-btn-prev', function() {
                var $page = $(this).closest('.nsol-form-page');
                var $form = $(this).closest('.nsol-form');
                var current = parseInt($page.attr('data-page'), 10);
                var forward = $(this).hasClass('nsol-btn-next');

                if (forward && !self.validate($form, $page)) {
                    self.revealFirstError($form);
                    return;
                }
                self.showPage($form, current + (forward ? 1 : -1));
            });

            // Enter key on an earlier step moves forward instead of submitting.
            $(document).on('keydown', '.nsol-form input', function(e) {
                if (e.key !== 'Enter') return;
                var $next = $(this).closest('.nsol-form-page').find('.nsol-btn-next');
                if ($next.length) {
                    e.preventDefault();
                    $next.trigger('click');
                }
            });
        }
    };

    $(document).ready(function() {
        NSOLForm.init();
    });

})(jQuery);
