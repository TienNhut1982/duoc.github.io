<?php

require_once "config/database.php";

    $username = trim("admin");
    $password = trim("123456");
    $fullname = trim("Nguyễn Văn A");
    $permit   = trim("admin");

    $md5password = md5($password);

    $sql = "INSERT INTO users
            (username, password, fullname, permit)
            VALUES (?, ?, ?, ?)";

    $stmt = $pdo->prepare($sql);

    try {

        $stmt->execute([
            $username,
            $md5password,
            $fullname,
            $permit
        ]);

        echo "Thêm người dùng thành công!";

    } catch (PDOException $e) {

        echo "Lỗi: " . $e->getMessage();

    }
?>