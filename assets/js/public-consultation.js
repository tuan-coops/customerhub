'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#consultationForm');
    const alertBox = document.querySelector('#publicAlert');
    const button = document.querySelector('#submitConsultation');

    // Gửi form đăng ký tư vấn bằng AJAX Fetch API không reload trang
    form.addEventListener('submit', async event => {
        event.preventDefault();
        form.classList.add('was-validated');
        if (!form.checkValidity()) return;

        alertBox.classList.add('d-none');
        App.setButtonLoading(button, true, 'Đang gửi yêu cầu...');

        try {
            const body = new FormData(form);
            const result = await App.request('api/customers/public-create.php', { method: 'POST', body });

            alertBox.className = 'alert alert-success';
            const code = result.data?.customer_code ? ` Mã yêu cầu: ${result.data.customer_code}.` : '';
            alertBox.textContent = result.message + code;
            alertBox.focus();

            form.reset();
            form.classList.remove('was-validated');
        } catch (error) {
            alertBox.className = 'alert alert-danger';
            alertBox.textContent = error.message;
            alertBox.focus();
        } finally {
            App.setButtonLoading(button, false);
        }
    });
});
