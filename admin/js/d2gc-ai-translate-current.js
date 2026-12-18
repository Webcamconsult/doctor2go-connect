jQuery(function ($) {
	// Shows a message with optional small lines under it. All texts go in as text, never as HTML: the message can
	// come from the OpenAI API.
	function d2gcShowTranslateResult($result, color, message, notes) {
		const $box = $('<div>').css('color', color).text(message);
		(notes || []).forEach(function (note) {
			$box.append('<br>', $('<small>').text(note));
		});
		$result.empty().append($box);
	}

	const texts = d2gcAiTranslateCurrent.texts;

	$(document).on('click', '#d2gc-translate-current-btn', function () {
		const $button = $(this);
		const postId = $button.data('post-id');
		const $result = $('#d2gc-translate-result');
		const translatePostFields = $('#d2gc-translate-post-fields').is(':checked') ? '1' : '0';

		if (!postId) {
			d2gcShowTranslateResult($result, 'red', texts.missingPostId);
			return;
		}

		$button.prop('disabled', true).text(texts.translating);
		$result.empty();

		$.post(d2gcAiTranslateCurrent.ajaxUrl, {
			action: 'd2gc_translate_doctor_fields_into_current_post',
			nonce: d2gcAiTranslateCurrent.nonce,
			post_id: postId,
			translate_post_fields: translatePostFields
		})
			.done(function (response) {
				if (response && response.success) {
					const postFields = Array.isArray(response.data.updated_post_fields) ? response.data.updated_post_fields.join(', ') : '';
					const metaFields = Array.isArray(response.data.saved_keys) ? response.data.saved_keys.join(', ') : '';

					const notes = [];
					if (postFields) {
						notes.push(texts.postFields + ' ' + postFields);
					}
					if (metaFields) {
						notes.push(texts.metaFields + ' ' + metaFields);
					}
					notes.push(texts.reloading);
					d2gcShowTranslateResult($result, 'green', response.data.message, notes);

					setTimeout(function () {
						window.location.reload();
					}, 1200);
				} else {
					const message = response && response.data && response.data.message
						? response.data.message
						: texts.unknownError;
					d2gcShowTranslateResult($result, 'red', message);
					$button.prop('disabled', false).text(texts.button);
				}
			})
			.fail(function (xhr) {
				let message = texts.requestFailed;
				if (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
					message = xhr.responseJSON.data.message;
				}
				d2gcShowTranslateResult($result, 'red', message);
				$button.prop('disabled', false).text(texts.button);
			});
	});
});