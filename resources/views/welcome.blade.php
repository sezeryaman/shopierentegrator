<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopier Ürün Listesi</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container py-5">
    <h1 class="mb-4">Ürün Listesi</h1>
    <table class="table table-bordered table-hover align-middle">
        <thead class="table-dark">
        <tr>
            <th scope="col">Resim</th>
            <th scope="col">Ürün Adı</th>
            <th scope="col">İşlemler</th>
        </tr>
        </thead>
        <tbody>
        <!-- Örnek statik veri, dinamik olarak Shopier API'dan gelecek -->
        <tr>
            <td><img src="https://via.placeholder.com/100" alt="Ürün Resmi" class="img-thumbnail" width="100"></td>
            <td>Örnek Ürün</td>
            <td>
                <button class="btn btn-primary btn-sm">Güncelle</button>
                <button class="btn btn-danger btn-sm">Sil</button>
            </td>
        </tr>
        </tbody>
    </table>
    <a href="#" class="btn btn-success">Yeni Ürün Ekle</a>
</div>
</body>
</html>
