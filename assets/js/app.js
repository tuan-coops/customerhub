'use strict';

const App = {
    // Hàm gọi AJAX bằng Fetch API và chuẩn hóa lỗi trả về từ PHP.
    async request(url, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('Accept', 'application/json');

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);

        try {
            const response = await fetch(url, { ...options, headers, signal: controller.signal });
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('Máy chủ trả về dữ liệu không đúng định dạng JSON.');
            }

            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Không thể xử lý yêu cầu.');
            }
            return result;
        } catch (error) {
            if (error.name === 'AbortError') {
                throw new Error('Yêu cầu quá thời gian phản hồi. Vui lòng thử lại.');
            }
            throw error;
        } finally {
            clearTimeout(timeout);
        }
    },

    toast(message, type = 'primary') {
        const element = document.querySelector('#appToast');
        if (!element) return;
        element.classList.remove('text-bg-primary', 'text-bg-success', 'text-bg-danger', 'text-bg-warning');
        element.classList.add(`text-bg-${type}`);
        element.querySelector('.toast-body').textContent = message;
        bootstrap.Toast.getOrCreateInstance(element, { delay: 4000 }).show();
    },

    // Mã hóa ký tự đặc biệt chống tấn công XSS khi render dữ liệu vào DOM
    escape(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    },

    // Trì hoãn thực thi callback để tối ưu tìm kiếm (Debounce)
    debounce(callback, delay = 350) {
        let timer;
        return (...args) => {
            clearTimeout(timer);
            timer = setTimeout(() => callback(...args), delay);
        };
    },

    setButtonLoading(button, loading, label = 'Đang xử lý...') {
        if (!button) return;
        if (loading) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>${label}`;
        } else {
            button.disabled = false;
            button.innerHTML = button.dataset.originalHtml || button.innerHTML;
        }
    }
};

const dateElement = document.querySelector('#currentDate');
if (dateElement) {
    dateElement.textContent = new Intl.DateTimeFormat('vi-VN', { weekday: 'long', day: '2-digit', month: '2-digit', year: 'numeric' }).format(new Date());
}
