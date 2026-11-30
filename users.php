<?php

require_once "auth.php";
require_once "config/database.php";

/*
|--------------------------------------------------------------------------
| Chỉ ADMIN được quản lý users
|--------------------------------------------------------------------------
*/

if ($_SESSION["permit"] !== "admin") {
    die("Bạn không có quyền truy cập trang này.");
}

$fullname = $_SESSION["fullname"];
$username = $_SESSION["username"];
$permit   = $_SESSION["permit"];

$message = "";
$error = "";


/*
|--------------------------------------------------------------------------
| XÓA USER
|--------------------------------------------------------------------------
*/

if (isset($_GET["delete"])) {

    $username = trim($_GET["delete"]);

    // Không cho xóa chính tài khoản đang đăng nhập
    if ($username === $_SESSION["username"]) {

        $error = "Không thể xóa tài khoản đang đăng nhập.";

    } else {

        $stmt = $pdo->prepare(
            "DELETE FROM users WHERE username = ?"
        );

        $stmt->execute([$username]);

        $message = "Đã xóa tài khoản.";
    }
}


/*
|--------------------------------------------------------------------------
| THÊM / CẬP NHẬT
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action   = $_POST["action"] ?? "";
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $fullname = trim($_POST["fullname"] ?? "");
    $permit   = trim($_POST["permit"] ?? "user");


    if ($username === "" || $fullname === "") {

        $error = "Vui lòng nhập đầy đủ thông tin.";

    } elseif (!in_array($permit, ["admin", "user"])) {

        $error = "Quyền truy cập không hợp lệ.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | THÊM
        |--------------------------------------------------------------------------
        */

        if ($action === "add") {

            if ($password === "") {

                $error = "Vui lòng nhập mật khẩu.";

            } else {

                // Kiểm tra username đã tồn tại
                $stmt = $pdo->prepare(
                    "SELECT COUNT(*) FROM users WHERE username = ?"
                );

                $stmt->execute([$username]);

                if ($stmt->fetchColumn() > 0) {

                    $error = "Tên đăng nhập đã tồn tại.";

                } else {

                    $hash = md5(
                        $password
                    );

                    $stmt = $pdo->prepare(
                        "INSERT INTO users
                        (username, password, fullname, permit)
                        VALUES (?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $username,
                        $hash,
                        $fullname,
                        $permit
                    ]);

                    $message = "Đã thêm tài khoản.";

                }
            }
        }


        /*
        |--------------------------------------------------------------------------
        | SỬA
        |--------------------------------------------------------------------------
        */

        if ($action === "edit") {

            if ($password !== "") {

                // Có thay đổi mật khẩu
                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET password = ?,
                         fullname = ?,
                         permit = ?
                     WHERE username = ?"
                );

                $stmt->execute([
                    $hash,
                    $fullname,
                    $permit,
                    $username
                ]);

            } else {

                // Không thay đổi mật khẩu
                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET fullname = ?,
                         permit = ?
                     WHERE username = ?"
                );

                $stmt->execute([
                    $fullname,
                    $permit,
                    $username
                ]);
            }

            $message = "Đã cập nhật tài khoản.";
        }
    }
}


/*
|--------------------------------------------------------------------------
| LẤY DANH SÁCH USERS
|--------------------------------------------------------------------------
*/

$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $pdo->prepare(
        "SELECT username, fullname, permit
         FROM users
         WHERE username LIKE ?
            OR fullname LIKE ?
         ORDER BY username"
    );

    $keyword = "%" . $search . "%";

    $stmt->execute([
        $keyword,
        $keyword
    ]);

} else {

    $stmt = $pdo->query(
        "SELECT username, fullname, permit
         FROM users
         ORDER BY username"
    );
}

