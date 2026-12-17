'use strict';

const CustomerDetail = {
    config: {},
    modal: null,

    init(config) {
        this.config = config;
        this.modal = bootstrap.Modal.getOrCreateInstance(document.querySelector('#customerDetailModal'));
    },

    formatDateTime(value) {
        if (!value) return 'Chưa có';
        const date = new Date(value.replace(' ', 'T'));
        return Number.isNaN(date.getTime()) ? 'Chưa có' : new Intl.DateTimeFormat('vi-VN', {
            hour: '2-digit', minute: '2-digit', day: '2-digit', month: '2-digit', year: 'numeric'
        }).format(date);
    },

    renderList(items, emptyMessage, renderItem) {
        if (!items.length) {
            return `<p class="text-secondary small mb-0">${App.escape(emptyMessage)}</p>`;
        }
        return `<div class="detail-list">${items.map(renderItem).join('')}</div>`;
    },

    async open(id, trigger) {
        const body = document.querySelector('#customerDetailBody');
        trigger.disabled = true;
        body.innerHTML = '<div class="text-center py-5 text-secondary"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Đang tải hồ sơ...</div>';
        this.modal.show();

        try {
            const result = await App.request(`api/customers/detail.php?id=${id}`);
            this.render(result.data);
        } catch (error) {
            body.innerHTML = `<div class="alert alert-danger mb-0">${App.escape(error.message)}</div>`;
        } finally {
            trigger.disabled = false;
        }
    },

    render(data) {
        const { customer, interactions, followups, activities } = data;
        const typeLabels = this.config.types || {};
        const formats = this.config.formats || {};
        const statuses = this.config.statuses || {};

        document.querySelector('#customerDetailTitle').textContent = customer.full_name;
        document.querySelector('#customerDetailSubtitle').textContent = `${customer.customer_code} · ${customer.phone_number}`;

        const info = [
            ['Email', customer.email || 'Chưa có'],
            ['Nghề nghiệp', customer.occupation || 'Chưa có'],
            ['Ngoại ngữ', customer.language_interest || 'Chưa có'],
            ['Mục tiêu', customer.learning_goal || 'Chưa có'],
            ['Trình độ', customer.current_level || 'Chưa có'],
            ['Lịch mong muốn', customer.preferred_schedule || 'Chưa có'],
            ['Hình thức', formats[customer.learning_format] || 'Chưa xác định'],
            ['Nguồn', customer.source || 'Chưa có'],
            ['Trạng thái tư vấn', typeLabels[customer.customer_type] || customer.customer_type],
            ['Trạng thái hồ sơ', statuses[customer.status] || customer.status],
            ['Người phụ trách', customer.admin_name || 'Chưa phân công'],
            ['Cập nhật gần nhất', this.formatDateTime(customer.updated_at)]
        ];

        document.querySelector('#customerDetailBody').innerHTML = `
            <section class="detail-section">
                <h4 class="detail-section-title">Thông tin hồ sơ</h4>
                <div class="row g-3">
                    ${info.map(([label, value]) => `
                        <div class="col-sm-6 col-lg-4">
                            <div class="detail-field">
                                <span>${App.escape(label)}</span>
                                <strong>${App.escape(value)}</strong>
                            </div>
                        </div>
                    `).join('')}
                    <div class="col-12">
                        <div class="detail-field">
                            <span>Ghi chú</span>
                            <strong>${App.escape(customer.note || 'Chưa có ghi chú')}</strong>
                        </div>
                    </div>
                </div>
            </section>

            <div class="row g-4 mt-1">
                <div class="col-lg-4">
                    <section class="detail-section h-100">
                        <h4 class="detail-section-title">Timeline hoạt động</h4>
                        ${this.renderList(activities, 'Chưa có hoạt động được ghi nhận.', activity => `
                            <article class="detail-list-item">
                                <strong>${App.escape(activity.title)}</strong>
                                <p>${App.escape(activity.description || '')}</p>
                                <time>${App.escape(this.formatDateTime(activity.created_at))}</time>
                            </article>
                        `)}
                    </section>
                </div>
                <div class="col-lg-4">
                    <section class="detail-section h-100">
                        <h4 class="detail-section-title">Lịch sử tư vấn</h4>
                        ${this.renderList(interactions, 'Chưa có lần tư vấn nào.', interaction => `
                            <article class="detail-list-item">
                                <strong>${App.escape(interaction.content)}</strong>
                                <p>${App.escape(interaction.result || 'Chưa có kết quả')}</p>
                                <time>${App.escape(this.formatDateTime(interaction.contact_date))} · ${App.escape(interaction.channel)}</time>
                            </article>
                        `)}
                    </section>
                </div>
                <div class="col-lg-4">
                    <section class="detail-section h-100">
                        <h4 class="detail-section-title">Lịch chăm sóc</h4>
                        ${this.renderList(followups, 'Chưa có lịch chăm sóc.', followup => `
                            <article class="detail-list-item">
                                <strong>${App.escape(followup.content)}</strong>
                                <p>Trạng thái: ${App.escape(followup.status)}</p>
                                <time>${App.escape(this.formatDateTime(followup.followup_date))}</time>
                            </article>
                        `)}
                    </section>
                </div>
            </div>
        `;
    }
};
