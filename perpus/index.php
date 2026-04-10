<?php
ob_start();
session_start();

// 1. SET ZONA WAKTU
date_default_timezone_set('Asia/Jakarta');

// 2. KONEKSI DATABASE
$conn = mysqli_connect("localhost", "root", "", "perpus");
if (!$conn) { die("Koneksi gagal: " . mysqli_connect_error()); }

// 3. LOGIKA LOGIN
$error_login = "";
if (isset($_POST['login'])) {
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = mysqli_real_escape_string($conn, $_POST['password']);
    $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$user' AND password='$pass'");
    
    if (mysqli_num_rows($q) > 0) {
        $d = mysqli_fetch_assoc($q);
        $_SESSION['login'] = true;
        $_SESSION['id'] = $d['id'];
        $_SESSION['role'] = strtolower($d['role']); 
        $_SESSION['nama'] = $d['nama'];
        header("Location: index.php?menu=dashboard");
        exit();
    } else { $error_login = "Username atau Password Salah!"; }
}

// 4. NAVIGASI MENU
if (!isset($_SESSION['login'])) {
    $menu = 'login';
} else {
    $menu = isset($_GET['menu']) ? $_GET['menu'] : 'dashboard';
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$id_edit = isset($_GET['id_edit']) ? (int)$_GET['id_edit'] : 0;

// 5. LOGOUT
if ($menu == "logout") { session_destroy(); header("Location: index.php?menu=login"); exit(); }

// 6. PROSES CRUD & TRANSAKSI
if (isset($_SESSION['login'])) {
    
    $waktu_sekarang = date('Y-m-d H:i:s');

    if ($action == 'pinjam') {
        $id_buku = (int)$_GET['id'];
        mysqli_query($conn, "INSERT INTO transaksi (user_id, buku_id, tgl_pinjam, status) VALUES (".$_SESSION['id'].", $id_buku, '$waktu_sekarang', 'dipinjam')");
        mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id=$id_buku");
        header("Location: index.php?menu=transaksi"); exit();
    }

    if ($action == 'kembali' && $role == 'admin') {
        $id_t = (int)$_GET['id'];
        $dt = mysqli_fetch_assoc(mysqli_query($conn, "SELECT buku_id FROM transaksi WHERE id=$id_t"));
        mysqli_query($conn, "UPDATE transaksi SET status='kembali', tgl_kembali='$waktu_sekarang' WHERE id=$id_t");
        mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id=$dt[buku_id]");
        header("Location: index.php?menu=transaksi"); exit();
    }

    if ($role == 'admin') {
        if (isset($_POST['save_buku'])) {
            $j = $_POST['judul']; $p = $_POST['pengarang']; $s = $_POST['stok'];
            if($id_edit > 0) mysqli_query($conn, "UPDATE buku SET judul='$j', pengarang='$p', stok='$s' WHERE id=$id_edit");
            else mysqli_query($conn, "INSERT INTO buku (judul, pengarang, stok) VALUES ('$j','$p','$s')");
            header("Location: index.php?menu=buku");
        }
        if (isset($_POST['save_anggota'])) {
            $n = $_POST['nama']; $u = $_POST['username']; $p = $_POST['password']; $r = $_POST['role'];
            if($id_edit > 0) mysqli_query($conn, "UPDATE users SET nama='$n', username='$u', password='$p', role='$r' WHERE id=$id_edit");
            else mysqli_query($conn, "INSERT INTO users (nama, username, password, role) VALUES ('$n','$u','$p','$r')");
            header("Location: index.php?menu=anggota");
        }
        if ($action == 'hapus_buku') { mysqli_query($conn, "DELETE FROM buku WHERE id=".(int)$_GET['id']); header("Location: index.php?menu=buku"); }
        if ($action == 'hapus_anggota') { mysqli_query($conn, "DELETE FROM users WHERE id=".(int)$_GET['id']); header("Location: index.php?menu=anggota"); }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>LIB-SYS | Neo Brutalism</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f3f4f6; font-family: 'Plus Jakarta Sans', sans-serif; color: #000; }
        .neo-brutal { border: 3px solid #000; box-shadow: 5px 5px 0px 0px #000; }
        .btn-yellow { background-color: #fbbf24; border: 3px solid #000; box-shadow: 3px 3px 0px 0px #000; font-weight: 800; transition: 0.1s; }
        .btn-yellow:hover { transform: translate(-2px, -2px); box-shadow: 5px 5px 0px 0px #000; }
    </style>
</head>
<body>

    <?php if($menu != 'login'): ?>
    <nav class="bg-white p-5 px-10 flex justify-between items-center border-b-4 border-black sticky top-0 z-50">
        <div class="text-2xl font-black italic tracking-tighter uppercase">LIB<span class="text-yellow-500">SYS</span></div>
        <div class="flex gap-8 items-center font-bold text-sm uppercase">
            <a href="?menu=dashboard" class="<?= $menu=='dashboard'?'text-yellow-600':'' ?>">Dashboard</a>
            <a href="?menu=buku" class="<?= $menu=='buku'?'text-yellow-600':'' ?>">Buku</a>
            <a href="?menu=transaksi" class="<?= $menu=='transaksi'?'text-yellow-600':'' ?>">Riwayat</a>
            <?php if($role == 'admin'): ?>
                <a href="?menu=anggota" class="bg-black text-white px-3 py-1 <?= $menu=='anggota'?'bg-yellow-500':'' ?>">Anggota</a>
            <?php endif; ?>
            <a href="?menu=logout" class="btn-yellow px-4 py-2">Logout</a>
        </div>
    </nav>
    <?php endif; ?>

    <main class="p-10 container mx-auto">

        <?php if($menu == 'login'){ ?>
            <div class="max-w-md mx-auto mt-20 p-10 bg-white neo-brutal text-center">
                <h2 class="text-3xl font-black mb-8 italic uppercase">Login</h2>
                <?php if($error_login): ?> <div class="bg-red-500 text-white p-3 mb-5 border-2 border-black font-bold"><?= $error_login ?></div> <?php endif; ?>
                <form method="post" class="flex flex-col gap-5">
                    <input name="username" placeholder="USERNAME" class="p-4 border-2 border-black font-bold outline-none" required>
                    <input name="password" type="password" placeholder="PASSWORD" class="p-4 border-2 border-black font-bold outline-none" required>
                    <button name="login" class="btn-yellow p-4 uppercase text-lg">Masuk</button>
                </form>
            </div>

        <?php } elseif($menu == 'buku'){ 
            $edit = ['judul'=>'','pengarang'=>'','stok'=>''];
            if($id_edit > 0) $edit = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM buku WHERE id=$id_edit"));
        ?>
            <?php if($role == 'admin'): ?>
                <div class="mb-10 bg-white p-6 neo-brutal">
                    <div class="flex justify-between mb-4 items-center">
                        <h3 class="font-black italic uppercase text-xl"><?= $id_edit > 0 ? '📝 Edit Buku' : '➕ Tambah Buku' ?></h3>
                        <?php if($id_edit > 0): ?> <a href="?menu=buku" class="bg-red-500 text-white px-3 py-1 border-2 border-black font-bold">+ BATAL EDIT</a> <?php endif; ?>
                    </div>
                    <form method="post" class="flex gap-4">
                        <input name="judul" value="<?= $edit['judul'] ?>" placeholder="Judul" class="p-3 border-2 border-black font-bold w-full" required>
                        <input name="pengarang" value="<?= $edit['pengarang'] ?>" placeholder="Pengarang" class="p-3 border-2 border-black font-bold w-full" required>
                        <input name="stok" type="number" value="<?= $edit['stok'] ?>" class="p-3 border-2 border-black font-bold w-24" required>
                        <button name="save_buku" class="btn-yellow px-10">SIMPAN</button>
                    </form>
                </div>
            <?php endif; ?>

            <div class="bg-white p-8 neo-brutal">
                <div class="flex justify-between items-center mb-8">
                    <h3 class="text-3xl font-black italic uppercase">Katalog Buku</h3>
                    <form method="get" class="flex gap-2">
                        <input type="hidden" name="menu" value="buku">
                        <input name="s" value="<?= $_GET['s']??'' ?>" placeholder="Cari buku..." class="p-3 border-2 border-black font-bold outline-none">
                        <button class="bg-black text-white px-6 border-2 border-black font-black uppercase">Cari</button>
                    </form>
                </div>
                <table class="w-full text-left">
                    <thead class="border-b-4 border-black text-sm uppercase">
                        <tr><th class="pb-4">Buku</th><th>Stok</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y-2 divide-black">
                        <?php 
                        $s = isset($_GET['s']) ? mysqli_real_escape_string($conn, $_GET['s']) : '';
                        $qb = mysqli_query($conn, "SELECT * FROM buku WHERE judul LIKE '%$s%' OR pengarang LIKE '%$s%'");
                        while($b = mysqli_fetch_assoc($qb)){ ?>
                        <tr>
                            <td class="py-5 font-black uppercase"><?= $b['judul'] ?><br><span class="text-xs text-gray-500"><?= $b['pengarang'] ?></span></td>
                            <td class="font-black text-xl"><?= $b['stok'] ?></td>
                            <td class="text-center">
                                <?php if($role == 'admin'): ?>
                                    <a href="?menu=buku&id_edit=<?= $b['id'] ?>" class="inline-block p-2 bg-blue-400 border-2 border-black mr-1"><i class="fas fa-edit"></i></a>
                                    <a href="?menu=buku&action=hapus_buku&id=<?= $b['id'] ?>" class="inline-block p-2 bg-red-400 border-2 border-black" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i></a>
                                <?php elseif($b['stok'] > 0): ?>
                                    <a href="?menu=buku&action=pinjam&id=<?= $b['id'] ?>" class="btn-yellow px-6 py-2">PINJAM</a>
                                <?php else: ?> <span class="text-red-500 font-black italic">HABIS</span> <?php endif; ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        <?php } elseif($menu == 'anggota' && $role == 'admin'){ 
            $edit_u = ['nama'=>'','username'=>'','password'=>'','role'=>'peminjam'];
            if($id_edit > 0) $edit_u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$id_edit"));
        ?>
            <div class="mb-10 bg-white p-6 neo-brutal">
                <h3 class="font-black italic uppercase text-xl mb-4"><?= $id_edit > 0 ? 'Edit User' : 'Tambah User' ?></h3>
                <form method="post" class="grid grid-cols-5 gap-4">
                    <input name="nama" value="<?= $edit_u['nama'] ?>" placeholder="Nama" class="p-3 border-2 border-black font-bold" required>
                    <input name="username" value="<?= $edit_u['username'] ?>" placeholder="User" class="p-3 border-2 border-black font-bold" required>
                    <input name="password" value="<?= $edit_u['password'] ?>" placeholder="Pass" class="p-3 border-2 border-black font-bold" required>
                    <select name="role" class="p-3 border-2 border-black font-bold bg-white"><option value="peminjam" <?= $edit_u['role']=='peminjam'?'selected':'' ?>>Peminjam</option><option value="admin" <?= $edit_u['role']=='admin'?'selected':'' ?>>Admin</option></select>
                    <button name="save_anggota" class="btn-yellow">SIMPAN</button>
                </form>
            </div>
            <div class="bg-white p-8 neo-brutal">
                <div class="flex justify-between items-center mb-8">
                    <h3 class="text-3xl font-black italic uppercase">Data Anggota</h3>
                    <form method="get" class="flex gap-2">
                        <input type="hidden" name="menu" value="anggota">
                        <input name="s" value="<?= $_GET['s']??'' ?>" placeholder="Cari nama..." class="p-3 border-2 border-black font-bold outline-none">
                        <button class="bg-black text-white px-6 border-2 border-black font-black uppercase">Cari</button>
                    </form>
                </div>
                <table class="w-full text-left">
                    <thead class="border-b-4 border-black text-sm uppercase"><tr><th>Nama</th><th>User</th><th>Role</th><th class="text-center">Aksi</th></tr></thead>
                    <tbody class="divide-y-2 divide-black">
                        <?php 
                        $s = isset($_GET['s']) ? mysqli_real_escape_string($conn, $_GET['s']) : '';
                        $qa = mysqli_query($conn, "SELECT * FROM users WHERE nama LIKE '%$s%'");
                        while($u = mysqli_fetch_assoc($qa)){ ?>
                        <tr>
                            <td class="py-5 font-black uppercase"><?= $u['nama'] ?></td>
                            <td class="font-bold text-gray-500 italic">@<?= $u['username'] ?></td>
                            <td><span class="px-3 py-1 border-2 border-black font-black text-xs uppercase bg-green-400"><?= $u['role'] ?></span></td>
                            <td class="text-center">
                                <a href="?menu=anggota&id_edit=<?= $u['id'] ?>" class="inline-block p-2 bg-blue-400 border-2 border-black mr-1"><i class="fas fa-edit"></i></a>
                                <a href="?menu=anggota&action=hapus_anggota&id=<?= $u['id'] ?>" class="inline-block p-2 bg-red-400 border-2 border-black" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i></a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        <?php } elseif($menu == 'transaksi'){ ?>
            <div class="bg-white p-8 neo-brutal">
                <div class="flex justify-between items-center mb-8">
                    <h3 class="text-3xl font-black italic uppercase">Riwayat Pinjaman</h3>
                    <form method="get" class="flex gap-2">
                        <input type="hidden" name="menu" value="transaksi">
                        <input name="s" value="<?= $_GET['s']??'' ?>" placeholder="Cari riwayat..." class="p-3 border-2 border-black font-bold outline-none">
                        <button class="bg-black text-white px-6 border-2 border-black font-black uppercase">Cari</button>
                    </form>
                </div>
                <table class="w-full text-left">
                    <thead class="border-b-4 border-black text-sm uppercase">
                        <tr><th>Buku</th><th>Peminjam</th><th>Pinjam</th><th>Kembali</th><th>Status</th>
                        <?php if($role == 'admin'): ?> <th class="text-center">Aksi</th> <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-black">
                        <?php 
                        $s = isset($_GET['s']) ? mysqli_real_escape_string($conn, $_GET['s']) : '';
                        $f = ($role == 'admin') ? "" : "AND user_id = ".$_SESSION['id'];
                        $qt = mysqli_query($conn, "SELECT transaksi.*, buku.judul, users.nama FROM transaksi 
                                JOIN buku ON transaksi.buku_id = buku.id JOIN users ON transaksi.user_id = users.id 
                                WHERE (buku.judul LIKE '%$s%' OR users.nama LIKE '%$s%') $f ORDER BY id DESC");
                        while($t = mysqli_fetch_assoc($qt)){ ?>
                        <tr>
                            <td class="py-5 font-black uppercase"><?= $t['judul'] ?></td>
                            <td class="font-bold text-gray-500 uppercase text-xs"><?= $t['nama'] ?></td>
                            
                            <td class="font-bold text-xs"><?= date('d/m/Y', strtotime($t['tgl_pinjam'])) ?></td>
                            
                            <td class="font-bold text-blue-600 text-xs italic">
                                <?= ($t['tgl_kembali'] && $t['tgl_kembali'] != '0000-00-00 00:00:00') ? date('d/m/Y', strtotime($t['tgl_kembali'])) : '---' ?>
                            </td>

                            <td><span class="px-2 py-1 border-2 border-black font-black text-[10px] uppercase <?= $t['status']=='dipinjam'?'bg-yellow-400':'bg-green-400' ?>"><?= $t['status'] ?></span></td>
                            <?php if($role == 'admin'): ?>
                                <td class="text-center">
                                    <?php if($t['status'] == 'dipinjam'): ?>
                                        <a href="?menu=transaksi&action=kembali&id=<?= $t['id'] ?>" class="btn-yellow px-4 py-1 text-[10px]">KEMBALI</a>
                                    <?php else: ?> <i class="fas fa-check-circle text-green-600 text-xl"></i> <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        <?php } elseif($menu == 'dashboard'){ ?>
            <div class="bg-yellow-400 p-20 neo-brutal text-center">
                <h1 class="text-6xl font-black uppercase italic">HALO, <?= $_SESSION['nama'] ?>!</h1>
                <p class="text-xl font-bold mt-5 p-4 bg-white border-4 border-black inline-block uppercase">Mari budayakan membaca untuk masa depan yang lebih baik.</p>
            </div>
        <?php } ?>
    </main>

</body>
</html>