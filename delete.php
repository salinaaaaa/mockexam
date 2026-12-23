<?php
// DELETE by POST, with browser confirm on index.php. Change ExamBooks and id as required.
// NEVER remove WHERE id=? or ALL records could be deleted.
require 'connect.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('POST only');}
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
if(!$id||$id<1){http_response_code(400);exit('Invalid ID');}
$stmt=$pdo->prepare('DELETE FROM ExamBooks WHERE id=?');$stmt->execute([$id]);
header('Location: index.php');exit;
