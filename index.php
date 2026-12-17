<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
startSecureSession();

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

$adminName = (string)($_SESSION['admin_username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Product Inventory System</title>
  <link rel="stylesheet" href="./assets/css/bootstrap.min.css">
  <link rel="stylesheet" href="./assets/css/dataTables.bootstrap5.min.css">
</head>
<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
      <span class="navbar-brand mb-0 h1">Product Inventory System</span>
      <div class="d-flex align-items-center gap-3">
        <span class="text-light small">Signed in as <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong></span>
        <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
      </div>
    </div>
  </nav>

  <main class="container-fluid px-4">
    <div id="alertBox" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0">
      <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h5 mb-0">Products</h2>
        <button type="button" class="btn btn-primary btn-sm" id="btnAddProduct">Add Product</button>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="productsTable" class="table table-striped table-bordered align-middle w-100">
            <thead class="table-light">
              <tr>
                <th>Image</th>
                <th>SKU</th>
                <th>Name</th>
                <th>Category</th>
                <th>Brand</th>
                <th>Price</th>
                <th>Stock Qty</th>
                <th>Reorder Level</th>
                <th>Status</th>
                <th>Supplier</th>
                <th>Notes</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </main>

  <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <form id="productForm" enctype="multipart/form-data" novalidate>
          <div class="modal-header">
            <h5 class="modal-title" id="productModalLabel">Add Product</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" id="productId" name="id">

            <div class="row g-3">
              <div class="col-md-6">
                <label for="sku" class="form-label">SKU *</label>
                <input type="text" class="form-control" id="sku" name="sku" maxlength="40" required>
              </div>
              <div class="col-md-6">
                <label for="name" class="form-label">Product Name *</label>
                <input type="text" class="form-control" id="name" name="name" maxlength="120" required>
              </div>

              <div class="col-md-6">
                <label for="category" class="form-label">Category *</label>
                <input type="text" class="form-control" id="category" name="category" maxlength="80" required>
              </div>
              <div class="col-md-6">
                <label for="brand" class="form-label">Brand *</label>
                <input type="text" class="form-control" id="brand" name="brand" maxlength="80" required>
              </div>

              <div class="col-md-4">
                <label for="price" class="form-label">Price *</label>
                <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" required>
              </div>
              <div class="col-md-4">
                <label for="stock_qty" class="form-label">Stock Qty *</label>
                <input type="number" step="1" min="0" class="form-control" id="stock_qty" name="stock_qty" required>
              </div>
              <div class="col-md-4">
                <label for="reorder_level" class="form-label">Reorder Level *</label>
                <input type="number" step="1" min="0" class="form-control" id="reorder_level" name="reorder_level" required>
              </div>

              <div class="col-md-6">
                <label for="status" class="form-label">Status *</label>
                <select class="form-select" id="status" name="status" required>
                  <option value="In Stock">In Stock</option>
                  <option value="Low Stock">Low Stock</option>
                  <option value="Out of Stock">Out of Stock</option>
                </select>
              </div>
              <div class="col-md-6">
                <label for="supplier" class="form-label">Supplier *</label>
                <input type="text" class="form-control" id="supplier" name="supplier" maxlength="100" required>
              </div>

              <div class="col-md-6">
                <label for="notes" class="form-label">Notes</label>
                <input type="text" class="form-control" id="notes" name="notes" maxlength="255">
              </div>
              <div class="col-md-6">
                <label for="image" class="form-label" id="imageLabel">Product Image *</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                <div class="form-text">Max 2 MB (JPG, PNG, WebP, GIF)</div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary" id="btnSaveProduct">Save Product</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="./assets/js/jquery-3.7.1.min.js"></script>
  <script src="./assets/js/bootstrap.bundle.min.js"></script>
  <script src="./assets/js/jquery.dataTables.min.js"></script>
  <script src="./assets/js/dataTables.bootstrap5.min.js"></script>
  <script>
    $(function () {
      const modalEl = document.getElementById('productModal');
      const productModal = new bootstrap.Modal(modalEl);

      function showAlert(type, message) {
        const $box = $('#alertBox');
        $box
          .removeClass('d-none alert-success alert-danger alert-warning')
          .addClass('alert-' + type)
          .text(message);
      }

      function escapeHtml(str) {
        return $('<div>').text(str ?? '').html();
      }

      const table = $('#productsTable').DataTable({
        ajax: {
          url: './api/products_list.php',
          dataSrc: function (json) {
            if (!json || !json.success) {
              showAlert('danger', (json && json.message) || 'Failed to load products.');
              return [];
            }
            return json.data || [];
          },
          error: function (xhr) {
            if (xhr.status === 401) {
              window.location.href = 'login.php';
              return;
            }
            showAlert('danger', 'Server error while loading products.');
          }
        },
        columns: [
          {
            data: 'id',
            orderable: false,
            searchable: false,
            render: function (id, type, row) {
              const altText = escapeHtml(row.name || 'Product');
              return '<img src="./api/product_image.php?id=' + encodeURIComponent(id) + '&t=' + Date.now() + '" alt="' + altText + '" width="48" height="48" class="rounded object-fit-cover">';
            }
          },
          { data: 'sku', render: escapeHtml },
          { data: 'name', render: escapeHtml },
          { data: 'category', render: escapeHtml },
          { data: 'brand', render: escapeHtml },
          {
            data: 'price',
            render: function (val) {
              const num = parseFloat(val || 0);
              return '$' + num.toFixed(2);
            }
          },
          { data: 'stock_qty', render: escapeHtml },
          { data: 'reorder_level', render: escapeHtml },
          { data: 'status', render: escapeHtml },
          { data: 'supplier', render: escapeHtml },
          { data: 'notes', render: escapeHtml },
          {
            data: null,
            orderable: false,
            searchable: false,
            render: function (row) {
              return (
                '<div class="btn-group btn-group-sm" role="group">' +
                  '<button type="button" class="btn btn-outline-primary btn-edit" data-id="' + row.id + '">Edit</button>' +
                  '<button type="button" class="btn btn-outline-danger btn-delete" data-id="' + row.id + '">Delete</button>' +
                '</div>'
              );
            }
          }
        ]
      });

      $('#btnAddProduct').on('click', function () {
        $('#productForm')[0].reset();
        $('#productId').val('');
        $('#productModalLabel').text('Add Product');
        $('#imageLabel').text('Product Image *');
        $('#image').prop('required', true);
        productModal.show();
      });

      $('#productsTable').on('click', '.btn-edit', function () {
        const rowData = table.row($(this).closest('tr')).data();
        if (!rowData) {
          return;
        }
        $('#productForm')[0].reset();
        $('#productId').val(rowData.id);
        $('#sku').val(rowData.sku);
        $('#name').val(rowData.name);
        $('#category').val(rowData.category);
        $('#brand').val(rowData.brand);
        $('#price').val(rowData.price);
        $('#stock_qty').val(rowData.stock_qty);
        $('#reorder_level').val(rowData.reorder_level);
        $('#status').val(rowData.status);
        $('#supplier').val(rowData.supplier);
        $('#notes').val(rowData.notes);
        $('#image').val('').prop('required', false);
        $('#imageLabel').text('Product Image (leave blank to keep current)');
        $('#productModalLabel').text('Edit Product');
        productModal.show();
      });

      $('#productForm').on('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(this);
        $('#btnSaveProduct').prop('disabled', true);

        $.ajax({
          url: './api/product_save.php',
          type: 'POST',
          data: formData,
          processData: false,
          contentType: false,
          dataType: 'json',
          success: function (res) {
            if (res && res.success) {
              productModal.hide();
              showAlert('success', res.message || 'Product saved successfully.');
              table.ajax.reload(null, false);
            } else {
              showAlert('danger', (res && res.message) || 'Could not save product.');
              productModal.hide();
            }
          },
          error: function (xhr) {
            productModal.hide();
            if (xhr.status === 401) {
              window.location.href = 'login.php';
              return;
            }
            const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Request failed while saving product.';
            showAlert('danger', msg);
          },
          complete: function () {
            $('#btnSaveProduct').prop('disabled', false);
          }
        });
      });

      $('#productsTable').on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        if (!id) {
          return;
        }
        if (!confirm('Are you sure you want to delete this product?')) {
          return;
        }

        $.ajax({
          url: './api/product_delete.php',
          type: 'POST',
          data: { id: id },
          dataType: 'json',
          success: function (res) {
            if (res && res.success) {
              showAlert('success', res.message || 'Product deleted.');
              table.ajax.reload(null, false);
            } else {
              showAlert('danger', (res && res.message) || 'Failed to delete product.');
            }
          },
          error: function (xhr) {
            if (xhr.status === 401) {
              window.location.href = 'login.php';
              return;
            }
            const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to delete product.';
            showAlert('danger', msg);
          }
        });
      });
    });
  </script>
</body>
</html>