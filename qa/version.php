<?php
require __DIR__.'/../vendor/autoload.php';
$pdo = new PDO('mysql:host=127.0.0.1;port=3307;dbname=sneakershop_qa','root','');
echo json_encode(['php'=>PHP_VERSION,'laravel'=>Composer\InstalledVersions::getPrettyVersion('laravel/framework'),'mysql'=>$pdo->query('SELECT VERSION()')->fetchColumn(),'mysql_database'=>$pdo->query('SELECT DATABASE()')->fetchColumn(),'mysql_data_directory'=>$pdo->query('SELECT @@datadir')->fetchColumn()]);
