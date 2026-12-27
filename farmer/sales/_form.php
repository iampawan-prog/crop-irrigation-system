<?php if ($errors): ?>
  <div class="alert alert-danger py-2 small">
    <?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="" novalidate>
  <?= csrfField() ?>
  <?php if ($mode === 'edit'): ?>
    <input type="hidden" name="sale_id" value="<?= (int) $saleId ?>">
  <?php endif; ?>
  <div class="row g-3">
    <div class="col-md-6">
      <label for="saleProduct" class="form-label">Crop / product *</label>
      <div class="product-autocomplete" data-type="sale" data-suggestions-url="<?= basePath() ?>/ajax/products.php">
        <input type="text" id="saleProduct" name="product_name" class="form-control" autocomplete="off" required maxlength="120"
               placeholder="Start typing a product name"
               data-product-input data-selected-id="<?= (int) $values['product_id'] ?>"
               value="<?= h($values['product_name']) ?>"
               aria-autocomplete="list" aria-expanded="false">
        <input type="hidden" name="product_id" value="<?= (int) $values['product_id'] ?>" data-product-id>
        <div class="product-suggestions" role="listbox" hidden></div>
        <div class="form-text" data-product-status aria-live="polite">Type to search saved products.</div>
      </div>
    </div>
    <div class="col-md-6">
      <label for="saleDate" class="form-label">Sale date *</label>
      <input type="date" id="saleDate" name="sale_date" class="form-control" required value="<?= h($values['sale_date']) ?>">
    </div>
    <div class="col-md-6">
      <label for="saleBuyer" class="form-label">Buyer name</label>
      <input type="text" id="saleBuyer" name="buyer_name" class="form-control" maxlength="120" placeholder="Market, trader, or customer" value="<?= h($values['buyer_name'] ?? '') ?>">
    </div>
    <div class="col-md-4">
      <label for="saleQuantity" class="form-label">Quantity *</label>
      <input type="number" id="saleQuantity" name="quantity" class="form-control" min="0.001" step="0.001" required
             value="<?= h($values['quantity']) ?>" data-calc-quantity>
    </div>
    <div class="col-md-4">
      <label for="saleUnit" class="form-label">Measurement unit *</label>
      <input type="text" id="saleUnit" name="unit" class="form-control" maxlength="30" required
             placeholder="kg, crate, bunch..." value="<?= h($values['unit']) ?>">
    </div>
    <div class="col-md-4">
      <label for="saleCostPrice" class="form-label">Cost price per unit *</label>
      <input type="number" id="saleCostPrice" name="cost_price" class="form-control" min="0" step="0.01" required
             value="<?= h($values['cost_price']) ?>" data-calc-cost>
    </div>
    <div class="col-md-6">
      <label for="saleSellingPrice" class="form-label">Selling price per unit *</label>
      <input type="number" id="saleSellingPrice" name="selling_price" class="form-control" min="0" step="0.01" required
             value="<?= h($values['selling_price']) ?>" data-calc-selling>
    </div>
    <div class="col-md-6">
      <div class="border rounded p-3 h-100 bg-light">
        <div class="small text-muted">Calculated totals</div>
        <div>Total cost: <strong data-total-cost>0.00</strong></div>
        <div>Total revenue: <strong data-total-revenue>0.00</strong></div>
        <div>Profit/loss: <strong data-total-profit>0.00</strong></div>
      </div>
    </div>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $mode === 'edit' ? 'Save changes' : 'Save sale' ?></button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
