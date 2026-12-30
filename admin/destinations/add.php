<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$error = '';
$name = '';
$region = '';
$description = '';
$status = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($name === '' || $region === '' || $description === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = 'Invalid destination status.';
    } else {
        $imageName = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['image'], 'destinations');
            if (!$upload['success']) {
                $error = $upload['error'];
            } else {
                $imageName = $upload['filename'];
            }
        }

        if ($error === '') {
            try {
                $sql = 'INSERT INTO destinations (name, region, description, image, status)
                        VALUES (:name, :region, :description, :image, :status)';
                $statement = $dbconnection->prepare($sql);
                $statement->execute([
                    ':name' => $name,
                    ':region' => $region,
                    ':description' => $description,
                    ':image' => $imageName,
                    ':status' => $status,
                ]);

                set_flash('success', 'Destination added successfully!');
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                delete_uploaded_image($imageName, 'destinations');
                $error = 'Database error. Unable to save destination.';
            }
        }
    }
}

$pageTitle = 'Add New Destination';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Add New Destination</h3>
    <p class="text-muted mb-0">Add a destination like Lalibela, Simien Mountains, Bale Mountains, or Omo Valley.</p>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Destination Information</h5>
    </div>
    <div class="card-body">
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Destination Name</label>
                    <input type="text" name="name" class="form-control"
                           placeholder="Example: Lalibela"
                           value="<?= e($name) ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Region</label>
                    <input type="text" name="region" class="form-control"
                           placeholder="Example: Amhara"
                           value="<?= e($region) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="5"
                          placeholder="Describe what makes this destination special..." required><?= e($description) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Destination Image</label>
                    <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted">JPG, PNG or WEBP. Maximum size: 2MB.</small>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Save Destination
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
