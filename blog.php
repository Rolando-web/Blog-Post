<?php
// Database connection
require_once 'database.php';

// Create post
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

// Fetch posts
$posts = $pdo->query("SELECT * FROM posts ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
// Edit post
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Simple Blog System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-warning bg-opacity-10">
<div class="container container-center">
    <div class="form-section">
        <h2 class="text-center mb-4"><?= $edit ? 'Edit Post' : 'Create Post' ?></h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
            <div class="mb-3">
                <input type="text" class="form-control" name="title" placeholder="Title" required value="<?= htmlspecialchars($edit['title'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <textarea class="form-control" name="content" placeholder="What's on your mind?" required rows="5"><?= htmlspecialchars($edit['content'] ?? '') ?></textarea>
            </div>
            <?php if ($edit && $edit['image']): ?>
                <div class="mb-3 text-center">
                    <img src="/PDO/blogpost/uploads/<?= htmlspecialchars($edit['image']) ?>" class="img-fluid mb-2">
                    <br>
                    <a href="?delimg=<?= $edit['id'] ?>" class="btn btn-sm btn-outline-danger">Delete Image</a>
                </div>
            <?php endif; ?>
            <div class="mb-3">
                <input type="file" class="form-control" name="image" accept="image/*">
            </div>
            <div class="text-center">
                <button type="submit" name="<?= $edit ? 'update' : 'create' ?>" class="btn btn-primary btn-space"><?= $edit ? 'Update' : 'Post' ?></button>
                <?php if ($edit): ?>
                    <a href="blog.php" class="btn btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <h2 class="text-center mb-4">All Posts</h2>
    <?php foreach ($posts as $post): ?>
        <div class="post">
            <h4><?= htmlspecialchars($post['title']) ?></h4>
            <p><?= nl2br(htmlspecialchars($post['content'])) ?></p>
            <?php if ($post['image']): ?>
                <img src="/PDO/blogpost/uploads/<?= htmlspecialchars($post['image']) ?>" class="img-fluid mb-2">
            <?php endif; ?>
            <div class="mt-2 text-end">
                <a href="?edit=<?= $post['id'] ?>" class="btn btn-sm btn-outline-primary btn-space">Edit</a>
                <a href="?delete=<?= $post['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this post?')">Delete</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>