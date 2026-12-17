<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/customer-service.php';
require_once __DIR__ . '/../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Phương thức không được hỗ trợ.', null, 405);
}

$customer = readCustomerInput(requestData(), true);

try {
    $pdo = db();

    ensureCustomerUnique(
        $pdo,
        $customer,
        null,
        'Số điện thoại hoặc email này đã gửi yêu cầu. Trung tâm sẽ sớm liên hệ với bạn.'
    );

    $admin = defaultAdmin($pdo);

    // Thêm khách hàng mới với trạng thái mặc định là 'lead' (Tiềm năng)
    $customerCode = generateCustomerCode($pdo);
    $statement = $pdo->prepare(
        'INSERT INTO customers
            (customer_code, assigned_staff_id, full_name, phone_number, email, occupation,
             language_interest, learning_goal, current_level, preferred_schedule, learning_format,
             source, customer_type, status, note, created_by)
         VALUES
            (:code, :assigned_admin, :full_name, :phone, :email, :occupation,
             :language, :goal, :level, :schedule, :format,
             :source, :type, :status, :note, :created_by)'
    );
    $statement->execute(array_merge(customerSqlParams($customer), [
        'code'          => $customerCode,
        'assigned_admin'=> (int) $admin['id'],
        'created_by'    => (int) $admin['id'],
    ]));

    $newCustomerId = (int) $pdo->lastInsertId();
    logActivity(
        $pdo,
        $newCustomerId,
        null,
        'created',
        'Tiếp nhận yêu cầu trực tuyến',
        "Khách hàng đăng ký qua website với mục tiêu: {$customer['learning_goal']} (Ngoại ngữ: {$customer['language_interest']})"
    );

    jsonResponse(true, 'Gửi yêu cầu thành công. Trung tâm sẽ liên hệ với bạn trong thời gian sớm nhất.', [
        'customer_code' => $customerCode,
    ], 201);
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    jsonResponse(false, 'Không thể gửi yêu cầu lúc này. Vui lòng thử lại sau.', null, 500);
}
