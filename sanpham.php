<?php

require_once "auth.php";
require_once "config/database.php";

$pageTitle = "Sản phẩm";

$fullname = $_SESSION["fullname"];
$username = $_SESSION["username"];
$permit   = $_SESSION["permit"];

$message = "";
$error = "";


/* =====================================================
   XÓA SẢN PHẨM
===================================================== */

if (isset($_GET["delete"])) {

    $masp = trim($_GET["delete"]);

    if ($masp !== "") {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM tbsanpham
                WHERE masp = ?
            ");

            $stmt->execute([$masp]);

            $message = "Đã xóa sản phẩm thành công.";

        } catch (PDOException $e) {

            $error = "Không thể xóa sản phẩm: " . $e->getMessage();

        }
    }
}


/* =====================================================
   THÊM / SỬA
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    $tenphanloai = trim($_POST["tenphanloai"] ?? "");
    $masp        = trim($_POST["masp"] ?? "");
    $tensp       = trim($_POST["tensp"] ?? "");
    $dvt         = trim($_POST["dvt"] ?? "");
    $gianhap     = $_POST["gianhap"] ?? 0;
    $giaban      = $_POST["giaban"] ?? 0;
    $giasi       = $_POST["giasi"] ?? 0;


    /* =========================
       KIỂM TRA
    ========================= */

    if ($tenphanloai === "") {

        $error = "Vui lòng chọn nhóm sản phẩm.";

    } elseif ($masp === "") {

        $error = "Vui lòng nhập mã sản phẩm.";

    } elseif ($tensp === "") {

        $error = "Vui lòng nhập tên sản phẩm.";

    } elseif ($dvt === "") {

        $error = "Vui lòng chọn đơn vị tính.";

    } else {

        try {

            /* =================================================
               THÊM
            ================================================= */

            if ($action === "add") {

                /* Kiểm tra mã sản phẩm trùng */

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM tbsanpham
                    WHERE masp = ?
                ");

                $stmt->execute([$masp]);

                if ($stmt->fetchColumn() > 0) {

                    $error = "Mã sản phẩm đã tồn tại.";

                } else {

                    $stmt = $pdo->prepare("
                        INSERT INTO tbsanpham
                        (
                            tenphanloai,
                            masp,
                            tensp,
                            dvt,
                            gianhap,
                            giaban,
                            giasi
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $tenphanloai,
                        $masp,
                        $tensp,
                        $dvt,
                        $gianhap,
                        $giaban,
                        $giasi
                    ]);

                    $message = "Đã thêm sản phẩm thành công.";
                }
            }


            /* =================================================
               SỬA
            ================================================= */

            elseif ($action === "edit") {

                $old_masp = trim($_POST["old_masp"] ?? "");

                if ($old_masp === "") {

                    $error = "Không xác định được sản phẩm cần sửa.";

                } else {

                    /* Kiểm tra mã mới có bị trùng */

                    $stmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM tbsanpham
                        WHERE masp = ?
                        AND masp <> ?
                    ");

                    $stmt->execute([
                        $masp,
                        $old_masp
                    ]);

                    if ($stmt->fetchColumn() > 0) {

                        $error = "Mã sản phẩm đã tồn tại.";

                    } else {

                        $stmt = $pdo->prepare("
                            UPDATE tbsanpham
                            SET
                                tenphanloai = ?,
                                masp = ?,
                                tensp = ?,
                                dvt = ?,
                                gianhap = ?,
                                giaban = ?,
                                giasi = ?
                            WHERE masp = ?
                        ");

                        $stmt->execute([
                            $tenphanloai,
                            $masp,
                            $tensp,
                            $dvt,
                            $gianhap,
                            $giaban,
                            $giasi,
                            $old_masp
                        ]);

                        $message = "Đã cập nhật sản phẩm thành công.";
                    }
                }
            }

        } catch (PDOException $e) {

            $error = "Lỗi cơ sở dữ liệu: " . $e->getMessage();

        }
    }
}


/* =====================================================
   LẤY DANH SÁCH NHÓM SẢN PHẨM
===================================================== */

