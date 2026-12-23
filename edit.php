<?php
// UPDATE: load record by id, show pre-filled form, validate POST, save one row.
// CHANGE: ExamBooks, id and all column names in SELECT/UPDATE, PHP and HTML.
require 'connect.php';
function h($v){
    return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
}
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$id||$id<1){
    http_response_code(400);
    exit('Invalid ID');
}
$get=$pdo->prepare('SELECT * FROM ExamBooks WHERE id=?');
$get->execute([$id]);
$row=$get->fetch();
if(!$row){
    http_response_code(404);
    exit('Record not found');
}
$choices=['Science','Arts','Sports'];
$error='';
$title=$row['title'];
$author=$row['author'];
$category=$row['category'];
$price=$row['price'];
if($_SERVER['REQUEST_METHOD']==='POST') {
    $title=trim($_POST['title']??'');
    $author=trim($_POST['author']??'');
    $category=$_POST['category']??'';
    $price=trim($_POST['price']??'');
    if($title===''||$author===''||!in_array($category,$choices,true)||!is_numeric($price)||(float)$price<0) $error='Enter valid details.';
    else {
        // NEVER remove WHERE id = ?; this saves ONLY ONE row.
        $stmt=$pdo->prepare('UPDATE ExamBooks SET title=?, author=?, category=?, price=? WHERE id=?');
        $stmt->execute([$title,$author,$category,$price,$id]);
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Edit</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main>
<h1>Edit Book</h1><?php if($error): ?><p class="error"><?= h($error) ?></p><?php
endif;
?>
<form method="post" class="entry">
<label>Title <input name="title" required value="<?= h($title) ?>">
</label>
<label>Author <input name="author" required value="<?= h($author) ?>">
</label>
<label>Category <select name="category" required><?php foreach($choices as $c): ?><option value="<?= h($c) ?>" <?= $category===$c?'selected':'' ?>><?= h($c) ?></option><?php
endforeach;
?></select>
</label>
<label>Price <input type="number" name="price" min="0" step="0.01" required value="<?= h($price) ?>">
</label>
<button>Update</button>
</form>
<p>
<a href="index.php">Cancel</a>
</p>
</main>
</body>
</html>
