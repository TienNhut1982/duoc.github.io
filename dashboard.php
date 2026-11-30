<?php

require_once "auth.php";

$fullname = $_SESSION["fullname"];
$username = $_SESSION["username"];
$permit   = $_SESSION["permit"];

?>

<!DOCTYPE html>

<html lang="vi">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Dashboard</title>

<link
href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
rel="stylesheet">

</head>

<body>

<?php require_once "includes/layout_header.php"; ?>

<!-- MAIN -->

<div class="main">


    <!-- TOPBAR -->

    <div class="topbar">

        <div>

            <strong>Dashboard</strong>

        </div>


        <div>

            <i class="bi bi-person-circle"></i>

            <?= htmlspecialchars($fullname) ?>

            <span class="text-muted">

                (<?= htmlspecialchars($permit) ?>)

            </span>

        </div>

    </div>


    <!-- CONTENT -->

    <div class="content">

        <h3>

            Xin chào,

            <?= htmlspecialchars($fullname) ?>!

        </h3>

        <p class="text-muted">

            Chào mừng bạn đến với hệ thống quản lý dược Server.

        </p>


        <div class="row g-4 mt-2">


            <div class="col-md-3">

                <div class="card dashboard-card">

                    <div class="card-body">

                        <i class="bi bi-list-task fs-1 text-primary"></i>

                        <h5 class="mt-3">

                            Nhiệm vụ

                        </h5>

                        <p class="text-muted">

                            Quản lý nhiệm vụ

                        </p>

                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="card dashboard-card">

                    <div class="card-body">

                        <i class="bi bi-building fs-1 text-success"></i>

                        <h5 class="mt-3">

                            Đơn vị

                        </h5>

                        <p class="text-muted">

                            Quản lý đơn vị

                        </p>

                    </div>

                </div>

            </div>


            <div class="col-md-3">

                <div class="card dashboard-card">

                    <div class="card-body">

                        <i class="bi bi-bar-chart fs-1 text-warning"></i>

                        <h5 class="mt-3">

                            Báo cáo

                        </h5>

                        <p class="text-muted">

                            Báo cáo thống kê

                        </p>

                    </div>

                </div>

            </div>


            <?php if ($permit == "admin"): ?>

            <div class="col-md-3">

                <div class="card dashboard-card">

                    <div class="card-body">

                        <i class="bi bi-people fs-1 text-danger"></i>

                        <h5 class="mt-3">

                            Người dùng

                        </h5>

                        <p class="text-muted">

                            Quản lý tài khoản

                        </p>

                    </div>

                </div>

            </div>

            <?php endif; ?>


        </div>

    </div>

</div>

<script 
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>