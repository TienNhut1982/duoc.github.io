<?php

require_once "auth.php";
require_once "config/database.php";

/* Chỉ admin được cập nhật thông tin đơn vị */
if (($_SESSION["permit"] ?? "") !== "admin") {
    header("Location: dashboard.php");
    exit;
}

$pageTitle = "Thông tin đơn vị";

$fullname = $_SESSION["fullname"];
$username = $_SESSION["username"];
$permit   = $_SESSION["permit"];

$message = "";
$error = "";

/* =========================
   LƯU THÔNG TIN
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $donvi     = trim($_POST["donvi"] ?? "");
    $diachi    = trim($_POST["diachi"] ?? "");
    $dienthoai = trim($_POST["dienthoai"] ?? "");
    $masothue  = trim($_POST["masothue"] ?? "");

    if ($donvi === "") {

        $error = "Vui lòng nhập tên đơn vị.";

    } else {

        try {

            /* Kiểm tra đã có dữ liệu chưa */
            $stmt = $pdo->query("SELECT COUNT(*) FROM tbdonvi");
            $count = $stmt->fetchColumn();

            if ($count > 0) {

                /* Cập nhật bản ghi đầu tiên */
                $sql = "
                    UPDATE tbdonvi
                    SET
                        donvi = ?,
                        diachi = ?,
                        dienthoai = ?,
                        masothue = ?
                    LIMIT 1
                ";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $donvi,
                    $diachi,
                    $dienthoai,
                    $masothue
                ]);

            } else {

                /* Nếu chưa có dữ liệu thì thêm mới */
                $sql = "
                    INSERT INTO tbdonvi
                    (
                        donvi,
                        diachi,
                        dienthoai,
                        masothue
                    )
                    VALUES (?, ?, ?, ?)
                ";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    $donvi,
                    $diachi,
                    $dienthoai,
                    $masothue
                ]);
            }

            $message = "Đã lưu thông tin đơn vị thành công.";

        } catch (PDOException $e) {

            $error = "Lỗi lưu dữ liệu: " . $e->getMessage();
        }
    }
}


/* =========================
   LẤY THÔNG TIN ĐƠN VỊ
========================= */

$stmt = $pdo->query("
    SELECT
        donvi,
        diachi,
        dienthoai,
        masothue
    FROM tbdonvi
    LIMIT 1
");

$donviData = $stmt->fetch();

if (!$donviData) {

    $donviData = [
        "donvi"     => "",
        "diachi"    => "",
        "dienthoai" => "",
        "masothue"  => ""
    ];
}

?>

<!DOCTYPE html>

<html lang="vi">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Quản lý người dùng</title>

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

        <!-- TIÊU ĐỀ -->

        <div class="mb-4">

            <h3 class="mb-1">

                <i class="bi bi-building"></i>

                Thông tin đơn vị

            </h3>

            <p class="text-muted mb-0">

                Quản lý thông tin của đơn vị

            </p>

        </div>

        <!-- THÔNG BÁO -->

        <?php if ($message): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <i class="bi bi-check-circle"></i>

            <?= htmlspecialchars($message) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

        <?php endif; ?>


        <?php if ($error): ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <i class="bi bi-exclamation-triangle"></i>

            <?= htmlspecialchars($error) ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

        <?php endif; ?>

        <!-- FORM -->

        <div class="card shadow-sm border-0">

            <div class="card-header bg-white">

                <strong>

                    <i class="bi bi-building"></i>

                    Thông tin đơn vị

                </strong>

            </div>


            <div class="card-body">

                <form method="POST">

                    <div class="row g-3">

                        <!-- ĐƠN VỊ -->

                        <div class="col-md-12">

                            <label class="form-label">

                                Tên đơn vị
                                <span class="text-danger">*</span>

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-building"></i>

                                </span>

                                <input
                                    type="text"
                                    name="donvi"
                                    class="form-control"
                                    value="<?= htmlspecialchars($donviData["donvi"]) ?>"
                                    placeholder="Nhập tên đơn vị"
                                    required>

                            </div>

                        </div>


                        <!-- ĐỊA CHỈ -->

                        <div class="col-md-12">

                            <label class="form-label">

                                Địa chỉ

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-geo-alt"></i>

                                </span>

                                <input
                                    type="text"
                                    name="diachi"
                                    class="form-control"
                                    value="<?= htmlspecialchars($donviData["diachi"]) ?>"
                                    placeholder="Nhập địa chỉ">

                            </div>

                        </div>


                        <!-- ĐIỆN THOẠI -->

                        <div class="col-md-6">

                            <label class="form-label">

                                Điện thoại

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-telephone"></i>

                                </span>

                                <input
                                    type="text"
                                    name="dienthoai"
                                    class="form-control"
                                    value="<?= htmlspecialchars($donviData["dienthoai"]) ?>"
                                    placeholder="Nhập số điện thoại">

                            </div>

                        </div>


                        <!-- MÃ SỐ THUẾ -->

                        <div class="col-md-6">

                            <label class="form-label">

                                Mã số thuế

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-receipt"></i>

                                </span>

                                <input
                                    type="text"
                                    name="masothue"
                                    class="form-control"
                                    value="<?= htmlspecialchars($donviData["masothue"]) ?>"
                                    placeholder="Nhập mã số thuế">

                            </div>

                        </div>

                    </div>


                    <!-- BUTTON -->

                    <div class="mt-4">

                        <button
                            type="submit"
                            class="btn btn-primary">

                            <i class="bi bi-save"></i>

                            Lưu thông tin

                        </button>

                        <a
                            href="dashboard.php"
                            class="btn btn-secondary">

                            <i class="bi bi-arrow-left"></i>

                            Quay lại

                        </a>

                    </div>

                </form>

            </div>

        </div>

    </div>

</div>

<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

</body>

</html>