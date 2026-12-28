<?php
$prefix = isset($path_prefix) ? $path_prefix : '';
?>
<!-- Global Toast Notifications Container -->
<div id="toast-container" class="toast-container"></div>

<!-- Mobile Drawer Overlay -->
<div id="sidebar-overlay" class="sidebar-overlay" onclick="toggleMobileSidebar()"></div>

<!-- Cloud Closet Custom Confirmation Modal -->
<div id="cc-confirm-modal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 16px;" role="dialog" aria-modal="true" aria-labelledby="cc-confirm-title">
    <div style="background: #ffffff; border-radius: 16px; max-width: 420px; width: 100%; padding: 28px 24px 24px; box-shadow: 0 20px 45px rgba(15, 23, 42, 0.22); border: 1px solid rgba(15, 23, 42, 0.08); text-align: center; animation: ccModalFadeIn 0.18s ease-out;">
        <div id="cc-confirm-icon-wrap" style="width: 56px; height: 56px; border-radius: 50%; background: #fdf2f8; color: #db2777; display: inline-flex; align-items: center; justify-content: center; font-size: 1.45rem; margin-bottom: 14px; border: 1px solid #fbcfe8;">
            <i id="cc-confirm-icon" class="fa-solid fa-trash-can"></i>
        </div>
        <h3 id="cc-confirm-title" style="margin: 0 0 8px 0; font-size: 1.2rem; font-weight: 800; color: #0f172a;">Cloud Closet</h3>
        <p id="cc-confirm-message" style="margin: 0 0 22px 0; font-size: 0.94rem; color: #475569; line-height: 1.5;"></p>
        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <button type="button" id="cc-confirm-cancel" style="flex: 1; min-width: 110px; padding: 10px 16px; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-weight: 600; font-size: 0.9rem; cursor: pointer;">
                Cancel
            </button>
            <button type="button" id="cc-confirm-ok" style="flex: 1; min-width: 110px; padding: 10px 16px; border-radius: 10px; border: none; background: #db2777; color: #ffffff; font-weight: 700; font-size: 0.9rem; cursor: pointer; box-shadow: 0 4px 12px rgba(219, 39, 119, 0.25);">
                Yes, Delete
            </button>
        </div>
    </div>
</div>
<style>
@keyframes ccModalFadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}
</style>
<script>
(function() {
    var modal = document.getElementById('cc-confirm-modal');
    var msgEl = document.getElementById('cc-confirm-message');
    var iconEl = document.getElementById('cc-confirm-icon');
    var okBtn = document.getElementById('cc-confirm-ok');
    var cancelBtn = document.getElementById('cc-confirm-cancel');
    var pendingAction = null;

    function closeModal() {
        modal.style.display = 'none';
        pendingAction = null;
    }

    window.showCloudClosetConfirm = function(options) {
        msgEl.textContent = options.message || 'Are you sure you want to proceed?';
        okBtn.textContent = options.confirmText || 'Yes, Delete';
        iconEl.className = options.iconClass || 'fa-solid fa-trash-can';
        pendingAction = options.onConfirm || null;
        modal.style.display = 'flex';
        okBtn.focus();
        return false;
    };

    window.confirmCloudClosetLink = function(event, linkEl, message, confirmText, iconClass) {
        event.preventDefault();
        return window.showCloudClosetConfirm({
            message: message,
            confirmText: confirmText || 'Yes, Delete',
            iconClass: iconClass || 'fa-solid fa-trash-can',
            onConfirm: function() {
                window.location.href = linkEl.getAttribute('href');
            }
        });
    };

    window.confirmCloudClosetForm = function(event, formEl, message, confirmText, iconClass) {
        event.preventDefault();
        return window.showCloudClosetConfirm({
            message: message,
            confirmText: confirmText || 'Yes, Confirm',
            iconClass: iconClass || 'fa-solid fa-triangle-exclamation',
            onConfirm: function() {
                formEl.submit();
            }
        });
    };

    window.confirmCloudClosetButton = function(event, btnEl, message, confirmText, iconClass) {
        event.preventDefault();
        return window.showCloudClosetConfirm({
            message: message,
            confirmText: confirmText || 'Yes, Confirm',
            iconClass: iconClass || 'fa-solid fa-triangle-exclamation',
            onConfirm: function() {
                var form = btnEl.closest('form');
                if (form) {
                    if (btnEl.name) {
                        var hidden = document.createElement('input');
                        hidden.type = 'hidden';
                        hidden.name = btnEl.name;
                        hidden.value = btnEl.value;
                        form.appendChild(hidden);
                    }
                    form.submit();
                }
            }
        });
    };

    okBtn.addEventListener('click', function() {
        var action = pendingAction;
        closeModal();
        if (typeof action === 'function') {
            action();
        }
    });

    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            closeModal();
        }
    });
})();
</script>

<!-- Scripts -->
<script src="<?php echo $prefix; ?>assets/js/script.js?v=3.0"></script>
<script src="<?php echo $prefix; ?>assets/js/dashboard.js?v=3.0"></script>
</body>
</html>
