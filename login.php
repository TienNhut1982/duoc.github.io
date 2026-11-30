<?php

session_start();

require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username == "" || $password == "") {

        $error = "Vui lòng nhập tên đăng nhập và mật khẩu.";

    } else {

        $sql = "SELECT *
                FROM users
                WHERE username = ?
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username]);

        $user = $stmt->fetch();

        if($user && (trim(md5($password)) == trim($user["password"]))) {

            session_regenerate_id(true);

            $_SESSION["logged_in"] = true;
            $_SESSION["username"]  = $user["username"];
            $_SESSION["fullname"]   = $user["fullname"];
            $_SESSION["permit"]    = $user["permit"];

            header("Location: dashboard.php");
            exit;

        } else {

            $error = "Tên đăng nhập hoặc mật khẩu không đúng.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Đăng nhập</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet">

</head>

<body class="bg-light">

<div class="container">

    <div class="row justify-content-center">

        <div class="col-md-4">

            <div class="card shadow"
                 style="margin-top:100px">

                <div class="card-header bg-primary text-white text-center">

                    <h4 class="mb-0">
                        <i class="bi bi-person-lock"></i>
                        ĐĂNG NHẬP
                    </h4>

                </div>

                <div class="card-body">

                    <?php if ($error != ""): ?>

                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error) ?>
                        </div>

                    <?php endif; ?>

                    <form method="POST">

                        <div class="mb-3">

                            <label class="form-label">
                                Tên đăng nhập
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-person"></i>
                                </span>

                                <input
                                    type="text"
                                    name="username"
                                    class="form-control"
                                    required
                                    autofocus>

                            </div>

                        </div>


                        <div class="mb-3">

                            <label class="form-label">
                                Mật khẩu
                            </label>

                            <div class="input-group">

                                <span class="input-group-text">
                                    <i class="bi bi-key"></i>
                                </span>

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    required>

                            </div>

                        </div>


                        <button
                            type="submit"
                            class="btn btn-primary w-100">

                            <i class="bi bi-box-arrow-in-right"></i>

                            Đăng nhập

                        </button>

                    </form>

                </div>

                <div class="card-footer text-center text-muted">

                    Hệ thống quản lý dược Server

                </div>

            </div>

        </div>

    </div>

</div>

</body>

</html>