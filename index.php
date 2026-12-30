<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

function out($data, $code=200) {
 http_response_code($code);
 echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
 exit;
}

// 仅供本地免费测试；正式部署前必须配置环境变量 API_KEY
$apiKey = getenv('API_KEY') ?: 'CHANGE_THIS_TEST_KEY';
$provided = $_SERVER['HTTP_X_API_KEY'] ?? '';
$action = $_GET['action'] ?? '';

try {
 $db = new PDO('sqlite:' . __DIR__ . '/orders.sqlite');
 $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
 $db->exec('CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, out_trade_no TEXT UNIQUE, amount INTEGER, channel TEXT, status TEXT, created_at TEXT)');
} catch (Throwable $e) {
 out(['code'=>500,'msg'=>'Database unavailable'],500);
}

if ($action === 'health') out(['code'=>0,'msg'=>'易支付测试API运行正常','mode'=>'mock']);
if (!hash_equals($apiKey, $provided) || $apiKey === 'CHANGE_THIS_TEST_KEY') out(['code'=>401,'msg'=>'API key not configured or invalid'],401);

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
 $body = json_decode(file_get_contents('php://input'), true) ?: [];
 $amount = $body['amount'] ?? 0;
 $channel = $body['channel'] ?? 'mock';
 if (!is_numeric($amount) || $amount <= 0 || $amount > 100000) out(['code'=>400,'msg'=>'Invalid amount'],400);
 if ($channel !== 'mock') out(['code'=>400,'msg'=>'Only mock channel is enabled'],400);
 $trade = 'EP'.date('YmdHis').bin2hex(random_bytes(4));
 $stmt = $db->prepare('INSERT INTO orders(out_trade_no,amount,channel,status,created_at) VALUES(?,?,?,?,?)');
 $stmt->execute([$trade, (int)round($amount*100), $channel, 'pending', date('c')]);
 out(['code'=>0,'msg'=>'测试订单创建成功；尚未发生真实支付','data'=>['out_trade_no'=>$trade,'amount'=>number_format($amount,2,'.',''),'channel'=>'mock','status'=>'pending']]);
}

if ($action === 'query') {
 $trade = $_GET['out_trade_no'] ?? '';
 $stmt = $db->prepare('SELECT out_trade_no,amount,channel,status,created_at FROM orders WHERE out_trade_no=?');
 $stmt->execute([$trade]);
 $order = $stmt->fetch(PDO::FETCH_ASSOC);
 if (!$order) out(['code'=>404,'msg'=>'Order not found'],404);
 $order['amount'] = number_format($order['amount']/100,2,'.','');
 out(['code'=>0,'data'=>$order]);
}

out(['code'=>400,'msg'=>'Unknown action. Use health, create or query'],400);
