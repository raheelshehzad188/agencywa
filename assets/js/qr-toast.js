/**
 * AgencyWA QR-ready toast (owner + end user)
 * Expects window.AGENCYWA = { qrPollUrl, storageKey, skipPathContains }
 */
(function () {
    function initQrReadyToasts() {
        var cfg = window.AGENCYWA || {};
        if (!cfg.qrPollUrl) return;
        if (typeof bootstrap === 'undefined') return;

        var storageKey = cfg.storageKey || 'agencywa_qr_toast_seen';
        var seen = {};
        try {
            seen = JSON.parse(sessionStorage.getItem(storageKey) || '{}') || {};
        } catch (e) {
            seen = {};
        }

        function saveSeen() {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(seen));
            } catch (e) {}
        }

        function onQrPage(item) {
            var path = window.location.pathname || '';
            var qs = window.location.search || '';
            if (path.indexOf('session-qr.php') !== -1 && qs.indexOf('id=' + item.id) !== -1) {
                return true;
            }
            if (path.indexOf('connect.php') !== -1 && item.url && qs.indexOf('t=') !== -1) {
                try {
                    var u = new URL(item.url, window.location.origin);
                    if (qs.indexOf('t=' + encodeURIComponent(u.searchParams.get('t') || '')) !== -1) {
                        return true;
                    }
                    if (qs.indexOf(u.searchParams.get('t') || '___') !== -1) {
                        return true;
                    }
                } catch (e) {}
            }
            return false;
        }

        function ensureContainer() {
            var el = document.getElementById('qrToastContainer');
            if (el) return el;
            el = document.createElement('div');
            el.id = 'qrToastContainer';
            el.className = 'toast-container position-fixed top-0 end-0 p-3';
            el.style.zIndex = '1100';
            document.body.appendChild(el);
            return el;
        }

        var primed = false;

        function showToast(item) {
            var key = String(item.id) + ':' + (item.qr_hash || item.updated_at || '');
            if (seen[key]) return;
            if (onQrPage(item)) {
                seen[key] = Date.now();
                saveSeen();
                return;
            }
            if (!primed) {
                seen[key] = Date.now();
                return;
            }

            seen[key] = Date.now();
            saveSeen();

            var name = item.session_name || ('#' + item.id);
            var toastEl = document.createElement('div');
            toastEl.className = 'toast qr-ready-toast align-items-center text-bg-success border-0 mb-2';
            toastEl.setAttribute('role', 'alert');
            toastEl.innerHTML =
                '<div class="d-flex">' +
                    '<div class="toast-body" style="cursor:pointer">' +
                        '<div class="fw-semibold mb-1">Ready to connect</div>' +
                        '<div><code class="text-white">' + escapeHtml(name) + '</code> session is ready to connect</div>' +
                        '<div class="small opacity-75 mt-1">Click to open QR code</div>' +
                    '</div>' +
                    '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
                '</div>';

            ensureContainer().appendChild(toastEl);
            var toast = new bootstrap.Toast(toastEl, { autohide: true, delay: 15000 });
            toast.show();

            toastEl.querySelector('.toast-body').addEventListener('click', function () {
                window.location.href = item.url;
            });
            toastEl.addEventListener('hidden.bs.toast', function () {
                toastEl.remove();
            });
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function poll() {
            fetch(cfg.qrPollUrl, { cache: 'no-store', credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || !res.success || !Array.isArray(res.sessions)) return;
                    res.sessions.forEach(showToast);
                    if (!primed) {
                        primed = true;
                        saveSeen();
                    }
                })
                .catch(function () {});
        }

        poll();
        setInterval(poll, 4000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQrReadyToasts);
    } else {
        initQrReadyToasts();
    }
})();
