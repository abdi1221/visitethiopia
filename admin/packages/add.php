<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$error = '';
$title = '';
$description = '';
$price = '';
$duration = '';
$status = 'active';
$selectedAdventures = [];
$selectedDestinations = [];

// Load adventures and destinations for many-to-many checkboxes
$allAdventures = [];
$allDestinations = [];
try {
    $allAdventures = $dbconnection->query('SELECT id, title, location FROM adventures ORDER BY title ASC')->fetchAll();
} catch (PDOException $e) {
    $allAdventures = [];
}
try {
    $allDestinations = $dbconnection->query('SELECT id, name, region FROM destinations ORDER BY name ASC')->fetchAll();
} catch (PDOException $e) {
    $allDestinations = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $duration = trim($_POST['duration'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $selectedAdventures = is_array($_POST['adventures'] ?? null) ? $_POST['adventures'] : [];
    $selectedDestinations = is_array($_POST['destinations'] ?? null) ? $_POST['destinations'] : [];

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
        $imageName = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['image'], 'packages');
            if (!$upload['success']) {
                $error = $upload['error'];
            } else {
                $imageName = $upload['filename'];
            }
        }

        if ($error === '') {
            try {
                $dbconnection->beginTransaction();

                $sql = 'INSERT INTO packages (title, description, price, duration, image, status)
                        VALUES (:title, :description, :price, :duration, :image, :status)';
                $statement = $dbconnection->prepare($sql);
                $statement->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':price' => number_format((float)$price, 2, '.', ''),
                    ':duration' => $duration,
                    ':image' => $imageName,
                    ':status' => $status,
                ]);

                $newPackageId = (int)$dbconnection->lastInsertId();

                // Save many-to-many relations (if junction tables exist)
                try {
                    sync_package_relations($dbconnection, $newPackageId, $selectedAdventures, 'package_adventures', 'adventure_id');
                    sync_package_relations($dbconnection, $newPackageId, $selectedDestinations, 'package_destinations', 'destination_id');
                } catch (PDOException $e) {
                    // Junction tables may not be imported yet
                }

                $dbconnection->commit();
                set_flash('success', 'Package added successfully!');
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                if ($dbconnection->inTransaction()) {
                    $dbconnection->rollBack();
                }
                delete_uploaded_image($imageName, 'packages');
                $error = 'Unable to save the package. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add New Package';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Add New Package</h3>
    <p class="text-muted mb-0">Enter the details of your new tour package.</p>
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
                       placeholder="Example: Bale Mountains Trekking"
                       value="<?= e($title) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4"
                          placeholder="Enter package description..." required><?= e($description) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Price (<?= e(CURRENCY_SYMBOL) ?>)</label>
                    <input type="number" name="price" class="form-control"
                           min="0" step="0.01" value="<?= e((string)$price) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Duration</label>
                    <input type="text" name="duration" class="form-control"
                           placeholder="Example: 5 Days" value="<?= e($duration) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Package Image</label>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">JPG, PNG or WEBP. Maximum size: 2MB.</small>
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
                                           <?= in_array((string)$did, array_map('strval', $selectedDestinations), true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="dest<?= $did ?>">
                                        <?= e($dest['name']) ?> <small class="text-muted">(<?= e($dest['region']) ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted">No destinations added yet.</small>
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
                                           <?= in_array((string)$aid, array_map('strval', $selectedAdventures), true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="adv<?= $aid ?>">
                                        <?= e($adv['title']) ?> <small class="text-muted">(<?= e($adv['location']) ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <small class="text-muted">No adventures added yet.</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Save Package
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
