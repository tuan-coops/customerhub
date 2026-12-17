'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const customerModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#customerModal'));
    const deleteModal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#deleteCustomerModal'));
    const customerForm = document.querySelector('#customerForm');
    const formAlert = document.querySelector('#formAlert');
    const saveButton = document.querySelector('#saveCustomerButton');

    const config = window.CustomerConfig || {};
    const typeLabels = config.types || {};
    CustomerDetail.init(config);

    const statusBadgeClasses = {
        lead: 'badge-lead',
        consulting: 'badge-consulting',
        high_interest: 'badge-high_interest',
        appointment: 'badge-appointment',
        registered: 'badge-registered',
        no_demand: 'badge-no_demand',
        unreachable: 'badge-unreachable'
    };

    let currentPage = 1;
    let deleteTarget = null;

    function getInitials(name) {
        if (!name) return 'KH';
        const parts = name.trim().split(/\s+/);
        if (parts.length === 1) return parts[0].substring(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    // Tải danh sách khách hàng theo bộ lọc và phân trang bằng AJAX
    async function loadCustomers(page = 1) {
        currentPage = page;

        const params = new URLSearchParams({
            page,
            keyword: document.querySelector('#keyword').value.trim(),
            type: document.querySelector('#typeFilter').value,
            status: document.querySelector('#statusFilter').value,
            source: document.querySelector('#sourceFilter').value,
            sort: document.querySelector('#sortFilter').value
        });

        const rows = document.querySelector('#customerRows');
        rows.innerHTML = '<tr><td colspan="6" class="loading-skeleton"><span class="spinner-border spinner-border-sm text-primary me-2" aria-hidden="true"></span><span>Đang tải danh sách khách hàng...</span></td></tr>';

        try {
            const result = await App.request(`api/customers/list.php?${params}`);
            renderCustomers(result.data);
        } catch (error) {
            rows.innerHTML = `<tr><td colspan="6"><div class="alert alert-danger my-3">${App.escape(error.message)}</div></td></tr>`;
        }
    }

    // Render bảng khách hàng, dùng App.escape chống lỗi bảo mật XSS
    function renderCustomers(data) {
        const rows = document.querySelector('#customerRows');
        document.querySelector('#resultSummary').textContent = `${data.pagination.total_records.toLocaleString('vi-VN')} khách hàng trong hệ thống`;

        rows.innerHTML = data.customers.length ? data.customers.map(customer => {
            const initials = getInitials(customer.full_name);
            const badgeClass = statusBadgeClasses[customer.customer_type] || 'badge-lead';

            return `<tr>
                <td>
                    <div class="customer-cell">
                        <div class="customer-avatar">${App.escape(initials)}</div>
                        <div>
                            <div class="customer-name">${App.escape(customer.full_name)}</div>
                            <div class="customer-meta">${App.escape(customer.customer_code)} · ${App.escape(customer.phone_number)}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="fw-medium text-dark">${App.escape(customer.language_interest || 'Ngoại ngữ')}</div>
                    <div class="customer-meta">${App.escape(customer.learning_goal || customer.email || 'Chưa có ghi chú mục tiêu')}</div>
                    <span class="source-chip"><i class="bi bi-tag" style="font-size: .65rem;" aria-hidden="true"></i>${App.escape(customer.source || 'Khác')}</span>
                </td>
                <td>
                    <span class="status-badge ${badgeClass}">
                        ${App.escape(typeLabels[customer.customer_type] || customer.customer_type)}
                    </span>
                </td>
                <td>
                    <span class="text-secondary small d-inline-flex align-items-center">
                        <i class="bi bi-person-check me-1 text-muted" aria-hidden="true"></i>${App.escape(customer.admin_name || 'Admin')}
                    </span>
                </td>
                <td class="customer-meta">${formatDate(customer.updated_at)}</td>
                <td class="text-end">
                    <div class="d-inline-flex gap-1" role="group" aria-label="Thao tác khách hàng">
                        <button class="btn-action btn-action-view" type="button" data-action="view" data-id="${customer.id}" title="Xem chi tiết khách hàng">
                            <i class="bi bi-eye" aria-hidden="true"></i><span>Xem</span>
                        </button>
                        <button class="btn-action btn-action-edit" type="button" data-action="edit" data-id="${customer.id}" title="Sửa thông tin khách hàng">
                            <i class="bi bi-pencil" aria-hidden="true"></i><span>Sửa</span>
                        </button>
                        <button class="btn-action btn-action-delete" type="button" data-action="delete" data-id="${customer.id}" title="Xóa khách hàng">
                            <i class="bi bi-trash" aria-hidden="true"></i><span>Xóa</span>
                        </button>
                    </div>
                </td>
            </tr>`;
        }).join('') : `<tr><td colspan="6"><div class="empty-state"><i class="bi bi-search" aria-hidden="true"></i><strong>Không tìm thấy khách hàng</strong><div>Hãy thử thay đổi từ khóa hoặc bộ lọc tìm kiếm.</div></div></td></tr>`;

        document.querySelector('#pagination').innerHTML = Array.from(
            { length: data.pagination.total_pages },
            (_, index) => index + 1
        ).map(page => `
            <li class="page-item ${page === data.pagination.page ? 'active' : ''}">
                <button class="page-link" type="button" data-page="${page}" ${page === data.pagination.page ? 'aria-current="page"' : ''}>${page}</button>
            </li>
        `).join('');
    }

    function formatDate(value) {
        if (!value) return '—';
        const date = new Date(value.replace(' ', 'T'));
        return Number.isNaN(date.getTime()) ? '—' : new Intl.DateTimeFormat('vi-VN', {
            day: '2-digit', month: '2-digit', year: 'numeric'
        }).format(date);
    }

    function openCreateModal() {
        customerForm.reset();
        customerForm.classList.remove('was-validated');
        document.querySelector('#customerId').value = '';
        document.querySelector('#languageInterest').value = 'Tiếng Anh';
        document.querySelector('#source').value = 'Website';
        document.querySelector('#customerType').value = 'lead';
        document.querySelector('#customerStatus').value = 'active';
        document.querySelector('#customerModalTitle').textContent = 'Thêm khách hàng';
        saveButton.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Lưu khách hàng';
        formAlert.classList.add('d-none');
        customerModal.show();
    }

    async function openEditModal(id, trigger) {
        trigger.disabled = true;
        try {
            const result = await App.request(`api/customers/detail.php?id=${id}`);
            const customer = result.data.customer;
            customerForm.reset();
            customerForm.classList.remove('was-validated');

            [
                'id', 'full_name', 'phone_number', 'email', 'occupation', 'language_interest',
                'learning_goal', 'current_level', 'preferred_schedule', 'learning_format',
                'source', 'customer_type', 'status', 'note'
            ].forEach(name => {
                const field = customerForm.elements.namedItem(name);
                if (field) field.value = customer[name] ?? '';
            });

            document.querySelector('#customerModalTitle').textContent = 'Sửa thông tin khách hàng';
            saveButton.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Cập nhật thông tin';
            formAlert.classList.add('d-none');
            customerModal.show();
        } catch (error) {
            App.toast(error.message, 'danger');
        } finally {
            trigger.disabled = false;
        }
    }

    // Debounce tìm kiếm 350ms giảm số lượng request gửi lên server
    document.querySelector('#keyword').addEventListener('input', App.debounce(() => loadCustomers(1)));
    document.querySelector('#typeFilter').addEventListener('change', () => loadCustomers(1));
    document.querySelector('#statusFilter').addEventListener('change', () => loadCustomers(1));
    document.querySelector('#sourceFilter').addEventListener('change', () => loadCustomers(1));
    document.querySelector('#sortFilter').addEventListener('change', () => loadCustomers(1));

    document.querySelector('#resetFilters').addEventListener('click', () => {
        document.querySelector('#keyword').value = '';
        document.querySelector('#typeFilter').value = '';
        document.querySelector('#statusFilter').value = 'active';
        document.querySelector('#sourceFilter').value = '';
        document.querySelector('#sortFilter').value = 'updated_desc';
        loadCustomers(1);
    });

    document.querySelector('#pagination').addEventListener('click', event => {
        const button = event.target.closest('[data-page]');
        if (button) loadCustomers(Number(button.dataset.page));
    });

    document.querySelector('#createCustomerButton').addEventListener('click', openCreateModal);

    document.querySelector('#customerRows').addEventListener('click', event => {
        const button = event.target.closest('[data-action]');
        if (!button) return;

        if (button.dataset.action === 'view') {
            CustomerDetail.open(Number(button.dataset.id), button);
            return;
        }

        if (button.dataset.action === 'edit') {
            openEditModal(Number(button.dataset.id), button);
            return;
        }

        const name = button.closest('tr').querySelector('.customer-name').textContent;
        deleteTarget = { id: Number(button.dataset.id), name };
        document.querySelector('#deleteCustomerName').textContent = name;
        deleteModal.show();
    });

    // Form dùng chung cho cả Thêm mới và Chỉnh sửa khách hàng
    customerForm.addEventListener('submit', async event => {
        event.preventDefault();
        customerForm.classList.add('was-validated');
        if (!customerForm.checkValidity()) return;

        const isEditing = Boolean(document.querySelector('#customerId').value);
        formAlert.classList.add('d-none');
        App.setButtonLoading(saveButton, true, isEditing ? 'Đang cập nhật...' : 'Đang thêm...');

        try {
            const body = new FormData(customerForm);

            const result = await App.request(
                isEditing ? 'api/customers/update.php' : 'api/customers/create.php',
                { method: 'POST', body }
            );

            customerModal.hide();
            App.toast(result.message, 'success');
            await loadCustomers(isEditing ? currentPage : 1);
        } catch (error) {
            formAlert.textContent = error.message;
            formAlert.classList.remove('d-none');
            formAlert.focus();
        } finally {
            App.setButtonLoading(saveButton, false);
        }
    });

    // Xóa khách hàng bằng AJAX sau khi xác nhận trong Modal
    document.querySelector('#confirmDeleteButton').addEventListener('click', async event => {
        if (!deleteTarget) return;
        const button = event.currentTarget;
        App.setButtonLoading(button, true, 'Đang xóa...');

        try {
            const body = new FormData();
            body.append('id', deleteTarget.id);
            const result = await App.request('api/customers/delete.php', { method: 'POST', body });

            deleteModal.hide();
            App.toast(result.message, 'success');
            deleteTarget = null;
            await loadCustomers(currentPage);
        } catch (error) {
            App.toast(error.message, 'danger');
        } finally {
            App.setButtonLoading(button, false);
        }
    });

    loadCustomers();
});
