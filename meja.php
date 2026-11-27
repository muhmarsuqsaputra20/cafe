<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar Meja</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Daftar Meja</h1>
    <p>Pilih meja untuk membuka menu</p>
  </header>

  <div class="daftar-meja">
    <?php for ($i = 1; $i <= 10; $i++) : ?>
      <a href="menu.php?meja=<?= $i ?>">Meja <?= $i ?></a>
    <?php endfor; ?>
  </div>
</body>
</html>