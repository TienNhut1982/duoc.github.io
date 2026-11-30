<?php

require_once "auth.php";
require_once "config/database.php";

$pageTitle = "Nhóm sản phẩm";

$fullname = $_SESSION["fullname"];
$username = $_SESSION["username"];
$permit   = $_SESSION["permit"];

$message = "";
$error = "";

/* =========================
   XÓA
========================= */

if (isset($_GET["delete"])) {

    $tenphanloai = trim($_GET["delete"]);

    if ($tenphanloai !== "") {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM tbphanloai
                WHERE tenphanloai = ?
            ");

            $stmt->execute([$tenphanloai]);

            $message = "Đã xóa nhóm sản phẩm.";

        } catch (PDOException $e) {

            $error = "Không thể xóa nhóm sản phẩm: " . $e->getMessage();

        }
    }
}


/* =========================
   THÊM
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    $tenphanloai = trim($_POST["tenphanloai"] ?? "");

    if ($tenphanloai === "") {

        $error = "Vui lòng nhập tên nhóm sản phẩm.";

    } else {

        try {

            if ($action === "add") {

                /* Kiểm tra trùng */

                $stmt = $pdo->prepare("
                    SELECT COUNT(*)
                    FROM tbphanloai
                    WHERE tenphanloai = ?
                ");

                $stmt->execute([$tenphanloai]);

                if ($stmt->fetchColumn() > 0) {

                    $error = "Nhóm sản phẩm này đã tồn tại.";

                } else {

                    $stmt = $pdo->prepare("
                        INSERT INTO tbphanloai (tenphanloai)
                        VALUES (?)
                    ");

                    $stmt->execute([$tenphanloai]);

                    $message = "Đã thêm nhóm sản phẩm thành công.";
                }

            }


            /* =========================
               SỬA
            ========================= */

            elseif ($action === "edit") {

                $oldName = trim($_POST["old_tenphanloai"] ?? "");

                if ($oldName === "") {

                    $error = "Không xác định được nhóm sản phẩm cần sửa.";

                } else {

                    /* Kiểm tra tên mới trùng */

                    $stmt = $pdo->prepare("
                        SELECT COUNT(*)
                        FROM tbphanloai
                        WHERE tenphanloai = ?
                        AND tenphanloai <> ?
                    ");

                    $stmt->execute([
                        $tenphanloai,
                        $oldName
                    ]);

                    if ($stmt->fetchColumn() > 0) {

                        $error = "Tên nhóm sản phẩm đã tồn tại.";

                    } else {

                        $stmt = $pdo->prepare("
                            UPDATE tbphanloai
                            SET tenphanloai = ?
                            WHERE tenphanloai = ?
                        ");

                        $stmt->execute([
                            $tenphanloai,
                            $oldName
                        ]);

                        $message = "Đã cập nhật nhóm sản phẩm.";
                    }
                }
            }

        } catch (PDOException $e) {

            $error = "Lỗi cơ sở dữ liệu: " . $e->getMessage();

        }
    }
}


/* =========================
   TÌM KIẾM
========================= */

$q = trim($_GET["q"] ?? "");

if ($q !== "") {

    $stmt = $pdo->prepare("
        SELECT tenphanloai
        FROM tbphanloai
        WHERE tenphanloai LIKE ?
        ORDER BY tenphanloai
    ");

    $stmt->execute(["%" . $q . "%"]);

} else {

    $stmt = $pdo->query("
        SELECT tenphanloai
        FROM tbphanloai
        ORDER BY tenphanloai
    ");
}

$list = $stmt->fetchAll();


/* =========================
   LAYOUT
========================= */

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

        <!-- TIÊU ĐỀ -->

        <div class="d-flex justify-content-between align-items-center mb-4">

            <div>

                <h3 class="mb-1">

                    <i class="bi bi-collection"></i>

                    Nhóm sản phẩm

                </h3>

                <p class="text-muted mb-0">

                    Quản lý nhóm sản phẩm

                </p>

            </div>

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


    <div class="row g-4">


        <!-- =========================
             FORM THÊM
        ========================= -->

        <div class="col-md-4">

            <div class="card shadow-sm border-0">

                <div class="card-header bg-white">

                    <strong>

                        <i class="bi bi-plus-circle"></i>

                        Thêm nhóm sản phẩm

                    </strong>

                </div>


                <div class="card-body">

                    <form method="POST">

                        <input
                            type="hidden"
                            name="action"
                            value="add">

                        <div class="mb-3">

                            <label class="form-label">

                                Tên nhóm sản phẩm

                                <span class="text-danger">*</span>

                            </label>

                            <div class="input-group">

                                <span class="input-group-text">

                                    <i class="bi bi-collection"></i>

                                </span>

                                <input
                                    type="text"
                                    name="tenphanloai"
                                    class="form-control"
                                    placeholder="Nhập tên nhóm sản phẩm"
                                    required>

                            </div>

                        </div>


                        <button
                            type="submit"
                            class="btn btn-primary">

                            <i class="bi bi-save"></i>

                            Thêm mới

                        </button>

                    </form>

                </div>

            </div>

        </div>


        <!-- =========================
             DANH SÁCH
        ========================= -->

        <div class="col-md-8">

            <div class="card shadow-sm border-0">

                <div class="card-header bg-white">

                    <div class="d-flex justify-content-between align-items-center">

                        <strong>

                            <i class="bi bi-list-ul"></i>

                            Danh sách nhóm sản phẩm

                        </strong>


                        <form
                            method="GET"
                            class="d-flex"
                            style="width:300px;">

                            <input
                                type="text"
                                name="q"
                                class="form-control"
                                value="<?= htmlspecialchars($q) ?>"
                                placeholder="Tìm kiếm...">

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

                                    <th width="70" class="text-center">
                                        STT
                                    </th>

                                    <th>
                                        Tên nhóm sản phẩm
                                    </th>

                                    <th width="150" class="text-center">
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

                                                <i class="bi bi-collection text-primary"></i>

                                                <?= htmlspecialchars($row["tenphanloai"]) ?>

                                            </td>


                                            <td class="text-center">

                                                <!-- SỬA -->

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-warning"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"
                                                    data-name="<?= htmlspecialchars($row["tenphanloai"], ENT_QUOTES) ?>">

                                                    <i class="bi bi-pencil"></i>

                                                </button>


                                                <!-- XÓA -->

                                                <a
                                                    href="nhomsanpham.php?delete=<?= urlencode($row["tenphanloai"]) ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Bạn có chắc chắn muốn xóa nhóm sản phẩm này?');">

                                                    <i class="bi bi-trash"></i>

                                                </a>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>

                                        <td
                                            colspan="3"
                                            class="text-center text-muted py-4">

                                            <i class="bi bi-inbox fs-3"></i>

                                            <br>

                                            Không có dữ liệu.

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

</div>


<!-- =========================
     MODAL SỬA
========================= -->

<div
    class="modal fade"
    id="editModal"
    tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <form method="POST">

                <div class="modal-header">

                    <h5 class="modal-title">

                        <i class="bi bi-pencil"></i>

                        Sửa nhóm sản phẩm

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
                        name="old_tenphanloai"
                        id="old_tenphanloai">


                    <div class="mb-3">

                        <label class="form-label">

                            Tên nhóm sản phẩm

                        </label>

                        <input
                            type="text"
                            name="tenphanloai"
                            id="edit_tenphanloai"
                            class="form-control"
                            required>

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

        const name = button.getAttribute("data-name");

        document.getElementById("old_tenphanloai").value = name;

        document.getElementById("edit_tenphanloai").value = name;

    });

</script>

<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>