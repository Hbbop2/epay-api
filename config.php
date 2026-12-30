<?php
declare(strict_types=1);

// 易支付 API 基础配置
return [
    'app_name' => 'Epay API',
    'version' => '1.0.0',
    'timezone' => 'Asia/Taipei',

    // 测试模式：不进行真实收款
    'mode' => 'mock',

    // 默认仅开放模拟支付
    'channels' => [
        'mock' => true,
        'alipay' => false,
        'wechat' => false,
        'qqpay' => false,
        'bank' => false,
    ],

    // 正式环境密钥必须通过服务器环境变量配置
    'api_key' => getenv('API_KEY') ?: '',

    'currency' => 'CNY',
];