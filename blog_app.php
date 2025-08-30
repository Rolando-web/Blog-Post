<?php

require_once 'database.php';

if (isset($_POST['create'])) {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $image = isset($_FILES['image']) ? uploadImage($_FILES['image']) : null;
    $stmt = $pdo->prepare("INSERT INTO posts (title, content, image) VALUES (?, ?, ?)");
    $stmt->execute([$title, $content, $image]);
    $newId = $pdo->lastInsertId();
    header("Location: blog.php?edit=$newId");
    exit;
}

// Update post
if (isset($_POST['update'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $content = $_POST['content'];
    $image = null;
    if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
        // Delete old image
        $stmt = $pdo->prepare("SELECT image FROM posts WHERE id=?");
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();
        if ($old) @unlink(__DIR__ . '/uploads/' . $old);
        $image = uploadImage($_FILES['image']);
        $stmt = $pdo->prepare("UPDATE posts SET title=?, content=?, image=? WHERE id=?");
        $stmt->execute([$title, $content, $image, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE posts SET title=?, content=? WHERE id=?");
        $stmt->execute([$title, $content, $id]);
    }
    header("Location: blog.php");
    exit;
}

// Delete post
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT image FROM posts WHERE id=?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img) @unlink(__DIR__ . '/uploads/' . $img);
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id=?");
    $stmt->execute([$id]);
    header("Location: blog.php");
    exit;
}

// Delete only image
if (isset($_GET['delimg'])) {
    $id = $_GET['delimg'];
    $stmt = $pdo->prepare("SELECT image FROM posts WHERE id=?");
    $stmt->execute([$id]);
    $img = $stmt->fetchColumn();
    if ($img) @unlink(__DIR__ . '/uploads/' . $img);
    $stmt = $pdo->prepare("UPDATE posts SET image=NULL WHERE id=?");
    $stmt->execute([$id]);
    header("Location: blog.php?edit=$id");
    exit;
}
?>