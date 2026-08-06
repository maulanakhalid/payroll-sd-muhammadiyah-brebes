import Swal from 'sweetalert2';

const BRAND = {
    confirmButtonColor: '#17233c',
    cancelButtonColor: '#94a3b8',
    customClass: {
        popup: 'rounded-3xl font-sans',
        confirmButton: 'rounded-xl font-extrabold',
        cancelButton: 'rounded-xl font-bold',
    },
};

export const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    didOpen: el => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

export function alertError(title, text) {
    return Swal.fire({ ...BRAND, icon: 'error', title, text });
}

export function confirmDialog({ title, text, confirmText, danger }) {
    return Swal.fire({
        ...BRAND,
        icon: danger ? 'warning' : 'question',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Batal',
        confirmButtonColor: danger ? '#dc2626' : BRAND.confirmButtonColor,
        reverseButtons: true,
        focusCancel: danger,
    });
}

function bindConfirmForms() {
    document.addEventListener('submit', event => {
        const form = event.target.closest('form[data-confirm]');

        if (! form || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        confirmDialog({
            title: form.dataset.confirmTitle || 'Anda yakin?',
            text: form.dataset.confirm,
            confirmText: form.dataset.confirmButton || 'Ya, lanjutkan',
            danger: form.dataset.confirmDanger === 'true',
        }).then(result => {
            if (result.isConfirmed) {
                form.dataset.confirmed = 'true';
                form.requestSubmit();
            }
        });
    });
}

function showFlashMessages() {
    const flashElement = document.getElementById('flash-messages');

    if (! flashElement) {
        return;
    }

    const flash = JSON.parse(flashElement.textContent);

    if (flash.success) {
        toast.fire({ icon: 'success', title: flash.success });
    }

    if (flash.warning) {
        toast.fire({ icon: 'warning', title: flash.warning });
    }

    if (flash.errors?.length) {
        toast.fire({ icon: 'error', title: 'Ada data yang perlu diperiksa.' });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    bindConfirmForms();
    showFlashMessages();
});

export default Swal;
