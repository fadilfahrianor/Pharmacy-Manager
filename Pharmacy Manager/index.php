<?php
//Function untuk membaca data
function readData()
{
    $file = "inventory.json";
    // Cek file json apakah sudah ada
    // Jika belum ada buat file baru dengan isi array kosong
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
    }
    // Membaca data dari inventory.json disimpan ke variabel $data
    $data = file_get_contents($file);
    // mengembalikan nilai berbentuk array dari object
    return json_decode($data, true);
}

// Function untuk menyimpan data
function saveData($data)
{
    // Simpan data ke dalam file inventory.json 
    // JSON_PRETTY_PRINT untuk membuat format json lebih rapi
    file_put_contents(
        "inventory.json",
        json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );
}

// Array untuk menampung pesan error validasi
$errors = [];
$editData = null;

// HANDLE EDIT (AMBIL DATA)
if (isset($_GET["edit"])) {
    $id = $_GET["edit"];
    $data = readData();

    foreach ($data as $item) {
        if ($item["id"] == $id) {
            $editData = $item;
            break;
        }
    }
}

// HANDLE TAMBAH / UPDATE
if (isset($_POST["tambah"])) {
    $id = $_POST["id"];
    $obat = $_POST["obat"];
    $deskripsi = $_POST["deskripsi"];
    $foto = $_POST["foto"];
    $kategori = $_POST["kategori"];

    if ($obat == "") {
        $errors[] = "Nama obat wajib diisi.";
    }

    if ($foto == "") {
        $errors[] = "Foto wajib diisi.";
    } elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
        $errors[] = "Format URL tidak valid.";
    }

    if (empty($errors)) {
        $data = readData();

        if ($id == "") {
            // TAMBAH
            $data[] = [
                "id" => time(),
                "obat" => $obat,
                "deskripsi" => $deskripsi,
                "foto" => $foto,
                "kategori" => $kategori
            ];
        } else {
            // EDIT
            foreach ($data as &$item) {
                if ($item["id"] == $id) {
                    $item["obat"] = $obat;
                    $item["deskripsi"] = $deskripsi;
                    $item["foto"] = $foto;
                    $item["kategori"] = $kategori;
                }
            }
        }

        saveData($data);
        header("Location: index.php");
        exit;
    }
}

// Cek apakah ada parameter hapus di URL
if (isset($_GET["hapus"])) {
    $id = $_GET["hapus"];

    // Ambil data lama
    $data = readData();

    // Filter data (hapus item dengan id yang dipilih)
    $data = array_filter($data, function ($item) use ($id) {
        return $item["id"] != $id;
    });

    // Simpan ulang data 
    saveData(array_values($data));
    // Redirect ulang
    header("Location: index.php");
    exit;
}

// Ambil data untuk ditampilkan
$data = readData();
?>


<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bootstrap demo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>

