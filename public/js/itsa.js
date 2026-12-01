(() => {
    'use strict';

    const ready = (callback) => {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback, { once: true });
        } else {
            callback();
        }
    };

    ready(() => {
        const sidebar = document.getElementById('sidebar');
        const sidebarBackdrop = document.querySelector('[data-sidebar-close]');
        const sidebarToggles = document.querySelectorAll('[data-sidebar-toggle]');
        const mobileBreakpoint = 900;

        const closeSidebar = ({ restoreFocus = false } = {}) => {
            if (!sidebar) return;

            sidebar.classList.remove('open');
            sidebarBackdrop?.classList.remove('visible');
            document.body.classList.remove('sidebar-open');
            sidebarToggles.forEach((button) => button.setAttribute('aria-expanded', 'false'));

            if (restoreFocus) sidebarToggles[0]?.focus();
        };

        const openSidebar = () => {
            if (!sidebar || window.innerWidth > mobileBreakpoint) return;

            sidebar.classList.add('open');
            sidebarBackdrop?.classList.add('visible');
            document.body.classList.add('sidebar-open');
            sidebarToggles.forEach((button) => button.setAttribute('aria-expanded', 'true'));
            sidebar.querySelector('.nav-link')?.focus({ preventScroll: true });
        };

        sidebarToggles.forEach((button) => {
            button.addEventListener('click', () => {
                sidebar?.classList.contains('open') ? closeSidebar() : openSidebar();
            });
        });

        sidebarBackdrop?.addEventListener('click', () => closeSidebar({ restoreFocus: true }));

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && sidebar?.classList.contains('open')) {
                closeSidebar({ restoreFocus: true });
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > mobileBreakpoint) closeSidebar();
        }, { passive: true });

        if (window.lucide) window.lucide.createIcons();

        // Convert server-side flash/validation messages into one consistent SweetAlert2 notice.
        const flashAlerts = [...document.querySelectorAll('.alert')];
        if (window.Swal) {
            const toast = window.Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3600,
                timerProgressBar: true,
                customClass: {
                    popup: 'itsa-swal-popup',
                    title: 'itsa-swal-title',
                },
            });

            flashAlerts.forEach((alert) => {
                const isSuccess = alert.classList.contains('alert-success');
                const heading = alert.querySelector('strong')?.textContent?.trim();
                const listItems = [...alert.querySelectorAll('li')].map((item) => item.textContent.trim());
                const message = listItems.length
                    ? listItems.join(' • ')
                    : alert.querySelector('span')?.textContent?.trim() || alert.textContent.trim();

                alert.remove();

                if (isSuccess) {
                    toast.fire({ icon: 'success', title: message || 'Perubahan berhasil disimpan.' });
                } else {
                    window.Swal.fire({
                        icon: 'error',
                        title: heading || 'Proses belum berhasil',
                        text: message || 'Terjadi kesalahan. Periksa kembali data Anda.',
                        confirmButtonText: 'Mengerti',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'itsa-swal-popup',
                            title: 'itsa-swal-title',
                            confirmButton: 'itsa-swal-confirm',
                        },
                    });
                }
            });
        }

        // Confirm important form actions without browser alert()/confirm() when SweetAlert2 is available.
        document.addEventListener('submit', async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;

            if (form.dataset.confirmApproved === 'true') {
                delete form.dataset.confirmApproved;
                return;
            }

            const submitter = event.submitter;
            const message = form.dataset.confirm || submitter?.dataset.confirm;
            if (!message) return;

            event.preventDefault();
            if (form.dataset.confirmPending === 'true') return;
            form.dataset.confirmPending = 'true';

            const title = form.dataset.confirmTitle || submitter?.dataset.confirmTitle || 'Konfirmasi tindakan';
            const icon = form.dataset.confirmIcon || submitter?.dataset.confirmIcon || 'warning';
            let confirmed = false;

            if (window.Swal) {
                const result = await window.Swal.fire({
                    icon,
                    title,
                    text: message,
                    showCancelButton: true,
                    confirmButtonText: 'Ya, lanjutkan',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    focusCancel: true,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'itsa-swal-popup',
                        title: 'itsa-swal-title',
                        confirmButton: 'itsa-swal-confirm',
                        cancelButton: 'itsa-swal-cancel',
                        actions: 'itsa-swal-actions',
                    },
                });
                confirmed = result.isConfirmed;
            } else {
                // Graceful fallback only if the CDN is unavailable.
                confirmed = window.confirm(message);
            }

            delete form.dataset.confirmPending;

            if (confirmed) {
                form.dataset.confirmApproved = 'true';
                if (submitter && submitter.form === form) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            }
        });

        document.querySelectorAll('[data-file-input]').forEach((input) => {
            input.addEventListener('change', () => {
                const target = input.closest('.upload-zone')?.querySelector('[data-file-name]');
                if (target) target.textContent = input.files?.[0]?.name || 'Belum ada file dipilih';
            });
        });

        document.querySelectorAll('[data-dismiss-alert]').forEach((button) => {
            button.addEventListener('click', () => button.closest('.alert')?.remove());
        });

        document.querySelectorAll('[data-table-search]').forEach((input) => {
            input.addEventListener('input', () => {
                const table = document.getElementById(input.dataset.tableSearch);
                if (!table) return;

                const query = input.value.trim().toLocaleLowerCase('id');
                table.querySelectorAll('tbody tr').forEach((row) => {
                    row.hidden = !row.textContent.toLocaleLowerCase('id').includes(query);
                });
            });
        });
    });
})();
