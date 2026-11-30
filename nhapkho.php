<?php

require_once "auth.php";
require_once "config/database.php";

$pageTitle = "Nhập kho";

$fullname = $_SESSION["fullname"];
$username = $_SESSION["username"];
$permit   = $_SESSION["permit"];

$message = "";
$error   = "";


/* =====================================================
   AJAX - LẤY THÔNG TIN SẢN PHẨM THEO MÃ SP
===================================================== */

if (isset($_GET["ajax"]) && $_GET["ajax"] === "get_product") {

    header("Content-Type: application/json; charset=utf-8");

    $masp = trim($_GET["masp"] ?? "");

    if ($masp === "") {
        echo json_encode([
            "success" => false,
            "message" => "Chưa chọn mã sản phẩm."
        ]);
        exit;
    }

    try {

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
            WHERE masp = ?
            LIMIT 1
        ");

        $stmt->execute([$masp]);

        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {

            echo json_encode([
                "success" => true,
                "data" => $product
            ]);

        } else {

            echo json_encode([
                "success" => false,
                "message" => "Không tìm thấy sản phẩm."
            ]);

        }

    } catch (PDOException $e) {

        echo json_encode([
            "success" => false,
            "message" => "Lỗi cơ sở dữ liệu."
        ]);

    }

    exit;
}


