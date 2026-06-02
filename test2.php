<?php
require 'db.php';
$res = $conn->query('DESCRIBE attendance');
if (!$res) die($conn->error);
print_r($res->fetch_all(MYSQLI_ASSOC));
