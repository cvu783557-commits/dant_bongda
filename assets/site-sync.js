(() => {
    const script = document.currentScript;
    if (!script || !script.src) {
        console.error('Không tìm thấy URL của script đồng bộ trang.');
        return;
    }

    const revisionUrl = new URL('site-revision', script.src);
    let revision = null;
    let requestInProgress = false;
    let consecutiveFailures = 0;
    let hasUnsavedChanges = false;
    let updatePending = false;
    let updateNoticeShown = false;
    let notice;

    const hideNotice = () => {
        if (notice) {
            notice.remove();
            notice = null;
        }
    };

    const showNotice = (message, showReloadButton) => {
        hideNotice();

        notice = document.createElement('div');
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        notice.style.cssText = 'position:fixed;z-index:2000;left:1rem;right:1rem;bottom:1rem;max-width:42rem;margin:auto;padding:1rem 1.25rem;background:#173f2d;color:#fff;border-radius:.75rem;box-shadow:0 6px 24px rgba(0,0,0,.2);display:flex;align-items:center;justify-content:space-between;gap:1rem';

        const text = document.createElement('span');
        text.textContent = message;
        notice.appendChild(text);

        if (showReloadButton) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = 'Cập nhật ngay';
            button.style.cssText = 'flex-shrink:0;border:0;border-radius:.4rem;padding:.45rem .75rem;background:#d9f36a;color:#173f2d;font-weight:600;cursor:pointer';
            button.addEventListener('click', () => window.location.reload());
            notice.appendChild(button);
        }

        document.body.appendChild(notice);
    };

    document.addEventListener('input', (event) => {
        if (event.target instanceof Element && event.target.closest('form')) {
            hasUnsavedChanges = true;
        }
    });
    document.addEventListener('change', (event) => {
        if (event.target instanceof Element && event.target.closest('form')) {
            hasUnsavedChanges = true;
        }
    });
    document.addEventListener('submit', (event) => {
        if (event.target instanceof HTMLFormElement) {
            hasUnsavedChanges = false;
        }
    }, true);

    const applyPendingUpdate = () => {
        if (!updatePending || document.hidden) {
            return;
        }
        if (hasUnsavedChanges) {
            if (!updateNoticeShown) {
                updateNoticeShown = true;
                showNotice('Trang đã có dữ liệu mới. Hãy lưu biểu mẫu trước hoặc chọn cập nhật ngay.', true);
            }
            return;
        }
        window.location.reload();
    };

    const checkForUpdates = async () => {
        if (requestInProgress || document.hidden) {
            return;
        }
        requestInProgress = true;

        try {
            const response = await fetch(revisionUrl, {
                cache: 'no-store',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) {
                throw new Error(`Đồng bộ trang trả về HTTP ${response.status}`);
            }

            const data = await response.json();
            if (typeof data.revision !== 'string') {
                throw new Error('Dữ liệu phiên bản đồng bộ không hợp lệ.');
            }

            consecutiveFailures = 0;
            if (revision === null) {
                revision = data.revision;
                return;
            }
            if (revision === data.revision) {
                if (updatePending) {
                    applyPendingUpdate();
                } else {
                    hideNotice();
                }
                return;
            }

            revision = data.revision;
            updatePending = true;
            applyPendingUpdate();
        } catch (error) {
            consecutiveFailures += 1;
            console.error('Không kiểm tra được cập nhật mới nhất.', error);
            if (consecutiveFailures >= 3 && !updatePending && !notice) {
                showNotice('Không thể kiểm tra cập nhật trực tiếp. Vui lòng kiểm tra kết nối mạng.', false);
            }
        } finally {
            requestInProgress = false;
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkForUpdates();
        }
    });
    checkForUpdates();
    window.setInterval(checkForUpdates, 5000);
})();