$stmt = $pdo->query("
    SELECT tenphanloai
    FROM tbphanloai
    ORDER BY tenphanloai
");

$phanloaiList = $stmt->fetchAll();


/* =====================================================
   LẤY DANH SÁCH ĐƠN VỊ TÍNH
===================================================== */

$stmt = $pdo->query("
    SELECT dvt
    FROM tbdvt
    ORDER BY dvt
");

$dvtList = $stmt->fetchAll();


/* =====================================================
   TÌM KIẾM SẢN PHẨM
===================================================== */

$q = trim($_GET["q"] ?? "");


if ($q !== "") {

    $stmt = $pdo->prepare("
        SELECT
            tenphanloai,
            masp,
            tensp,
            dvt,
            gianhap,
            giaban,
            giasi
        FROM tbsanpham
        WHERE
            masp LIKE ?
            OR tensp LIKE ?
            OR tenphanloai LIKE ?
        ORDER BY tensp
    ");

    $keyword = "%" . $q . "%";

    $stmt->execute([
        $keyword,
        $keyword,
        $keyword
    ]);

} else {

    $stmt = $pdo->query("
        SELECT
            tenphanloai,
            masp,
            tensp,
            dvt,
            gianhap,
            giaban,
            giasi
        FROM tbsanpham
        ORDER BY tensp
    ");
}


$list = $stmt->fetchAll();


/* =====================================================
   LAYOUT
===================================================== */

require_once "includes/layout_header.php";

?>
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

    <!-- =================================================
         TIÊU ĐỀ
    ================================================= -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h3 class="mb-1">

                <i class="bi bi-capsule-pill"></i>

                Sản phẩm

            </h3>

            <p class="text-muted mb-0">

                Quản lý danh mục sản phẩm

            </p>

        </div>

    </div>


    <!-- =================================================
         THÔNG BÁO
    ================================================= -->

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


    <div class="row g-4">


        <!-- =================================================
             FORM THÊM SẢN PHẨM
        ================================================= -->

        <div class="col-md-4">

            <div class="card shadow-sm border-0">

                <div class="card-header bg-white">

                    <strong>

                        <i class="bi bi-plus-circle"></i>

                        Thêm sản phẩm

                    </strong>

                </div>


                <div class="card-body">

                    <form method="POST">

                        <input
                            type="hidden"
                            name="action"
                            value="add">


                        <!-- NHÓM SẢN PHẨM -->

                        <div class="mb-3">

                            <label class="form-label">

                                Nhóm sản phẩm

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                name="tenphanloai"
                                class="form-select"
                                required>

                                <option value="">
                                    -- Chọn nhóm sản phẩm --
                                </option>

                                <?php foreach ($phanloaiList as $row): ?>

                                    <option
                                        value="<?= htmlspecialchars($row["tenphanloai"]) ?>">

                                        <?= htmlspecialchars($row["tenphanloai"]) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- MÃ SẢN PHẨM -->

                        <div class="mb-3">

                            <label class="form-label">

                                Mã sản phẩm

                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="masp"
                                class="form-control"
                                placeholder="Nhập mã sản phẩm"
                                required>

                        </div>


                        <!-- TÊN SẢN PHẨM -->

                        <div class="mb-3">

                            <label class="form-label">

                                Tên sản phẩm

                                <span class="text-danger">*</span>

                            </label>

                            <input
                                type="text"
                                name="tensp"
                                class="form-control"
                                placeholder="Nhập tên sản phẩm"
                                required>

                        </div>


                        <!-- ĐƠN VỊ TÍNH -->

                        <div class="mb-3">

                            <label class="form-label">

                                Đơn vị tính

                                <span class="text-danger">*</span>

                            </label>

                            <select
                                name="dvt"
                                class="form-select"
                                required>

                                <option value="">
                                    -- Chọn đơn vị tính --
                                </option>

                                <?php foreach ($dvtList as $row): ?>

                                    <option
                                        value="<?= htmlspecialchars($row["dvt"]) ?>">

                                        <?= htmlspecialchars($row["dvt"]) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- GIÁ NHẬP -->

                        <div class="mb-3">

                            <label class="form-label">

                                Giá nhập

                            </label>

                            <div class="input-group">

                                <input
                                    type="number"
                                    name="gianhap"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    value="0">

                                <span class="input-group-text">
                                    VNĐ
                                </span>

                            </div>

                        </div>


                        <!-- GIÁ BÁN -->

                        <div class="mb-3">

                            <label class="form-label">

                                Giá bán

                            </label>

                            <div class="input-group">

                                <input
                                    type="number"
                                    name="giaban"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    value="0">

                                <span class="input-group-text">
                                    VNĐ
                                </span>

                            </div>

                        </div>


                        <!-- GIÁ SỈ -->

                        <div class="mb-3">

                            <label class="form-label">

                                Giá sỉ

                            </label>

                            <div class="input-group">

                                <input
                                    type="number"
                                    name="giasi"
                                    class="form-control"
                                    min="0"
                                    step="0.01"
                                    value="0">

                                <span class="input-group-text">
                                    VNĐ
                                </span>

                            </div>

                        </div>


                        <button
                            type="submit"
                            class="btn btn-primary">

                            <i class="bi bi-save"></i>

                            Thêm sản phẩm

                        </button>

                    </form>

                </div>

            </div>

        </div>


        <!-- =================================================
             DANH SÁCH SẢN PHẨM
        ================================================= -->

        <div class="col-md-8">

            <div class="card shadow-sm border-0">

                <div class="card-header bg-white">

                    <div class="d-flex justify-content-between align-items-center">

                        <strong>

                            <i class="bi bi-list-ul"></i>

                            Danh sách sản phẩm

                        </strong>


                        <form
                            method="GET"
                            class="d-flex"
                            style="width:320px;">

                            <input
                                type="text"
                                name="q"
                                class="form-control"
                                value="<?= htmlspecialchars($q) ?>"
                                placeholder="Tìm mã sản phẩm...">

                            <button
                                type="submit"
                                class="btn btn-primary ms-2">

                                <i class="bi bi-search"></i>

                            </button>

                        </form>

                    </div>

                </div>


                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle mb-0">

                            <thead class="table-light">

                                <tr>

                                    <th
                                        width="50"
                                        class="text-center">

                                        STT

                                    </th>

                                    <th>
                                        Mã SP
                                    </th>

                                    <th>
                                        Tên sản phẩm
                                    </th>

                                    <th>
                                        Nhóm
                                    </th>

                                    <th>
                                        ĐVT
                                    </th>

                                    <th class="text-end">
                                        Giá nhập
                                    </th>

                                    <th class="text-end">
                                        Giá bán
                                    </th>

                                    <th class="text-end">
                                        Giá sỉ
                                    </th>

                                    <th
                                        width="100"
                                        class="text-center">

                                        Thao tác

                                    </th>

                                </tr>

                            </thead>


                            <tbody>

                                <?php if (count($list) > 0): ?>

                                    <?php foreach ($list as $index => $row): ?>

                                        <tr>

                                            <td class="text-center">

                                                <?= $index + 1 ?>

                                            </td>


                                            <td>

                                                <span class="fw-semibold">

                                                    <?= htmlspecialchars($row["masp"]) ?>

                                                </span>

                                            </td>


                                            <td>

                                                <i class="bi bi-capsule text-primary"></i>

                                                <?= htmlspecialchars($row["tensp"]) ?>

                                            </td>


                                            <td>

                                                <?= htmlspecialchars($row["tenphanloai"]) ?>

                                            </td>


                                            <td>

                                                <?= htmlspecialchars($row["dvt"]) ?>

                                            </td>


                                            <td class="text-end">

                                                <?= number_format(
                                                    (float)$row["gianhap"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>

                                            </td>


                                            <td class="text-end">

                                                <?= number_format(
                                                    (float)$row["giaban"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>

                                            </td>


                                            <td class="text-end">

                                                <?= number_format(
                                                    (float)$row["giasi"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>

                                            </td>


                                            <td class="text-center">

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-warning"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"

                                                    data-tenphanloai="<?= htmlspecialchars($row["tenphanloai"], ENT_QUOTES) ?>"

                                                    data-masp="<?= htmlspecialchars($row["masp"], ENT_QUOTES) ?>"

                                                    data-tensp="<?= htmlspecialchars($row["tensp"], ENT_QUOTES) ?>"

                                                    data-dvt="<?= htmlspecialchars($row["dvt"], ENT_QUOTES) ?>"

                                                    data-gianhap="<?= htmlspecialchars($row["gianhap"], ENT_QUOTES) ?>"

                                                    data-giaban="<?= htmlspecialchars($row["giaban"], ENT_QUOTES) ?>"

                                                    data-giasi="<?= htmlspecialchars($row["giasi"], ENT_QUOTES) ?>">

                                                    <i class="bi bi-pencil"></i>

                                                </button>


                                                <a
                                                    href="sanpham.php?delete=<?= urlencode($row["masp"]) ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');">

                                                    <i class="bi bi-trash"></i>

                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td
                                            colspan="9"
                                            class="text-center text-muted py-4">

                                            <i class="bi bi-inbox fs-3"></i>

                                            <br>

                                            Không có sản phẩm.

                                        </td>

                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

</div> <!-- END MAIN -->


<!-- =====================================================
     MODAL SỬA SẢN PHẨM
===================================================== -->

<div
    class="modal fade"
    id="editModal"
    tabindex="-1">

    <div class="modal-dialog modal-lg">

        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">

                    <h5 class="modal-title">

                        <i class="bi bi-pencil"></i>

                        Sửa sản phẩm

                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>


                <div class="modal-body">

                    <input
                        type="hidden"
                        name="action"
                        value="edit">

                    <input
                        type="hidden"
                        name="old_masp"
                        id="old_masp">


                    <div class="row g-3">


                        <!-- NHÓM -->

                        <div class="col-md-6">

                            <label class="form-label">

                                Nhóm sản phẩm

                            </label>

                            <select
                                name="tenphanloai"
                                id="edit_tenphanloai"
                                class="form-select"
                                required>

                                <?php foreach ($phanloaiList as $row): ?>

                                    <option
                                        value="<?= htmlspecialchars($row["tenphanloai"]) ?>">

                                        <?= htmlspecialchars($row["tenphanloai"]) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- MÃ SP -->

                        <div class="col-md-6">

                            <label class="form-label">

                                Mã sản phẩm

                            </label>

                            <input
                                type="text"
                                name="masp"
                                id="edit_masp"
                                class="form-control"
                                required>

                        </div>


                        <!-- TÊN SP -->

                        <div class="col-md-8">

                            <label class="form-label">

                                Tên sản phẩm

                            </label>

                            <input
                                type="text"
                                name="tensp"
                                id="edit_tensp"
                                class="form-control"
                                required>

                        </div>


                        <!-- ĐVT -->

                        <div class="col-md-4">

                            <label class="form-label">

                                Đơn vị tính

                            </label>

                            <select
                                name="dvt"
                                id="edit_dvt"
                                class="form-select"
                                required>

                                <?php foreach ($dvtList as $row): ?>

                                    <option
                                        value="<?= htmlspecialchars($row["dvt"]) ?>">

                                        <?= htmlspecialchars($row["dvt"]) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- GIÁ NHẬP -->

                        <div class="col-md-4">

                            <label class="form-label">

                                Giá nhập

                            </label>

                            <input
                                type="number"
                                name="gianhap"
                                id="edit_gianhap"
                                class="form-control"
                                min="0"
                                step="0.01">

                        </div>


                        <!-- GIÁ BÁN -->

                        <div class="col-md-4">

                            <label class="form-label">

                                Giá bán

                            </label>

                            <input
                                type="number"
                                name="giaban"
                                id="edit_giaban"
                                class="form-control"
                                min="0"
                                step="0.01">

                        </div>


                        <!-- GIÁ SỈ -->

                        <div class="col-md-4">

                            <label class="form-label">

                                Giá sỉ

                            </label>

                            <input
                                type="number"
                                name="giasi"
                                id="edit_giasi"
                                class="form-control"
                                min="0"
                                step="0.01">

                        </div>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        <i class="bi bi-x-circle"></i>

                        Hủy

                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary">

                        <i class="bi bi-save"></i>

                        Lưu thay đổi

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>

document
    .getElementById("editModal")
    .addEventListener("show.bs.modal", function (event) {

        const button = event.relatedTarget;

        document.getElementById("old_masp").value =
            button.getAttribute("data-masp");

        document.getElementById("edit_tenphanloai").value =
            button.getAttribute("data-tenphanloai");

        document.getElementById("edit_masp").value =
            button.getAttribute("data-masp");

        document.getElementById("edit_tensp").value =
            button.getAttribute("data-tensp");

        document.getElementById("edit_dvt").value =
            button.getAttribute("data-dvt");

        document.getElementById("edit_gianhap").value =
            button.getAttribute("data-gianhap");

        document.getElementById("edit_giaban").value =
            button.getAttribute("data-giaban");

        document.getElementById("edit_giasi").value =
            button.getAttribute("data-giasi");

    });

</script>


<script 
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>