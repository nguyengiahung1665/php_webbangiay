<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=sneakershop_qa','root','');
$rows=$pdo->query('SELECT id, failed_at, exception FROM failed_jobs ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as &$row) {
    $exception=$row['exception'];
    $row['category']=str_contains($exception,'cURL error 7')?'Reverb connection refused':(str_contains($exception,'Pusher')?'Broadcast transport failure':'Other worker failure');
    unset($row['exception']);
}
echo json_encode($rows,JSON_PRETTY_PRINT);