$users = $stmt->fetchAll();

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

    <div class="content">
    
        <!-- TIÊU ĐỀ -->

        <div class="mb-4">

            <div>

                <h3>
                    <i class="bi bi-people"></i>
                    Quản lý người dùng
                </h3>

                <div class="text-muted">
                    Quản lý tài khoản và phân quyền
                </div>

            </div>

        </div>


        <!-- THÔNG BÁO -->

        <?php if ($message != ""): ?>

            <div class="alert alert-success">

                <i class="bi bi-check-circle"></i>

                <?= htmlspecialchars($message) ?>

            </div>

        <?php endif; ?>


        <?php if ($error != ""): ?>

            <div class="alert alert-danger">

                <i class="bi bi-exclamation-triangle"></i>

                <?= htmlspecialchars($error) ?>

            </div>

        <?php endif; ?>


        <div class="row g-4 mt-2">

            <!-- FORM -->

            <div class="col-md-3">

                <div class="card">

                    <div class="card-header">

                        <strong>
                            <i class="bi bi-person-plus"></i>
                            Thêm người dùng
                        </strong>

                    </div>

                    <div class="card-body">

                        <form method="POST">

                            <input
                                type="hidden"
                                name="action"
                                value="add">


                            <!-- USERNAME -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Username
                                </label>

                                <input
                                    type="text"
                                    name="username"
                                    class="form-control"
                                    required>

                            </div>


                            <!-- PASSWORD -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Password
                                </label>

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    required>

                            </div>


                            <!-- FULLNAME -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Họ và tên
                                </label>

                                <input
                                    type="text"
                                    name="fullname"
                                    class="form-control"
                                    required>

                            </div>


                            <!-- PERMIT -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Quyền
                                </label>

                                <select
                                    name="permit"
                                    class="form-select">

                                    <option value="user">
                                        User
                                    </option>

                                    <option value="admin">
                                        Administrator
                                    </option>

                                </select>

                            </div>


                            <button
                                type="submit"
                                class="btn btn-primary w-100">

                                <i class="bi bi-plus-circle"></i>

                                Thêm người dùng

                            </button>

                        </form>

                    </div>

                </div>

            </div>


            <!-- DANH SÁCH -->

            <div class="col-md-9">

                <div class="card">

                    <div class="card-header">

                        <div class="row">

                            <div class="col-md-6">

                                <strong>
                                    Danh sách người dùng
                                </strong>

                            </div>

                            <div class="col-md-6">

                                <form
                                    method="GET"
                                    class="d-flex">

                                    <input
                                        type="text"
                                        name="search"
                                        value="<?= htmlspecialchars($search) ?>"
                                        class="form-control"
                                        placeholder="Tìm username, họ tên...">

                                    <button
                                        class="btn btn-primary ms-2">

                                        <i class="bi bi-search"></i>

                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>


                    <div class="card-body p-0">

                        <div class="table-responsive">

                            <table
                                class="table table-hover mb-0">

                                <thead>

                                    <tr>

                                        <th style="width:60px">
                                            STT
                                        </th>

                                        <th>
                                            Username
                                        </th>

                                        <th>
                                            Họ và tên
                                        </th>

                                        <th>
                                            Quyền
                                        </th>

                                        <th style="width:180px">
                                            Thao tác
                                        </th>

                                    </tr>

                                </thead>

                                <tbody>

                                <?php
                                $stt = 1;

                                foreach ($users as $row):
                                ?>

                                    <tr>

                                        <td>
                                            <?= $stt++ ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= htmlspecialchars(
                                                    $row["username"]
                                                ) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $row["fullname"]
                                            ) ?>
                                        </td>

                                        <td>

                                            <?php if ($row["permit"] == "admin"): ?>

                                                <span class="badge bg-danger">
                                                    ADMIN
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-primary">
                                                    USER
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-warning"
                                                onclick="editUser(
                                                    '<?= htmlspecialchars($row["username"], ENT_QUOTES) ?>',
                                                    '<?= htmlspecialchars($row["fullname"], ENT_QUOTES) ?>',
                                                    '<?= htmlspecialchars($row["permit"], ENT_QUOTES) ?>'
                                                )">

                                                <i class="bi bi-pencil"></i>

                                            </button>


                                            <?php if ($row["username"] != $_SESSION["username"]): ?>

                                                <a
                                                    href="?delete=<?= urlencode($row["username"]) ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Bạn có chắc muốn xóa tài khoản này?')">

                                                    <i class="bi bi-trash"></i>

                                                </a>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>


                                <?php if (count($users) == 0): ?>

                                    <tr>

                                        <td
                                            colspan="5"
                                            class="text-center text-muted py-4">

                                            Không có dữ liệu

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

<!-- MODAL SỬA -->

<div class="modal fade"
     id="editModal"
     tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <form method="POST">

                <input
                    type="hidden"
                    name="action"
                    value="edit">


                <div class="modal-header">

                    <h5 class="modal-title">

                        <i class="bi bi-pencil"></i>

                        Sửa người dùng

                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>


                <div class="modal-body">


                    <div class="mb-3">

                        <label class="form-label">
                            Username
                        </label>

                        <input
                            type="text"
                            id="edit_username"
                            name="username"
                            class="form-control"
                            readonly>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Mật khẩu mới
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control">

                        <small class="text-muted">

                            Để trống nếu không muốn thay đổi mật khẩu.

                        </small>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Họ và tên
                        </label>

                        <input
                            type="text"
                            id="edit_fullname"
                            name="fullname"
                            class="form-control"
                            required>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Quyền
                        </label>

                        <select
                            id="edit_permit"
                            name="permit"
                            class="form-select">

                            <option value="user">
                                User
                            </option>

                            <option value="admin">
                                Administrator
                            </option>

                        </select>

                    </div>


                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Đóng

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


<script
src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


<script>

function editUser(username, fullname, permit) {

    document.getElementById("edit_username").value = username;

    document.getElementById("edit_fullname").value = fullname;

    document.getElementById("edit_permit").value = permit;

    let modal =
        new bootstrap.Modal(
            document.getElementById("editModal")
        );

    modal.show();
}

</script>

</body>

</html>