/* =====================================================
   NHẬP KHO
===================================================== */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if ($action === "add") {

        $ngay        = trim($_POST["ngay"] ?? "");
        $masp        = trim($_POST["masp"] ?? "");
        $soluongnhap = $_POST["soluongnhap"] ?? "";
        $hansudung   = trim($_POST["hansudung"] ?? "");


        /* =========================
           KIỂM TRA
        ========================= */

        if ($ngay === "") {

            $error = "Vui lòng chọn ngày nhập kho.";

        } elseif ($masp === "") {

            $error = "Vui lòng chọn mã sản phẩm.";

        } elseif ($soluongnhap === "" || !is_numeric($soluongnhap)) {

            $error = "Vui lòng nhập số lượng nhập.";

        } elseif ((float)$soluongnhap <= 0) {

            $error = "Số lượng nhập phải lớn hơn 0.";

        } elseif ($hansudung === "") {

            $error = "Vui lòng nhập hạn sử dụng.";

        } else {

            try {

                /* =================================================
                   LẤY THÔNG TIN SẢN PHẨM TỪ TBSANPHAM
                ================================================= */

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
                    WHERE masp = ?
                    LIMIT 1
                ");

                $stmt->execute([$masp]);

                $product = $stmt->fetch(PDO::FETCH_ASSOC);


                if (!$product) {

                    $error = "Không tìm thấy sản phẩm có mã: " . htmlspecialchars($masp);

                } else {

                    /* =================================================
                       LẤY SỐ LƯỢNG TỒN HIỆN TẠI
                       
                       Lấy bản ghi mới nhất của sản phẩm.
                    ================================================= */

                    $stmt = $pdo->prepare("
                        SELECT soluongton
                        FROM tbkhosanpham
                        WHERE masp = ?
                        ORDER BY id DESC
                        LIMIT 1
                    ");

                    $stmt->execute([$masp]);

                    $tonHienTai = $stmt->fetchColumn();

                    if ($tonHienTai === false) {
                        $tonHienTai = 0;
                    }

                    $tonHienTai = (float)$tonHienTai;

                    /* =================================================
                       TÍNH TỒN MỚI
                    ================================================= */

                    $tonMoi = $tonHienTai + (float)$soluongnhap;


                    /* =================================================
                       INSERT PHIẾU NHẬP KHO
                    ================================================= */

                    $stmt = $pdo->prepare("
                        INSERT INTO tbkhosanpham
                        (
                            ngay,
                            tenphanloai,
                            masp,
                            tensp,
                            soluongnhap,
                            soluongton,
                            dvt,
                            hansudung,
                            dongia,
                            giaban,
                            giasi
                        )
                        VALUES
                        (
                            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                        )
                    ");

                    $stmt->execute([
                        $ngay,
                        $product["tenphanloai"],
                        $product["masp"],
                        $product["tensp"],
                        $soluongnhap,
                        $tonMoi,
                        $product["dvt"],
                        $hansudung,
                        $product["gianhap"],
                        $product["giaban"],
                        $product["giasi"]
                    ]);


                    $message = "Đã nhập kho sản phẩm "
                             . htmlspecialchars($product["masp"])
                             . " thành công. "
                             . "Tồn mới: "
                             . number_format($tonMoi, 0, ",", ".");

                }

            } catch (PDOException $e) {

                $error = "Lỗi cơ sở dữ liệu: " . $e->getMessage();

            }

        }

    }

}


/* =====================================================
   DANH SÁCH SẢN PHẨM
===================================================== */

$stmt = $pdo->query("
    SELECT
        masp,
        tensp
    FROM tbsanpham
    ORDER BY tensp
");

$sanphamList = $stmt->fetchAll(PDO::FETCH_ASSOC);


/* =====================================================
   TÌM KIẾM TỒN KHO
===================================================== */

$q = trim($_GET["q"] ?? "");


/*
 * Lấy bản ghi mới nhất của mỗi sản phẩm.
 *
 * Vì mỗi lần nhập kho tạo một dòng mới,
 * soluongton của dòng mới nhất chính là tồn hiện tại.
 */

$sql = "
    SELECT
        k.id,
        k.ngay,
        k.tenphanloai,
        k.masp,
        k.tensp,
        k.soluongnhap,
        k.soluongton,
        k.dvt,
        k.hansudung,
        k.dongia,
        k.giaban,
        k.giasi
    FROM tbkhosanpham k
    INNER JOIN (
        SELECT
            masp,
            MAX(id) AS max_id
        FROM tbkhosanpham
        GROUP BY masp
    ) latest
        ON k.masp = latest.masp
        AND k.id = latest.max_id
";

$params = [];


if ($q !== "") {

    $sql .= "
        WHERE
            k.masp LIKE ?
            OR k.tensp LIKE ?
            OR k.tenphanloai LIKE ?
    ";

    $keyword = "%" . $q . "%";

    $params = [
        $keyword,
        $keyword,
        $keyword
    ];

}


$sql .= " ORDER BY k.tensp ASC";


$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$list = $stmt->fetchAll(PDO::FETCH_ASSOC);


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

                    <i class="bi bi-box-arrow-in-down text-primary"></i>

                    Nhập kho

                </h3>

                <p class="text-muted mb-0">

                    Quản lý nhập kho và số lượng tồn sản phẩm

                </p>

            </div>

        </div>


        <!-- =================================================
             THÔNG BÁO
        ================================================= -->

        <?php if ($message): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle"></i>

                <?= $message ?>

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
                 FORM NHẬP KHO
            ================================================= -->

            <div class="col-md-5">

                <div class="card shadow-sm border-0">

                    <div class="card-header bg-white">

                        <strong>

                            <i class="bi bi-box-arrow-in-down"></i>

                            Nhập kho sản phẩm

                        </strong>

                    </div>


                    <div class="card-body">

                        <form method="POST">

                            <input
                                type="hidden"
                                name="action"
                                value="add">


                            <!-- NGÀY -->

                            <div class="mb-3">

                                <label class="form-label">

                                    Ngày nhập

                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="date"
                                    name="ngay"
                                    class="form-control"
                                    value="<?= date('Y-m-d') ?>"
                                    required>

                            </div>


                            <!-- MÃ SẢN PHẨM -->

                            <div class="mb-3">

                                <label class="form-label">

                                    Mã sản phẩm

                                    <span class="text-danger">*</span>

                                </label>

                                <select
                                    name="masp"
                                    id="masp"
                                    class="form-select"
                                    required>

                                    <option value="">

                                        -- Chọn mã sản phẩm --

                                    </option>

                                    <?php foreach ($sanphamList as $row): ?>

                                        <option
                                            value="<?= htmlspecialchars($row["masp"]) ?>">

                                            <?= htmlspecialchars($row["masp"]) ?>

                                            -

                                            <?= htmlspecialchars($row["tensp"]) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- THÔNG TIN SẢN PHẨM -->

                            <div
                                id="productInfo"
                                style="display:none;">


                                <!-- NHÓM -->

                                <div class="mb-3">

                                    <label class="form-label">

                                        Nhóm sản phẩm

                                    </label>

                                    <input
                                        type="text"
                                        id="tenphanloai"
                                        class="form-control bg-light"
                                        readonly>

                                </div>


                                <!-- TÊN SP -->

                                <div class="mb-3">

                                    <label class="form-label">

                                        Tên sản phẩm

                                    </label>

                                    <input
                                        type="text"
                                        id="tensp"
                                        class="form-control bg-light"
                                        readonly>

                                </div>


                                <div class="row">


                                    <!-- ĐVT -->

                                    <div class="col-md-4 mb-3">

                                        <label class="form-label">

                                            ĐVT

                                        </label>

                                        <input
                                            type="text"
                                            id="dvt"
                                            class="form-control bg-light"
                                            readonly>

                                    </div>


                                    <!-- GIÁ NHẬP -->

                                    <div class="col-md-8 mb-3">

                                        <label class="form-label">

                                            Giá nhập

                                        </label>

                                        <div class="input-group">

                                            <input
                                                type="text"
                                                id="dongia"
                                                class="form-control bg-light"
                                                readonly>

                                            <span class="input-group-text">

                                                VNĐ

                                            </span>

                                        </div>

                                    </div>

                                </div>


                                <div class="row">


                                    <!-- GIÁ BÁN -->

                                    <div class="col-md-6 mb-3">

                                        <label class="form-label">

                                            Giá bán

                                        </label>

                                        <div class="input-group">

                                            <input
                                                type="text"
                                                id="giaban"
                                                class="form-control bg-light"
                                                readonly>

                                            <span class="input-group-text">

                                                VNĐ

                                            </span>

                                        </div>

                                    </div>


                                    <!-- GIÁ SỈ -->

                                    <div class="col-md-6 mb-3">

                                        <label class="form-label">

                                            Giá sỉ

                                        </label>

                                        <div class="input-group">

                                            <input
                                                type="text"
                                                id="giasi"
                                                class="form-control bg-light"
                                                readonly>

                                            <span class="input-group-text">

                                                VNĐ

                                            </span>

                                        </div>

                                    </div>

                                </div>


                                <hr>


                                <!-- SỐ LƯỢNG NHẬP -->

                                <div class="mb-3">

                                    <label class="form-label">

                                        Số lượng nhập

                                        <span class="text-danger">*</span>

                                    </label>

                                    <input
                                        type="number"
                                        name="soluongnhap"
                                        id="soluongnhap"
                                        class="form-control"
                                        min="1"
                                        step="1"
                                        required>

                                </div>


                                <!-- TỒN HIỆN TẠI -->

                                <div class="mb-3">

                                    <label class="form-label">

                                        Tồn hiện tại

                                    </label>

                                    <div class="input-group">

                                        <input
                                            type="text"
                                            id="tonhientai"
                                            class="form-control bg-light"
                                            value="0"
                                            readonly>

                                        <span
                                            class="input-group-text"
                                            id="dvtTon">
                                        </span>

                                    </div>

                                </div>


                                <!-- TỒN SAU NHẬP -->

                                <div class="mb-3">

                                    <label class="form-label">

                                        Tồn sau nhập

                                    </label>

                                    <div class="input-group">

                                        <input
                                            type="text"
                                            id="tonmoi"
                                            class="form-control bg-light fw-bold"
                                            value="0"
                                            readonly>

                                        <span
                                            class="input-group-text"
                                            id="dvtTonMoi">
                                        </span>

                                    </div>

                                </div>


                                <!-- HẠN SỬ DỤNG -->

                                <div class="mb-3">

                                    <label class="form-label">

                                        Hạn sử dụng

                                        <span class="text-danger">*</span>

                                    </label>

                                    <input
                                        type="date"
                                        name="hansudung"
                                        class="form-control"
                                        required>

                                </div>


                                <!-- BUTTON -->

                                <div class="d-flex gap-2">

                                    <button
                                        type="submit"
                                        class="btn btn-primary">

                                        <i class="bi bi-save"></i>

                                        Lưu nhập kho

                                    </button>

                                    <button
                                        type="reset"
                                        class="btn btn-secondary"
                                        onclick="resetForm()">

                                        <i class="bi bi-arrow-clockwise"></i>

                                        Làm lại

                                    </button>

                                </div>


                            </div>

                        </form>

                    </div>

                </div>

            </div>


            <!-- =================================================
                 DANH SÁCH TỒN KHO
            ================================================= -->

            <div class="col-md-7">

                <div class="card shadow-sm border-0">


                    <div class="card-header bg-white">

                        <div
                            class="d-flex justify-content-between align-items-center">

                            <strong>

                                <i class="bi bi-boxes"></i>

                                Tồn kho hiện tại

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
                                    placeholder="Tìm mã SP, tên SP...">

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

                            <table
                                class="table table-hover align-middle mb-0">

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

                                            ĐVT

                                        </th>

                                        <th
                                            class="text-end">

                                            Tồn kho

                                        </th>

                                        <th>

                                            Hạn sử dụng

                                        </th>

                                        <th
                                            class="text-end">

                                            Giá bán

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

                                                    <span
                                                        class="fw-semibold">

                                                        <?= htmlspecialchars(
                                                            $row["masp"]
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <td>

                                                    <i
                                                        class="bi bi-capsule text-primary">
                                                    </i>

                                                    <?= htmlspecialchars(
                                                        $row["tensp"]
                                                    ) ?>

                                                </td>


                                                <td>

                                                    <?= htmlspecialchars(
                                                        $row["dvt"]
                                                    ) ?>

                                                </td>


                                                <td class="text-end">

                                                    <span
                                                        class="badge bg-success">

                                                        <?= number_format(
                                                            (float)$row["soluongton"],
                                                            0,
                                                            ",",
                                                            "."
                                                        ) ?>

                                                    </span>

                                                </td>


                                                <td>

                                                    <?php

                                                    if (!empty($row["hansudung"])) {

                                                        echo date(
                                                            "d/m/Y",
                                                            strtotime($row["hansudung"])
                                                        );

                                                    }

                                                    ?>

                                                </td>


                                                <td class="text-end">

                                                    <?= number_format(
                                                        (float)$row["giaban"],
                                                        0,
                                                        ",",
                                                        "."
                                                    ) ?>

                                                </td>


                                            </tr>

                                        <?php endforeach; ?>


                                    <?php else: ?>

                                        <tr>

                                            <td
                                                colspan="7"
                                                class="text-center text-muted py-4">

                                                <i
                                                    class="bi bi-inbox fs-3">
                                                </i>

                                                <br>

                                                Chưa có dữ liệu tồn kho.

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


<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>

const maspSelect = document.getElementById("masp");

const productInfo = document.getElementById("productInfo");

const soLuongNhap = document.getElementById("soluongnhap");

const tonHienTai = document.getElementById("tonhientai");

const tonMoi = document.getElementById("tonmoi");



/*
 * Khi chọn mã sản phẩm
 */

maspSelect.addEventListener("change", function () {

    const masp = this.value;


    if (masp === "") {

        resetForm();

        return;

    }


    fetch(
        "nhapkho.php?ajax=get_product&masp="
        + encodeURIComponent(masp)
    )

    .then(response => response.json())

    .then(result => {

        if (!result.success) {

            alert(result.message);

            resetForm();

            return;

        }


        const data = result.data;


        /*
         * Hiển thị thông tin sản phẩm
         */

        document.getElementById("tenphanloai").value =
            data.tenphanloai ?? "";

        document.getElementById("tensp").value =
            data.tensp ?? "";

        document.getElementById("dvt").value =
            data.dvt ?? "";

        document.getElementById("dongia").value =
            formatNumber(data.gianhap);

        document.getElementById("giaban").value =
            formatNumber(data.giaban);

        document.getElementById("giasi").value =
            formatNumber(data.giasi);


        /*
         * Lấy tồn hiện tại
         */

        getTonKho(masp);


        /*
         * Hiển thị form
         */

        productInfo.style.display = "block";

    })

    .catch(error => {

        console.error(error);

        alert("Không thể lấy thông tin sản phẩm.");

    });

});



/*
 * Lấy tồn kho hiện tại
 */

function getTonKho(masp)
{

    fetch(
        "nhapkho.php?ajax=get_stock&masp="
        + encodeURIComponent(masp)
    )

    .then(response => response.json())

    .then(result => {

        let ton = 0;

        if (result.success) {
            ton = parseFloat(result.soluongton) || 0;
        }

        tonHienTai.value = formatNumber(ton);

        tonMoi.value = formatNumber(ton);

    })

    .catch(error => {

        console.error(error);

        tonHienTai.value = "0";

        tonMoi.value = "0";

    });

}



/*
 * Tính tồn sau nhập
 */

soLuongNhap.addEventListener("input", function () {

    const ton = parseFloat(
        tonHienTai.value.replace(/\./g, "").replace(",", ".")
    ) || 0;

    const nhap = parseFloat(this.value) || 0;

    tonMoi.value = formatNumber(ton + nhap);

});



/*
 * Format số
 */

function formatNumber(value)
{

    value = parseFloat(value) || 0;

    return new Intl.NumberFormat("vi-VN").format(value);

}



/*
 * Reset form
 */

function resetForm()
{

    productInfo.style.display = "none";

    document.getElementById("tenphanloai").value = "";

    document.getElementById("tensp").value = "";

    document.getElementById("dvt").value = "";

    document.getElementById("dongia").value = "";

    document.getElementById("giaban").value = "";

    document.getElementById("giasi").value = "";

    document.getElementById("tonhientai").value = "0";

    document.getElementById("tonmoi").value = "0";

    document.getElementById("dvtTon").innerText = "";

    document.getElementById("dvtTonMoi").innerText = "";

}

</script>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>