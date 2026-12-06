<?php
$active_page  = 'Katergori';
$page_title   = 'Data Kategori';
$breadcrumb   = ['Home' => '#', 'Data Kategori' => 'active'];
include 'header.php';
?>

<!-- CONTENT -->
<div class="content-area container-fluid">

    <!-- Page Header -->
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-3">
        <h1 class="h3">
            <i class="bi bi-person-circle"></i> <?php echo $page_title; ?>
        </h1>
    </div>

    <div class="table-responsive">
        <div class="card-header d-flex justify-content-between align-items-center">
            Daftar Kategori
        <div class="d-flex gap-2">
          <a href="tambah_kategori.php" class="btn btn-sm-success btn-primary">+ Tambah kategori</a>
        </div>
        </div>
        <table class="table align-middle table-striped">
            <thead>
                <tr>
                    <th scope="col">Id kategori</th>
                    <th scope="col">nama kategori</th>
                    <th scope="col">slug (otomatis ikut nama)</th>
                    <th scope="col">tipe</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // bem_post
                // id_post, judul, slug, konten, excerpt, gambar, type_post, status, views, id_user, published_at, created_at, updated_at

                $sql    = "SELECT id_term, nama_term, slug, tipe FROM bem_term where tipe ='kategori'";
                $result = $conn->query($sql);

                if ($result && $result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        $id    = htmlspecialchars($row["id_term"]);
                        $judul = htmlspecialchars($row["nama_term"]);
                        ?>
                        <tr>
                            <td><?php echo $id; ?></td>
                            <td><?php echo $judul; ?></td>
                            <td><?php echo htmlspecialchars($row["slug"]); ?></td>
                            <td><?php echo htmlspecialchars($row["tipe"]); ?></td>
                            <td class="text-nowrap">
                                <a href="data_kategori.php?id=<?php echo $id; ?>" class="btn btn-sm btn-info">Detail</a>
                                <a href="edit_kategori.php?id=<?php echo $id; ?>" class="btn btn-sm btn-warning">Edit</a>

                                <!-- Button trigger modal -->
                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#ActionModal<?php echo $id; ?>">
                                    Hapus
                                </button>

                                <!-- Modal -->
                                <div class="modal fade" id="ActionModal<?php echo $id; ?>" tabindex="-1" aria-labelledby="ActionModalLabel<?php echo $id; ?>" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h1 class="modal-title fs-5" id="ActionModalLabel<?php echo $id; ?>">Konfirmasi Hapus</h1>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                "<?php echo $judul; ?>", apakah Anda yakin ingin menghapus data ini?
                                            </div>
                                            <div class="modal-footer">
                                                <a href="hapus_kategori.php?id=<?php echo $id; ?>" class="btn btn-danger">Hapus</a>
                                                <a href="#" class="btn btn-secondary" data-bs-dismiss="modal">Batal</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    ?>
                    <tr>
                        <td colspan="5" class="text-center">0 results</td>
                    </tr>
                    <?php
                }
                // $conn->close();
                ?>
            </tbody>
        </table>
    </div>

</div>

<?php
include 'footer.php';
?>