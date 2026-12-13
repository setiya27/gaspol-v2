import Swal from 'sweetalert2';

export const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (toastEl) => {
        toastEl.addEventListener('mouseenter', Swal.stopTimer);
        toastEl.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

export async function confirmAction({
    title = 'Konfirmasi Tindakan',
    text = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    confirmButtonText = 'Ya, Lanjutkan',
    cancelButtonText = 'Batal',
    icon = 'question',
    confirmButtonColor = '#4f46e5',
} = {}) {
    const result = await Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        confirmButtonColor,
        cancelButtonColor: '#64748b',
        confirmButtonText,
        cancelButtonText,
        reverseButtons: true,
        focusCancel: icon === 'warning',
    });

    return result.isConfirmed;
}

export async function confirmDanger({
    title = 'Hapus Data?',
    text = 'Tindakan ini tidak dapat dibatalkan.',
    confirmButtonText = 'Ya, Hapus',
    cancelButtonText = 'Batal',
} = {}) {
    return confirmAction({
        title,
        text,
        confirmButtonText,
        cancelButtonText,
        icon: 'warning',
        confirmButtonColor: '#e11d48',
    });
}

export default Swal;
