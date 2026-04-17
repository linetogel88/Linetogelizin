<?php
// block.php - Halaman akses ditolak
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - LINE TOGEL</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(145deg, #f6f9fc, #e6f0f5);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 1rem;
        }
        .card {
            background: rgba(255,255,255,0.7);
            backdrop-filter: blur(10px);
            border-radius: 32px;
            padding: 3rem 2rem;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 20px 40px -12px rgba(0,0,0,0.2);
            border: 1px solid rgba(255,255,255,0.5);
        }
        .icon {
            width: 80px;
            height: 80px;
            background: #fee2e2;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: #dc2626;
            font-size: 2.5rem;
        }
        h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.8rem;
        }
        p {
            color: #475569;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }
        .ip {
            background: #f1f5f9;
            padding: 0.5rem 1rem;
            border-radius: 40px;
            font-family: monospace;
            font-size: 0.9rem;
            color: #0f172a;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon"><i class="fas fa-shield-alt"></i></div>
        <h1>Akses Ditolak</h1>
        <p>Alamat IP Anda tidak terdaftar dalam daftar izin akses. Silakan hubungi administrator.</p>
        <div class="ip">IP Anda: <?php echo $_SERVER['REMOTE_ADDR']; ?></div>
    </div>
    <!-- Font Awesome untuk ikon -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>