<body>
    <div class="container py-5">

        <!-- Judul -->
        <h1 class="mb-4">Pharmacy Inventory Manager</h1>

        <div class="card mb-4">
            <div class="card-body">

                <!-- Menampilkan pesan validasi error -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= $error ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Input nama obat -->
                <form action="" method="POST">

                    <input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">

                    <div class="mb-3">
                        <input type="text" name="obat" class="form-control" value="<?= $editData['obat'] ?? '' ?>"
                            placeholder="Nama Obat" />
                    </div>

                    <div class="mb-3">
                        <textarea name="deskripsi" class="form-control" rows="3"
                            placeholder="Deskripsi"><?= $editData['deskripsi'] ?? '' ?></textarea>
                    </div>

                    <div class="mb-3">
                        <input type="text" name="foto" class="form-control" value="<?= $editData['foto'] ?? '' ?>"
                            placeholder="Link Foto JPG" />
                    </div>

                    <div class="mb-3">
                        <select name="kategori" class="form-select">
                            <option <?= ($editData['kategori'] ?? '') == 'Tablet' ? 'selected' : '' ?>>Tablet</option>
                            <option <?= ($editData['kategori'] ?? '') == 'Sirup' ? 'selected' : '' ?>>Sirup</option>
                            <option <?= ($editData['kategori'] ?? '') == 'Vitamin' ? 'selected' : '' ?>>Vitamin</option>
                            <option <?= ($editData['kategori'] ?? '') == 'Alat Kesehatan' ? 'selected' : '' ?>>Alat
                                Kesehatan</option>
                        </select>
                    </div>

                    <button type="submit" name="tambah" class="btn btn-success w-100">
                        <?= $editData ? 'Update Data' : 'Simpan ke Stok Obat' ?>
                    </button>
                </form>

            </div>
        </div>

        <!-- Filter Button -->
        <div class="mb-4">
            <button class="btn btn-primary filter-btn active" data-filter="Semua">Semua</button>
            <button class="btn btn-outline-primary filter-btn" data-filter="Tablet">Tablet</button>
            <button class="btn btn-outline-primary filter-btn" data-filter="Sirup">Sirup</button>
            <button class="btn btn-outline-primary filter-btn" data-filter="Vitamin">Vitamin</button>
            <button class="btn btn-outline-primary filter-btn" data-filter="Alat Kesehatan">Alat Kesehatan</button>
        </div>

        <div class="mb-4">
            <input type="text" id="searchInput" class="form-control" placeholder="Search Obat">
        </div>

        <!-- List Data -->
        <div class="row">
            <?php foreach ($data as $item): ?>

                <!-- Setiap card -->
                <div class="col-md-4 mb-4 card-item" data-kategori="<?= $item['kategori'] ?>">

                    <!-- Gambar -->
                    <div class="card h-100 shadow-md">
                        <img src="<?= $item["foto"] ?>" style="height: 200px; object-fit: cover;" />

                        <div class="card-body text-center">

                            <!-- Nama obat -->
                            <h5 class="card-title"><?= $item["obat"] ?></h5>

                            <!-- Deskripsi -->
                            <p class="card-text"><?= $item["deskripsi"] ?></p>

                            <!-- Kategori -->
                            <?php
                            if ($item['kategori'] == 'Tablet' || $item['kategori'] == 'Vitamin') {
                                $btnclass = 'btn-warning';
                            } else {
                                $btnclass = 'btn-danger';
                            }
                            ?>

                            <p class="mb-3">
                                <span class="btn btn-sm <?= $btnclass ?>">
                                    <?= $item["kategori"] ?>
                                </span>
                            </p>

                            <!-- Tombol hapus dan Edit -->
                            <div class="mt-3 d-flex justify-content-center gap-2">
                                <a href="?edit=<?= $item['id'] ?>" class="btn btn-warning btn-sm">
                                    Edit
                                </a>

                                <a href="?hapus=<?= $item['id'] ?>" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Yakin ingin menghapus?')">
                                    Hapus
                                </a>
                            </div>

                        </div>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <!-- Script untuk filter -->
    <script>
        // Menyimpan filter kategori yang sedang aktif
        let currentFilter = "Semua";

        // Ambil semua tombol dengan class .filter-btn lalu beri event click
        document.querySelectorAll(".filter-btn").forEach((button) => {
            button.addEventListener("click", function () {

                // Ambil nilai filter dari atribut data-filter pada tombol
                currentFilter = this.dataset.filter;

                // Reset tombol
                document.querySelectorAll(".filter-btn").forEach(btn => {
                    btn.classList.remove("btn-primary", "active");
                    btn.classList.add("btn-outline-primary");
                });

                // Aktifkan tombol yang di klik
                this.classList.remove("btn-outline-primary");
                this.classList.add("btn-primary", "active");

                filterData();
            });
        });

        // Ambil input pencarian lalu beri event saat user mengetik
        document.getElementById("searchInput").addEventListener("keyup", function () {
            filterData();
        });

        // FUNCTION FILTER + SEARCH
        function filterData() {
            // Ambil teks dari input search lalu ubah ke huruf kecil
            let keyword = document.getElementById("searchInput").value.toLowerCase();

            // Loop semua card item
            document.querySelectorAll(".card-item").forEach((card) => {

                // Ambil kategori dari atribut data-kategori
                let kategori = card.dataset.kategori;
                // Ambil nama obat dari elemen <h5> lalu ubah ke huruf kecil
                let namaObat = card.querySelector("h5").innerText.toLowerCase();

                // Cek apakah kategori sesuai dengan filter yang dipilih
                let matchKategori = (currentFilter === "Semua" || kategori === currentFilter);
                // Cek apakah nama obat mengandung keyword pencarian
                let matchSearch = namaObat.includes(keyword);

                if (matchKategori && matchSearch) {
                    card.style.display = "block";
                } else {
                    card.style.display = "none";
                }
            });
        }
    </script>

</body>

</html>