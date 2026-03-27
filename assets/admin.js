/* global ajaxurl */
(function () {
    'use strict';

    // ── Expand / Collapse individual sections ─────────────────────────────────
    document.querySelectorAll('.aidbi-section-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', String(!expanded));
            var body = btn.nextElementSibling;
            if (body) {
                body.classList.toggle('collapsed', expanded);
            }
        });
    });

    // ── Expand / Collapse All ─────────────────────────────────────────────────
    var toggleAllBtn = document.getElementById('aidbi-toggle-all');
    if (toggleAllBtn) {
        var allExpanded = true;
        toggleAllBtn.addEventListener('click', function () {
            allExpanded = !allExpanded;
            document.querySelectorAll('.aidbi-section-toggle').forEach(function (btn) {
                btn.setAttribute('aria-expanded', String(allExpanded));
                var body = btn.nextElementSibling;
                if (body) {
                    body.classList.toggle('collapsed', !allExpanded);
                }
            });
        });
    }

    // ── Copy full report to clipboard ─────────────────────────────────────────
    var copyBtn = document.getElementById('aidbi-copy-btn');
    var notice = document.getElementById('aidbi-copy-notice');

    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var nonce = copyBtn.getAttribute('data-nonce');

            var xhr = new XMLHttpRequest();
            xhr.open('POST', ajaxurl, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.onload = function () {
                if (xhr.status === 200) {
                    try {
                        var json = JSON.parse(xhr.responseText);
                        if (json.success && json.data) {
                            navigator.clipboard.writeText(json.data).then(function () {
                                showNotice();
                            }).catch(function () {
                                // Fallback for browsers that block clipboard API
                                fallbackCopy(json.data);
                            });
                        }
                    } catch (e) {
                        // ignore parse error
                    }
                }
            };
            xhr.send(
                'action=aidbi_get_full_report&nonce=' + encodeURIComponent(nonce)
            );
        });
    }

    function showNotice() {
        if (!notice) return;
        notice.style.display = 'inline';
        setTimeout(function () {
            notice.style.display = 'none';
        }, 3000);
    }

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try {
            document.execCommand('copy');
            showNotice();
        } catch (e) {
            alert('Could not copy automatically. Please copy the text manually.');
        }
        document.body.removeChild(ta);
    }
}());
