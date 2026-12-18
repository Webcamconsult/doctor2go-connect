(function($){
    'use strict';

    function isEmail(email){
        var regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email) ? 'OK' : 'notOK';
    }

    function d2gGetDocId(){
        return $('#wp_doc_id').val();
    }

    function d2gEscapeHtml(value){
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function d2gGetAppointmentManagerUrl(response){
        var redirectURLBase = d2gcBookingVars.appointment_conf_url;
        // the server keeps the token; the page finds the appointment by the reference
        return redirectURLBase + '?ref=' + encodeURIComponent(response.ref || '');
    }

    function d2gStoreBookingConfirmation(response){
        var confirmationData = {
            appointment_id: response.appointment_id || '',
            doctor_name: $('#doctor').text().trim() || localStorage.getItem('booking_doctor_name') || '',
            booking_date: localStorage.getItem('booking_date') || '',
            booking_time: localStorage.getItem('booking_time') || '',
            booking_timezone: localStorage.getItem('booking_timezone') || '',
            appointment_manager_url: d2gGetAppointmentManagerUrl(response)
        };

        localStorage.setItem('d2gc_booking_confirmation', JSON.stringify(confirmationData));
    }

    function d2gGetStoredBookingConfirmation(){
        try{
            var raw = localStorage.getItem('d2gc_booking_confirmation');
            return raw ? JSON.parse(raw) : null;
        } catch(e){
            console.error(e);
            return null;
        }
    }

    function d2gRenderBookingConfirmation() {
        var data = d2gGetStoredBookingConfirmation();

        if (!data || !data.appointment_id) {
            return;
        }

        $('#d2gBookingConfirmationModal').remove();

        var html = ''
            + '<div class="modal fade" id="d2gBookingConfirmationModal" tabindex="-1" aria-labelledby="d2gBookingConfirmationModalLabel" aria-hidden="true">'
            + '  <div class="modal-dialog modal-dialog-centered">'
            + '    <div class="modal-content">'
            + '      <div class="modal-header">'
            + '        <h5 class="modal-title" id="d2gBookingConfirmationModalLabel">'
            +              d2gEscapeHtml(d2gcBookingVars.i18n.video_consultation_title || 'Video consultation confirmation')
            + '        </h5>'
            + '        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>'
            + '      </div>'
            + '      <div class="modal-body">'
            + '        <div id="booking_confirmation_box" class="d2g-booking-confirmation">'
            + '          <div class="alert alert-info mb-0">'
            + '            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 mb-4">'
            + '              <div></div>'
            + '              <a href="' + d2gEscapeHtml(data.appointment_manager_url) + '">'
            + '                <span class="d2g-booking-confirmation__badge badge rounded-pill text-primary bg-white px-3 py-2">'
            +                    d2gEscapeHtml(d2gcBookingVars.i18n.your_appointment || 'Your appointment')
            + '                </span>'
            + '              </a>'
            + '            </div>'
            + '            <div class="d-flex flex-column gap-3 mb-4">'
            + '              <div class="d-flex align-items-center d2g-booking-confirmation__item">'
            + '                <span class="d2g-booking-confirmation__icon icon d2cif-calendar me-3"></span>'
            + '                <div class="d2g-booking-confirmation__date mb-0"><strong>' + d2gEscapeHtml(data.booking_date) + '</strong></div>'
            + '              </div>'
            + '              <div class="d-flex align-items-center d2g-booking-confirmation__item">'
            + '                <span class="d2g-booking-confirmation__icon icon d2cif-clock-time me-3"></span>'
            + '                <div class="d2g-booking-confirmation__meta mb-0">' + d2gEscapeHtml(data.booking_time) + ' (' + d2gEscapeHtml(data.booking_timezone) + ')</div>'
            + '              </div>'
            + '              <div class="d-flex align-items-center d2g-booking-confirmation__item">'
            + '                <span class="d2g-booking-confirmation__icon icon d2cif-medical me-3"></span>'
            + '                <div class="d2g-booking-confirmation__meta mb-0">' + d2gEscapeHtml(data.doctor_name) + '</div>'
            + '              </div>'
            + '            </div>'
            + '            <div class="d2g-booking-confirmation__text">'
            + '              <p class="mb-2">' + d2gEscapeHtml(d2gcBookingVars.i18n.reservation_success) + '</p>'
            + '              <p class="mb-0"><a href="' + d2gEscapeHtml(data.appointment_manager_url) + '">' + d2gEscapeHtml(d2gcBookingVars.i18n.reservation_link_text) + '</a></p>'
            + '            </div>'
            + '          </div>'
            + '        </div>'
            + '      </div>'
            + '    </div>'
            + '  </div>'
            + '</div>';

        $('body').append(html);

        var modalElement = document.getElementById('d2gBookingConfirmationModal');
        var modal = new bootstrap.Modal(modalElement);
        modal.show();

        modalElement.addEventListener('hidden.bs.modal', function () {
            $('#d2gBookingConfirmationModal').remove();
        });
    }

    // booking form, slot at a location: the "Show map" box; a video slot hides it. The map itself only loads after the click.
    function d2gSetBookingMap(name, address){
        var $box = $('#d2gc_booking_map');
        if( !$box.length ){
            return;
        }
        $box.find('.d2gc-booking-map-frame').empty();
        $box.find('.d2gc-booking-map-show').prop('hidden', false);
        if( !address ){
            $box.prop('hidden', true);
            return;
        }
        $box.data('address', address).data('name', name);
        $box.find('.d2gc-booking-map-link').attr('href', 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(address));
        $box.prop('hidden', false);
    }

    $(document).on('click', '.d2gc-booking-map-show', function(){
        var $box = $(this).closest('#d2gc_booking_map');
        var address = $box.data('address');
        if( !address ){
            return;
        }
        var lang = (document.documentElement.lang || 'en').slice(0, 2);
        var frame = document.createElement('iframe');
        frame.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(address) + '&z=15&output=embed&hl=' + encodeURIComponent(lang);
        frame.title = d2gcBookingVars.i18n.map_of.replace('%s', $box.data('name') || address);
        frame.style.width = '100%';
        frame.style.border = '0';
        frame.height = '350';
        frame.loading = 'lazy';
        frame.referrerPolicy = 'no-referrer-when-downgrade';
        $box.find('.d2gc-booking-map-frame').empty().append(frame);
        $(this).prop('hidden', true);
    });

    function d2gHandlePrefillFromLocalStorage(){
        var params = new URLSearchParams(window.location.search);
        if( params.get('book') === '1' ){
            $('#start').html(localStorage.getItem('start'));
            $('#end').html(localStorage.getItem('end'));
            $('#start_str').val(localStorage.getItem('start_str'));
            $('#end_str').val(localStorage.getItem('end_str'));
            $('#hourly_price').val(localStorage.getItem('payment_price'));
            $('#pay_price').html(localStorage.getItem('payment_price'));
            $('#vat').val(localStorage.getItem('payment_vat'));
            $('#currency').val(localStorage.getItem('payment_currency'));
            $('#pay_cur').html(localStorage.getItem('payment_currency'));
            $('#location').text(localStorage.getItem('location') || '');
            $('#location_id').val(localStorage.getItem('doc_location_id'));
            d2gSetBookingMap(localStorage.getItem('doc_location_name') || '', localStorage.getItem('doc_location_address') || '');
        }
    }

    function d2gHandleBookingWrapperDisplay(){
        var params = new URLSearchParams(window.location.search);
        var hasBook = params.get('book') === '1';
        var hasCreate = params.get('create_account') === '1';

        if( hasBook || hasCreate ){
            $('#booking_form_wrapper').removeClass('simple_hide');
            var goal = '#booking_form_wrapper';
            setTimeout(function(){
                $('body').scrollTo(goal,{duration:'slow', offset : -260});
            }, 300);
        }
    }

    function d2gCompressImage(file, maxWidth, quality){
        maxWidth = maxWidth || 1024;
        quality = quality || 0.7;

        return new Promise(function(resolve, reject){
            if( !file || !file.type || file.type.indexOf('image/') !== 0 ){
                resolve(null);
                return;
            }

            var img = new Image();
            img.onload = function(){
                var width = img.width;
                var height = img.height;

                if( width > maxWidth ){
                    height = Math.round((height * maxWidth) / width);
                    width = maxWidth;
                }

                var canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;

                var ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);

                var mimeType = file.type;
                if( mimeType === 'image/png' ){
                    mimeType = 'image/png';
                } else if( mimeType === 'image/webp' ){
                    mimeType = 'image/webp';
                } else {
                    mimeType = 'image/jpeg';
                }

                canvas.toBlob(function(blob){
                    if( !blob ){
                        reject(new Error('Compression failed'));
                        return;
                    }

                    var newName = file.name;
                    if( mimeType === 'image/jpeg' && !newName.toLowerCase().match(/\.jpe?g$/) ){
                        newName = newName.replace(/\.[^.]+$/, '') + '-compressed.jpg';
                    } else if( mimeType === 'image/png' && !newName.toLowerCase().match(/\.png$/) ){
                        newName = newName.replace(/\.[^.]+$/, '') + '-compressed.png';
                    } else if( mimeType === 'image/webp' && !newName.toLowerCase().match(/\.webp$/) ){
                        newName = newName.replace(/\.[^.]+$/, '') + '-compressed.webp';
                    }

                    var compressedFile = new File([blob], newName, {
                        type: mimeType,
                        lastModified: Date.now()
                    });

                    resolve(compressedFile);
                }, mimeType, quality);
            };

            img.onerror = function(err){
                reject(err);
            };

            img.src = URL.createObjectURL(file);
        });
    }

    function d2gFileToBase64(file){
        return new Promise(function(resolve, reject){
            if( !file ){
                resolve('');
                return;
            }

            var reader = new FileReader();
            reader.onload = function(){
                resolve(reader.result || '');
            };
            reader.onerror = function(err){
                reject(err);
            };
            reader.readAsDataURL(file);
        });
    }

    // PDFs of the long generic intake as base64 (same as the e-mail advice), '' when no file is chosen
    function d2gPrepareBookingFiles(){
        return Promise.all(['#booking_file_1', '#booking_file_2', '#booking_file_3'].map(function(sel){
            var input = $(sel)[0];
            return d2gFileToBase64(input && input.files && input.files.length ? input.files[0] : null);
        }));
    }

    function d2gPrepareBookingImages(){
        var configs = [
            { input: '#booking_image_1', hidden: '#bookingdermapic1' },
            { input: '#booking_image_2', hidden: '#bookingdermapic2' },
            { input: '#booking_image_3', hidden: '#bookingdermapic3' }
        ];

        var tasks = configs.map(function(item){
            var input = $(item.input)[0];
            var $hidden = $(item.hidden);

            if( !input || !input.files || !input.files.length ){
                return Promise.resolve($hidden.val() || '');
            }

            var file = input.files[0];
            return d2gCompressImage(file, 1024, 0.7)
                .then(function(compressedFile){
                    if( !compressedFile ){
                        return '';
                    }
                    return d2gFileToBase64(compressedFile);
                })
                .then(function(base64String){
                    $hidden.val(base64String || '');
                    return base64String || '';
                });
        });

        return Promise.all(tasks);
    }

    function d2gInitCalendar(){
        if( typeof FullCalendar === 'undefined' ){
            return;
        }

        var timezone = d2gcBookingVars.timezone && d2gcBookingVars.timezone !== '' ? d2gcBookingVars.timezone : Intl.DateTimeFormat().resolvedOptions().timeZone;
        var docSlots = '';
        var calendarEl = document.getElementById('calendar');
        if( ! calendarEl ){
            return;
        }

        var calendar = new FullCalendar.Calendar(calendarEl, {
            headerToolbar: {
                right: 'prev,next',
                left: 'title',
                center: ''
            },
            initialDate: d2gcBookingVars.current_date,
            navLinks: true,
            navLinkDayClick: function( date, jsEvent ) {
                jsEvent.preventDefault();
                return false;
            },
            moreLinkContent: function(arg){
                return {
                    html: '<span class="d2g-availability-label">' + d2gcBookingVars.i18n.more_slots_text + '</span>'
                };
            },
            moreLinkDidMount: function(arg){
                var cell = arg.el.closest('.fc-daygrid-day');
                if( cell ){
                    cell.classList.add('has-availability');
                }
            },
            nowIndicator: true,
            weekNumbers: false,
            weekNumberCalculation: 'ISO',
            editable: false,
            selectable: true,
            dayMaxEvents: true,
            events: function(fetchInfo, successCallback, failureCallback){
                var docId = d2gGetDocId();

                if( d2gcBookingVars.only_cal === false ){
                    var parentElement = document.getElementById('icon_list_' + docId);
                    if( parentElement ){
                        var hasChildWithClass = parentElement.querySelector('.icon-clock') !== null;
                        void(hasChildWithClass);
                    }
                }

                if( docSlots !== '' ){
                    successCallback(docSlots);
                    return;
                }

                var ajax_url = d2gcBookingVars.ajax_url;

                $.ajax({
                    url: ajax_url,
                    type: 'POST',
                    data: {
                        action : 'd2gc_load_availability_data',
                        doc_id : docId,
                        load_data_nonce : d2gcBookingVars.load_data_nonce
                    },
                    success: function(response){
                        if( d2gcBookingVars.only_cal === false ){
                            if( response.data.walkin_check === true ){
                                $('.walk_in_button').removeClass('simple_hide');
                            }

                            if( response.data.tariffs !== '' ){
                                $('.fillup_' + docId).each(function(){
                                    $(this).html(response.data.tariffs);
                                });
                                $('body').find('.booking_con').css('display', 'list-item');
                            } else {
                                $('.fillup_' + docId).each(function(){
                                    $(this).html(d2gcBookingVars.i18n.not_available);
                                });
                            }

                            if( response.data.first_availibility !== '' ){
                                $('.calendar_button').removeClass('simple_hide');
                            } else {
                                $('#calendar_wrapper').css('display', 'none');
                            }
                        }

                        if( d2gcBookingVars.in_tabs === true ){
                            if( response.data.walkin_check === true ){
                                $('.walk_in_button').removeClass('simple_hide');
                            }

                            if( response.data.tariffs !== '' ){
                                $('.fillup_' + docId).each(function(){
                                    $(this).html(response.data.tariffs);
                                });
                            } else {
                                $('.fillup_' + docId).each(function(){
                                    $(this).html(d2gcBookingVars.i18n.not_available);
                                });
                            }

                            if( response.data.first_availibility !== '' ){
                                var first_availability_tab = '<li class="list-group-item icon-clock col-sm-6"> ' + response.data.first_availibility + '</li>';
                                $('#icon_list_' + docId).append(first_availability_tab);
                                $('.calendar_button').removeClass('simple_hide');
                            } else {
                                $('#calendar_wrapper').css('display', 'none');
                            }
                        }

                        docSlots = response.data.doc_slots;
                        if( response.data.first_availibility !== '' ){
                            successCallback(response.data.doc_slots);
                        }
                    },
                    error: function(){
                        failureCallback(new Error('The availability could not be loaded.'));
                    }
                });
            },
            locale: d2gcBookingVars.locale,
            timeZone: timezone,
            slotDuration: '00:15:00',
            scrollTime: '09:00:00',
            eventClick: function(info){
                $('.fc-popover, .fc-more-popover').remove();

                var payment_price = info.event._def.extendedProps.payment_price;
                var payment_currency = info.event._def.extendedProps.payment_currency;
                var payment_vat = info.event._def.extendedProps.payment_vat;

                var part1 = info.event.startStr.split('T');
                var stDateParts = part1[0].split('-');
                var stDate = stDateParts[2] + '/' + stDateParts[1] + '/' + stDateParts[0];
                var part1Time = part1[1].indexOf('-') !== -1 ? part1[1].split('-')[0] : part1[1].split('+')[0];
                part1Time = part1Time.slice(0, -3);
                var niceStart = stDate + ' ' + d2gcBookingVars.i18n.at + ' ' + part1Time + ' (' + timezone + ')';

                var part2 = info.event.endStr.split('T');
                var endDateParts = part2[0].split('-');
                var endDate = endDateParts[2] + '/' + endDateParts[1] + '/' + endDateParts[0];
                var part2Time = part2[1].indexOf('-') !== -1 ? part2[1].split('-')[0] : part2[1].split('+')[0];
                part2Time = part2Time.slice(0, -3);
                var niceEnd = endDate + ' ' + d2gcBookingVars.i18n.at + ' ' + part2Time + ' (' + timezone + ')';

                var doc_location = '';
                var doc_location_id = '';
                var doc_location_name = '';
                var doc_location_address = '';
                if( info.event._def.extendedProps.location !== null ){
                    doc_location_name = info.event._def.extendedProps.location.location_name || '';
                    doc_location_address = info.event._def.extendedProps.location.location_full_adress_url || '';
                    doc_location = doc_location_name + ': ' + doc_location_address;
                    doc_location_id = info.event._def.extendedProps.location.location_id;
                } else {
                    doc_location = d2gcBookingVars.i18n.video;
                }

                $('#start').html(niceStart);
                localStorage.setItem('start', niceStart);

                $('#end').html(niceEnd);
                localStorage.setItem('end', niceEnd);

                $('#start_str').val(info.event.startStr);
                localStorage.setItem('start_str', info.event.startStr);

                $('#end_str').val(info.event.endStr);
                localStorage.setItem('end_str', info.event.endStr);

                $('#hourly_price').val(payment_price);
                $('#pay_price').html(payment_price);
                $('#pay_price2').html(payment_price);
                localStorage.setItem('payment_price', payment_price);

                $('#vat').val(payment_vat);
                localStorage.setItem('payment_vat', payment_vat);

                $('#currency').val(payment_currency);
                $('#pay_cur').html(payment_currency);
                $('#pay_cur2').html(payment_currency);
                localStorage.setItem('payment_currency', payment_currency);

                $('#location').text(doc_location);
                localStorage.setItem('location', doc_location);
                localStorage.setItem('doc_location_name', doc_location_name);
                localStorage.setItem('doc_location_address', doc_location_address);
                d2gSetBookingMap(doc_location_name, doc_location_address);

                $('#location_id').val(doc_location_id);
                localStorage.setItem('doc_location_id', doc_location_id);

                localStorage.setItem('booking_date', stDate);
                localStorage.setItem('booking_time', part1Time);
                localStorage.setItem('booking_timezone', timezone);
                localStorage.setItem('booking_doctor_name', $('#doctor').text().trim());

                $('#booking_form_wrapper').removeClass('simple_hide');
                setTimeout(function(){
                    $('body').scrollTo('#booking_form_wrapper',{duration:'fast', offset : -50});
                }, 200);
            },
            eventContent: function(info){
                var location_name = '';
                var partStart = '';
                if( info.event._def.extendedProps.location !== null ){
                    location_name = d2gEscapeHtml(info.event._def.extendedProps.location.location_name);
                    partStart = '<span class="physical">';
                } else {
                    location_name = d2gcBookingVars.i18n.video;
                    partStart = '<span class="online">';
                }
                var partEnd = '</span>';
                var part1 = info.event.startStr.split('T');
                var theDay = part1[0];
                void(theDay);

                var part1Time = part1[1].indexOf('-') !== -1 ? part1[1].split('-')[0] : part1[1].split('+')[0];
                part1Time = part1Time.slice(0, -3);

                var part2 = info.event.endStr.split('T');
                var part2Time = part2[1].indexOf('-') !== -1 ? part2[1].split('-')[0] : part2[1].split('+')[0];
                part2Time = part2Time.slice(0, -3);

                var html = partStart + part1Time + '-' + part2Time + ' / ' + info.event._def.extendedProps.payment_price + info.event._def.extendedProps.payment_currency + '<br>' + location_name + partEnd;
                return { html: html };
            }
        });

        calendar.render();

        // light style: the slots of a day open in a panel under the calendar (see d2g-light.css), scroll to it
        if( document.getElementById('doctor2go-connect-d2g-light-css') ){
            $(calendarEl).on('click', '.fc-daygrid-more-link', function(){
                setTimeout(function(){
                    var panel = calendarEl.querySelector('.fc-more-popover');
                    if( panel ){
                        // native smooth scroll: jQuery's animation stops short on themes with scroll-behavior: smooth
                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }, 50);
            });
        }

        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(){
            calendar.updateSize();
        });
    }

    function d2gInitBookingForm() {
        // clicking a field removes the red error border again (only the inline style, the normal border stays)
        $('.myrequired').focus(function () {
            $(this).css('border', '');
        });

        $('#submit_booking').off('click').on('click', function (e) {
            e.preventDefault();

            var $btn = $(this);

            if ($('#tel_number').is(':checked')) {
                return false;
            }

            var checker = false;
            var ajax_url = d2gcBookingVars.ajax_url;
            var email = $('#patient_email').val();
            var uname = $('#uname').val();
            var pass = $('#pass1').val();
            var rpass = $('#pass2').val();
            var user_action = $('#user_action').val();
            var user_tel = $('#p_tel').val();
            var location_id = $('#location_id').val();
            var checker_message = '';
            var $bookingForm = $('#booking_form');
            var complaintWrapperVisible = $('#booking_complaint_form_wrapper').length > 0;

            void(uname);
            void(rpass);
            void(user_tel);
            void($bookingForm);
            void(complaintWrapperVisible);

            $('.myrequired').each(function () {
                if ($(this).val() === '') {
                    $(this).css('border', '1px solid #ff5000');
                    checker = true;
                    checker_message = d2gcBookingVars.i18n.fill_required;
                }
            });

            // PDFs (long generic intake): max 1.5 MB per file, same as the e-mail advice
            ['booking_file_1', 'booking_file_2', 'booking_file_3'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el && el.files && el.files[0] && el.files[0].size > 1.5 * 1024 * 1024) {
                    $(el).css('border', '1px solid #ff5000');
                    checker = true;
                    checker_message += d2gcBookingVars.i18n.file_too_large.replace('%s', $('<div>').text(el.files[0].name).html()) + '<br>';
                }
            });

            if (isEmail(email) === 'notOK') {
                $('#patient_email').css('border-color', '#ff5000');
                checker = true;
                checker_message = checker_message + d2gcBookingVars.i18n.invalid_email + '<br>';
            }

            if (!$('#conf_all_vc').is(':checked')) {
                checker = true;
                checker_message += d2gcBookingVars.i18n.legal_check + '<br>';
            }

            if (d2gcBookingVars.recaptcha_site_key && d2gcBookingVars.recaptcha_site_key !== '') {
                if (typeof captchaCodeCalendar === 'undefined' || !captchaCodeCalendar || captchaCodeCalendar.length === 0) {
                    checker = true;
                    checker_message += d2gcBookingVars.i18n.recaptcha_required;
                }
            }

            if (checker === false) {
                $btn.prop('disabled', true); // no double bookings, active again after an error
                $('#booking_form').addClass('loading');
                $('#error').addClass('simple_hide');
                $('#app_msg').addClass('simple_hide');
                $('#app_msg_success').addClass('simple_hide');
                $('#loader_booking').show();

                Promise.all([d2gPrepareBookingImages(), d2gPrepareBookingFiles()]).then(function(prepared){
                    var pdfs = prepared[1] || [];
                    var data = {
                        action: 'd2gc_create_wcc_appointment',
                        start: $('#start_str').val(),
                        end: $('#end_str').val(),
                        vat: $('#vat').val(),
                        email: $('#patient_email').val(),
                        patient_fname: $('#patient_fname').val(),
                        patient_lname: $('#patient_lname').val(),
                        wp_doc_id: $('#wp_doc_id').val(),
                        wcc_user_id: $('#wcc_user_id').val(),
                        docPrice: $('#hourly_price').val(),
                        comment: $('#patient_comment').val(),
                        user_action: user_action,
                        pass: pass,
                        location_id: location_id,
                        token: $('#token').val(),
                        p_tel: $('#p_tel').val(),
                        currency: $('#currency').val(),
                        bday: $('#booking_option_bday').val(),
                        gender: $('#booking_optie_aanhef').val(),
                        intake_type: $('#intake_type').val() || '', // intake of the doctor (none|short|medofenic_advice|derma_email_advice)
                        complaint_description: $('#booking_beschrijf_de_klacht').val() || '',
                        first_noticed: $('#booking_opgemerkt').val() || '',
                        medical_history: $('#booking_history').val() || '',
                        treatment_history: $('#booking_treatment_history').val() || '',
                        complaint_location: $('#booking_locatie').val() || '',
                        booking_ai_info: $('#booking_ai_info').val() || '',
                        newsletter: $('#newsletter_vc').is(':checked') ? 1 : '',
                        derma_pic_1: $('#bookingdermapic1').val(),
                        derma_pic_2: $('#bookingdermapic2').val(),
                        derma_pic_3: $('#bookingdermapic3').val(),
                        file_1_base64: pdfs[0] || '',
                        file_2_base64: pdfs[1] || '',
                        file_3_base64: pdfs[2] || '',
                        'g-recaptcha-response': typeof captchaCodeCalendar !== 'undefined' ? captchaCodeCalendar : '',
                        _wpnonce: $('#_wpnonce').val()
                    };

                    $.post(ajax_url, data, function (response) {
                        if (response && response !== 'error' && !response.error_message) {
                            d2gStoreBookingConfirmation(response);
                            d2gRenderBookingConfirmation();
                            $('#loader_booking').hide();
                            $btn.prop('disabled', false);
                            $('#booking_form_wrapper').addClass('simple_hide');
                        } else {
                            var answer = $('<p>').text((response && response.error_message) || $('<p>').html(d2gcBookingVars.i18n.error_general).text());
                            $('#error').html(answer).removeClass('simple_hide');
                            $('#loader_booking').hide();
                            $('#booking_form').removeClass('loading');
                            $btn.prop('disabled', false);
                            $('body').scrollTo('#booking_form_wrapper', { duration: 'slow', offset: -260 });
                        }

                        
                    }).fail(function () {
                        $('#loader_booking').hide();
                        $('#booking_form').removeClass('loading');
                        $btn.prop('disabled', false);
                        $('#error').html('<p>' + d2gcBookingVars.i18n.error_general + '</p>').removeClass('simple_hide');
                        $('body').scrollTo('#booking_form_wrapper', { duration: 'slow', offset: -260 });
                    });
                }).catch(function(err){
                    console.error(err);
                    $('#loader_booking').hide();
                    $('#booking_form').removeClass('loading');
                    $btn.prop('disabled', false);
                    $('#error').html('<p>' + d2gcBookingVars.i18n.error_general + '</p>').removeClass('simple_hide');
                    $('body').scrollTo('#booking_form_wrapper', { duration: 'slow', offset: -260 });
                });
            } else {
                $('#error').css('display', 'block').html(checker_message);
                $('body').scrollTo('#booking_form_wrapper', { duration: 'slow', offset: -260 });
            }

            return false;
        });
    }

    // Vacation notice on the doctor profile, shown below the doctor's name.
    // d2gcBookingVars.vacation is only set while a vacation period is active (see d2gc_get_vacation_notice_data()).
    function d2gInitHolidayAlert(){
        var vacation = d2gcBookingVars.vacation;
        if( ! vacation || $('.d2g-vacation-notice-top').length ){
            return;
        }

        var $notice = $(
            '<div class="alert alert-warning d-flex align-items-start gap-3 mb-4 d2g-vacation-notice d2g-vacation-notice-top" role="status">' +
                (vacation.icon || '') + // static SVG from d2gc_get_info_icon_svg()
                '<div><strong class="d-block mb-1 js-title"></strong><span class="js-text"></span> <strong class="js-back"></strong></div>' +
            '</div>'
        );
        $notice.find('.js-title').text(vacation.title);
        $notice.find('.js-text').text(vacation.text);
        $notice.find('.js-back').text(vacation.back);

        // inside the content container above the doctor card; tried in this order, so it works for all
        // detail templates (also when overridden in the theme)
        var targets = ['#info_top .entry_content', '.doc_details .container', 'article.type-d2g_doctor'];
        for( var i = 0; i < targets.length; i++ ){
            var $target = $(targets[i]).first();
            if( $target.length ){
                $target.prepend($notice);
                break;
            }
        }
    }

    $(document).ready(function(){
        d2gHandlePrefillFromLocalStorage();
        d2gHandleBookingWrapperDisplay();
        d2gInitBookingForm();
        d2gInitHolidayAlert();
    });

    document.addEventListener('DOMContentLoaded', function(){
        d2gInitCalendar();
    });

})(jQuery);