(function (window, $) {
    'use strict';

    var urlCid = new URLSearchParams(window.location.search).get('candidate_id') || '';

    function loadResumes() {
        var caps = window.OGHire.capabilities;
        if (!caps.canAny(['can_upload_resume', 'can_view_all_candidates'])) {
            $('#res-content').prop('hidden', true);
            $('#res-denied').prop('hidden', false);
            return;
        }
        $('#res-denied').prop('hidden', true);
        $('#res-content').prop('hidden', false);

        var filterCid = $('#res-filter-candidate').val() || urlCid;

        Promise.all([
            window.OGHireServices.resumes({ candidate_id: filterCid }),
            window.OGHireServices.candidates({ status: 'active', page: 1, page_size: 100 })
        ]).then(function (results) {
            var resumes = results[0].results || [];
            var cands = results[1].results || [];
            var fmt = window.OGHire.format;

            if ($('#res-filter-candidate option').length <= 1) {
                var opts = cands.map(function (c) {
                    return '<option value="' + fmt.esc(c.id) + '">' + fmt.esc(c.name) + ' (' + fmt.esc(c.designation) + ')</option>';
                }).join('');
                $('#res-filter-candidate').append(opts).val(urlCid);
                $('#res-candidate').html(opts);
                if (urlCid) $('#res-candidate').val(urlCid);
            }

            $('#res-count').text(resumes.length + ' version(s)');

            if (!resumes.length) {
                $('#res-table-wrap').html('<div class="empty">No resume versions uploaded for this selection.</div>');
            } else {
                var rowsHtml = resumes.map(function (r) {
                    return '<tr>' +
                        '<td><a href="/candidates/' + encodeURIComponent(r.cid) + '" class="nm">' + fmt.esc(r.candidate_name) + '</a>' +
                            '<span class="sub">' + fmt.esc(r.file_name) + '</span></td>' +
                        '<td><span class="badge info">v' + r.version + '</span></td>' +
                        '<td class="num opt">' + r.size_kb + ' KB</td>' +
                        '<td class="opt">' + fmt.esc(r.uploaded_by) + '<span class="sub">' + fmt.dateTimeIST(r.uploaded_at) + '</span></td>' +
                        '<td style="text-align:right">' +
                            '<button type="button" class="btn sm" data-res-download="' + fmt.esc(r.id) + '">Authorized Download</button>' +
                        '</td>' +
                        '</tr>';
                }).join('');

                $('#res-table-wrap').html(
                    '<div class="tablewrap"><table>' +
                    '<thead><tr><th>Candidate &amp; File</th><th>Version</th><th class="num opt">Size</th><th class="opt">Uploaded</th><th></th></tr></thead>' +
                    '<tbody>' + rowsHtml + '</tbody>' +
                    '</table></div>'
                );
            }

            window.OGHire.capabilities.applyVisibility('#res-content');
        }).catch(function (err) {
            window.OGHire.toast(err.message, 'err');
        });
    }

    $(function () {
        loadResumes();

        $('#res-filter-candidate').on('change', function () {
            urlCid = $(this).val();
            loadResumes();
        });

        $('#resume-upload-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var val = window.OGHire.validation;
            val.clearErrors($form);

            var fileInput = $('#res-file')[0];
            var file = fileInput && fileInput.files && fileInput.files[0];
            if (!file) {
                val.setFieldError($form, 'resume_file', 'Select a PDF or DOCX file.');
                return;
            }
            if (!/\.(pdf|docx)$/i.test(file.name)) {
                val.setFieldError($form, 'resume_file', 'Only PDF and DOCX files are allowed.');
                window.OGHire.toast('Invalid file type. Only PDF and DOCX are allowed.', 'err');
                return;
            }
            var sizeKb = Math.max(1, Math.round(file.size / 1024));
            if (sizeKb > 10240) {
                val.setFieldError($form, 'resume_file', 'File exceeds 10 MB maximum size.');
                return;
            }

            var formData = new FormData();
            formData.append('candidate_id', $('#res-candidate').val());
            formData.append('resume_file', file);

            val.lockSubmit($form, function () {
                return window.OGHireServices.uploadResume(formData).then(function (created) {
                    window.OGHire.toast('Uploaded ' + created.file_name + ' (v' + created.version + ').', 'ok');
                    $form[0].reset();
                    loadResumes();
                }).catch(function (err) {
                    window.OGHire.toast(err.message, 'err');
                });
            });
        });

        $(document).on('click', '[data-res-download]', function () {
            var id = $(this).attr('data-res-download');
            window.OGHireServices.downloadResume(id)
                .then(function (res) {
                    window.OGHire.toast('Authorized download via ' + res.authorized_endpoint + ' (' + res.file_name + ', v' + res.version + ').', 'ok');
                })
                .catch(function (err) {
                    window.OGHire.toast(err.message, 'err');
                });
        });

        $(document).on('oghire:persona-changed', loadResumes);
    });
})(window, jQuery);
