<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('danger', 'Invalid package ID.');
    header('Location: index.php');
    exit();
}

$statement = $dbconnection->prepare('SELECT * FROM packages WHERE id = :id');
$statement->execute([':id' => $id]);
$package = $statement->fetch();

if (!$package) {
    set_flash('danger', 'Package not found.');
    header('Location: index.php');
    exit();
}

// Load available and currently linked adventures/destinations
$allAdventures = [];
$allDestinations = [];
$selectedAdventures = [];
$selectedDestinations = [];

try {
    $allAdventures = $dbconnection->query('SELECT id, title, location FROM adventures ORDER BY title ASC')->fetchAll();
    $selectedAdventures = get_package_relation_ids($dbconnection, $id, 'package_adventures', 'adventure_id');
} catch (PDOException $e) {
    // Optional if junction table is not created yet
}
try {
    $allDestinations = $dbconnection->query('SELECT id, name, region FROM destinations ORDER BY name ASC')->fetchAll();
    $selectedDestinations = get_package_relation_ids($dbconnection, $id, 'package_destinations', 'destination_id');
} catch (PDOException $e) {
    // Optional if junction table is not created yet
}

$error = '';
$oldImage = $package['image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $duration = trim($_POST['duration'] ?? '');
    $status = $_POST['status'] ?? '';
    $selectedAdventures = is_array($_POST['adventures'] ?? null) ? array_map('intval', $_POST['adventures']) : [];
    $selectedDestinations = is_array($_POST['destinations'] ?? null) ? array_map('intval', $_POST['destinations']) : [];
    $newImage = $oldImage;

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif (
        $title === '' ||
        $description === '' ||
        $duration === '' ||
        !is_numeric($price) ||
        (float)$price < 0
    ) {
        $error = 'Please enter valid package information in all required fields.';
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = 'Invalid package status.';
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['image'], 'packages');
            if (!$upload['success']) {
                $error = $upload['error'];
            } else {
                $newImage = $upload['filename'];
            }
        }

        if ($error === '') {
            try {
                $dbconnection->beginTransaction();

                $sql = 'UPDATE packages SET
                        title = :title,
                        description = :description,
                        price = :price,
                        duration = :duration,
                        image = :image,
                        status = :status
                        WHERE id = :id';
                $statement = $dbconnection->prepare($sql);
                $statement->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':price' => number_format((float)$price, 2, '.', ''),
                    ':duration' => $duration,
                    ':image' => $newImage,
                    ':status' => $status,
                    ':id' => $id,
                ]);

                try {
                    sync_package_relations($dbconnection, $id, $selectedAdventures, 'package_adventures', 'adventure_id');
                    sync_package_relations($dbconnection, $id, $selectedDestinations, 'package_destinations', 'destination_id');
                } catch (PDOException $e) {
                    // Junction tables may not exist yet
                }

                $dbconnection->commit();

                if ($newImage !== $oldImage) {
                    delete_uploaded_image($oldImage, 'packages');
                }

                set_flash('success', 'Package updated successfully!');
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                if ($dbconnection->inTransaction()) {
                    $dbconnection->rollBack();
                }
                if ($newImage !== $oldImage) {
                    delete_uploaded_image($newImage, 'packages');
                }
                $error = 'Unable to update the package. Please try again.';
            }
        }
    }

    // Preserve entered values if validation fails
    $package['title'] = $title;
    $package['description'] = $description;
    $package['price'] = $price;
    $package['duration'] = $duration;
    $package['status'] = $status;
    $package['image'] = $oldImage;
}

$imgUrl = upload_url($package['image'] ?? '', 'packages');
$pageTitle = 'Edit Package';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Edit Package</h3>
    <p class="text-muted mb-0">Update your tour package information and linked destinations/adventures.</p>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Package Information</h5>
    </div>

    <div class="card-body">
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">Package Name</label>
                <input type="text" name="title" class="form-control"
                       value="<?= e($package['title']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4" required><?= e($package['description']) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Price (<?= e(CURRENCY_SYMBOL) ?>)</label>
                    <input type="number" name="price" class="form-control"
                           min="0" step="0.01" value="<?= e((string)$package['price']) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Duration</label>
                    <input type="text" name="duration" class="form-control"
                           value="<?= e($package['duration']) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $package['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $package['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label d-block">Current Package Image</label>
                <?php if ($imgUrl !== ''): ?>
                    <img src="<?= e($imgUrl) ?>" class="preview-thumb mb-2" alt="Current package image">
                <?php else: ?>
                    <p class="text-muted small mb-2">No image uploaded.</p>
                <?php endif; ?>

                <label class="form-label d-block">Choose New Image (Optional)</label>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">Leave empty to keep the current image. Maximum size: 2MB.</small>
            </div>

            <div class="row mb-4">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="form-label fw-semibold">Included Destinations (Optional)</label>
                    <div class="relation-checklist">
                        <?php if (!empty($allDestinations)): ?>
                            <?php foreach ($allDestinations as $dest): ?>
                                <?php $did = (int)$dest['id']; ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           name="destinations[]" value="<?= $did ?>" id="dest<?= $did ?>"
                                           <?= in_array($did, $selectedDestinations, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="dest<?= $did ?>">
                                        <?= e($dest['name']) ?> <small class="text-muted">(<?= e($dest['region']) ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted">No destinations available.</small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Included Adventures (Optional)</label>
                    <div class="relation-checklist">
                        <?php if (!empty($allAdventures)): ?>
                            <?php foreach ($allAdventures as $adv): ?>
                                <?php $aid = (int)$adv['id']; ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                           name="adventures[]" value="<?= $aid ?>" id="adv<?= $aid ?>"
                                           <?= in_array($aid, $selectedAdventures, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="adv<?= $aid ?>">
                                        <?= e($adv['title']) ?> <small class="text-muted">(<?= e($adv['location']) ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted">No adventures available.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-arrow-repeat"></i> Update Package
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
