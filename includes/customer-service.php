<?php

declare(strict_types=1);

/**
 * Đọc và kiểm tra dữ liệu khách hàng từ request.
 * $publicForm = true áp dụng quy tắc của form đăng ký công khai.
 */
function readCustomerInput(array $data, bool $publicForm = false): array
{
    $customer = [
        'full_name' => clean($data['full_name'] ?? ''),
        'phone_number' => preg_replace('/\s+/', '', clean($data['phone_number'] ?? '')),
        'email' => clean($data['email'] ?? ''),
        'occupation' => clean($data['occupation'] ?? ''),
        'language_interest' => clean($data['language_interest'] ?? ($publicForm ? 'Tiếng Anh' : '')),
        'learning_goal' => clean($data['learning_goal'] ?? ''),
        'current_level' => clean($data['current_level'] ?? ''),
        'preferred_schedule' => clean($data['preferred_schedule'] ?? ''),
        'learning_format' => clean($data['learning_format'] ?? ''),
        'source' => $publicForm ? 'Website' : clean($data['source'] ?? 'Website'),
        'customer_type' => $publicForm ? 'lead' : clean($data['customer_type'] ?? 'lead'),
        'status' => $publicForm ? 'active' : clean($data['status'] ?? 'active'),
        'note' => clean($data['note'] ?? ''),
    ];

    $missingRequired = $customer['full_name'] === ''
        || $customer['phone_number'] === ''
        || $customer['language_interest'] === ''
        || ($publicForm && $customer['learning_goal'] === '');

    if ($missingRequired) {
        $message = $publicForm
            ? 'Vui lòng nhập đầy đủ họ tên, số điện thoại, ngoại ngữ và mục tiêu học tập.'
            : 'Vui lòng nhập đầy đủ các trường bắt buộc.';
        jsonResponse(false, $message, null, 422);
    }

    if (!preg_match('/^(?:\+84|0)[0-9]{8,10}$/', $customer['phone_number'])) {
        jsonResponse(false, 'Số điện thoại không hợp lệ.', null, 422);
    }
    if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse(false, 'Email không hợp lệ.', null, 422);
    }
    if (!isValidOption($customer['learning_format'], learningFormatOptions(), true)) {
        jsonResponse(false, 'Hình thức học không hợp lệ.', null, 422);
    }
    if (!isValidOption($customer['source'], customerSourceOptions())) {
        jsonResponse(false, 'Nguồn khách hàng không hợp lệ.', null, 422);
    }
    if (!isValidOption($customer['customer_type'], customerTypeOptions())) {
        jsonResponse(false, 'Trạng thái tư vấn không hợp lệ.', null, 422);
    }
    if (!isValidOption($customer['status'], customerStatusOptions())) {
        jsonResponse(false, 'Trạng thái hồ sơ không hợp lệ.', null, 422);
    }

    validateMaxLengths([
        ['Họ tên', $customer['full_name'], 100],
        ['Email', $customer['email'], 120],
        ['Nghề nghiệp', $customer['occupation'], 100],
        ['Ngoại ngữ quan tâm', $customer['language_interest'], 50],
        ['Mục tiêu học tập', $customer['learning_goal'], 100],
        ['Trình độ hiện tại', $customer['current_level'], 50],
        ['Lịch học mong muốn', $customer['preferred_schedule'], 100],
    ]);

    return $customer;
}

/** Kiểm tra số điện thoại hoặc email đã thuộc về hồ sơ khác hay chưa. */
function ensureCustomerUnique(PDO $pdo, array $customer, ?int $ignoreId = null, ?string $duplicateMessage = null): void
{
    $conditions = ['phone_number = :phone'];
    $params = ['phone' => $customer['phone_number']];

    if ($customer['email'] !== '') {
        $conditions[] = 'email = :email';
        $params['email'] = $customer['email'];
    }

    $sql = 'SELECT id FROM customers WHERE (' . implode(' OR ', $conditions) . ')';
    if ($ignoreId !== null) {
        $sql .= ' AND id <> :ignore_id';
        $params['ignore_id'] = $ignoreId;
    }
    $sql .= ' LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    if ($statement->fetch()) {
        $message = $duplicateMessage ?? ($ignoreId === null
            ? 'Số điện thoại hoặc email đã tồn tại.'
            : 'Số điện thoại hoặc email đã thuộc về khách hàng khác.');
        jsonResponse(false, $message, null, 409);
    }
}

/** Chuyển dữ liệu rỗng thành NULL trước khi lưu MySQL. */
function customerSqlParams(array $customer): array
{
    return [
        'full_name' => $customer['full_name'],
        'phone' => $customer['phone_number'],
        'email' => $customer['email'] ?: null,
        'occupation' => $customer['occupation'] ?: null,
        'language' => $customer['language_interest'],
        'goal' => $customer['learning_goal'] ?: null,
        'level' => $customer['current_level'] ?: null,
        'schedule' => $customer['preferred_schedule'] ?: null,
        'format' => $customer['learning_format'] ?: null,
        'source' => $customer['source'],
        'type' => $customer['customer_type'],
        'status' => $customer['status'],
        'note' => $customer['note'] ?: null,
    ];
}
