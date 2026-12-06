import Swal from 'sweetalert2';
import Chart from 'chart.js/auto';
import QRCode from 'qrcode';

window.Swal = Swal;
window.Chart = Chart;
window.QRCode = QRCode;
window.dispatchEvent(new CustomEvent('sibel:assets-ready'));

const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
});

window.sibelToast = (icon, title, text = '') => {
    toast.fire({
        icon,
        title,
        text: text || undefined,
    });
};

window.sibelConfirm = ({
    title = 'Konfirmasi',
    text = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    confirmText = 'Ya, Lanjutkan',
    cancelText = 'Batal',
    icon = 'warning',
    danger = true,
} = {}) => {
    if (!window.Swal) {
        return Promise.resolve(window.confirm(text));
    }

    return window.Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        confirmButtonColor: danger ? '#C43D3D' : '#2D67B2',
        cancelButtonColor: '#687386',
        reverseButtons: true,
        focusCancel: true,
    }).then((result) => result.isConfirmed);
};

window.addEventListener('sibel:toast', (event) => {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    if (!detail) return;
    window.sibelToast(detail.icon ?? 'success', detail.title ?? 'Berhasil', detail.text ?? '');
});
