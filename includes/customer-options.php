<?php

declare(strict_types=1);

function customerTypeOptions(): array
{
    return [
        'lead' => 'Tiềm năng',
        'consulting' => 'Đang tư vấn',
        'high_interest' => 'Quan tâm cao',
        'appointment' => 'Đã hẹn',
        'registered' => 'Đã đăng ký',
        'no_demand' => 'Không có nhu cầu',
        'unreachable' => 'Không liên hệ được',
    ];
}

function customerSourceOptions(): array
{
    return [
        'Website' => 'Website',
        'Facebook' => 'Facebook',
        'Zalo' => 'Zalo',
        'Giới thiệu' => 'Giới thiệu',
        'Hotline' => 'Hotline',
        'Khác' => 'Khác',
    ];
}

function learningFormatOptions(): array
{
    return [
        'offline' => 'Học tại trung tâm (Offline)',
        'online' => 'Học trực tuyến (Online)',
        'hybrid' => 'Kết hợp linh hoạt (Hybrid)',
    ];
}

function customerStatusOptions(): array
{
    return [
        'active' => 'Đang hoạt động',
        'inactive' => 'Ngừng theo dõi',
    ];
}

function languageOptions(): array
{
    return [
        'Tiếng Anh' => 'Tiếng Anh (IELTS / TOEIC / Giao tiếp)',
        'Tiếng Nhật' => 'Tiếng Nhật (JLPT N5 - N2)',
        'Tiếng Hàn' => 'Tiếng Hàn (TOPIK I - II)',
        'Tiếng Trung' => 'Tiếng Trung (HSK 1 - 6)',
        'Khác' => 'Ngoại ngữ khác',
    ];
}

function isValidOption(string $value, array $options, bool $allowEmpty = false): bool
{
    return ($allowEmpty && $value === '') || array_key_exists($value, $options);
}
