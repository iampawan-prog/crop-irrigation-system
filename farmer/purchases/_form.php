<?php if ($errors): ?>
  <div class="alert alert-danger py-2 small">
    <?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<form method="post" action="" novalidate>
  <?= csrfField() ?>
  <?php if ($mode === 'edit'): ?>
    <input type="hidden" name="purchase_id" value="<?= (int) $purchaseId ?>">
  <?php endif; ?>
  <div class="row g-3">
    <div class="col-md-6">
      <label for="purchaseCategory" class="form-label">Category *</label>
      <select id="purchaseCategory" name="category" class="form-select" required data-category-input>
        <option value="">Select a category</option>
        <?php foreach ($categories as $option): ?>
          <option value="<?= h($option) ?>" <?= $values['category'] === $option ? 'selected' : '' ?>><?= h($option) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label for="purchaseProduct" class="form-label">Product *</label>
      <div class="product-autocomplete" data-type="purchase" data-suggestions-url="<?= basePath() ?>/ajax/products.php">
        <input type="text" id="purchaseProduct" class="form-control" autocomplete="off" required maxlength="120"
               placeholder="Choose a category, then search"
               data-product-input data-selected-id="<?= (int) $values['product_id'] ?>"
               value="<?= h($values['product_name']) ?>"
               aria-autocomplete="list" aria-expanded="false">
        <input type="hidden" name="product_id" value="<?= (int) $values['product_id'] ?>" data-product-id>
        <div class="product-suggestions" role="listbox" hidden></div>
        <div class="form-text" data-product-status aria-live="polite">Select a category to search saved products.</div>
      </div>
    </div>
    <div class="col-md-4">
      <label for="purchaseQuantity" class="form-label">Quantity *</label>
      <input type="number" id="purchaseQuantity" name="quantity" class="form-control" min="0.001" step="0.001" required
             value="<?= h($values['quantity']) ?>" data-calc-quantity>
    </div>
    <div class="col-md-4">
      <label for="purchaseUnit" class="form-label">Measurement unit *</label>
      <input type="text" id="purchaseUnit" name="unit" class="form-control" maxlength="30" required
             placeholder="kg, litre, bag..." value="<?= h($values['unit']) ?>">
    </div>
    <div class="col-md-4">
      <label for="purchasePrice" class="form-label">Price per unit *</label>
      <input type="number" id="purchasePrice" name="price_per_unit" class="form-control" min="0" step="0.01" required
             value="<?= h($values['price_per_unit']) ?>" data-calc-price>
    </div>
    <div class="col-md-6">
      <label for="purchaseDate" class="form-label">Purchase date *</label>
      <input type="date" id="purchaseDate" name="purchase_date" class="form-control" required value="<?= h($values['purchase_date']) ?>">
    </div>
    <div class="col-md-6">
      <label for="supplierName" class="form-label">Supplier name</label>
      <input type="text" id="supplierName" name="supplier_name" class="form-control" maxlength="150"
             value="<?= h($values['supplier_name']) ?>">
    </div>
    <div class="col-12">
      <label for="purchaseNotes" class="form-label">Notes</label>
      <textarea id="purchaseNotes" name="notes" class="form-control" rows="3"><?= h($values['notes']) ?></textarea>
    </div>
    <div class="col-12">
      <div class="border rounded p-3 bg-light">Total purchase amount: <strong data-total-amount>0.00</strong></div>
    </div>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= $mode === 'edit' ? 'Save changes' : 'Save purchase' ?></button>
    <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>
