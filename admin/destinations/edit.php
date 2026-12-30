<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('danger', 'Invalid destination ID.');
    header('Location: index.php');
    exit();
}

$statement = $dbconnection->prepare('SELECT * FROM destinations WHERE id = :id');
$statement->execute([':id' => $id]);
$destination = $statement->fetch();

if (!$destination) {
    set_flash('danger', 'Destination not found.');
    header('Location: index.php');
    exit();
}

$error = '';
$oldImage = $destination['image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? '';
    $newImage = $oldImage;

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($name === '' || $region === '' || $description === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!in_array($status, ['active', 'inactive'], true)) {
        $error = 'Invalid destination status.';
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['image'], 'destinations');
            if (!$upload['success']) {
                $error = $upload['error'];
            } else {
                $newImage = $upload['filename'];
            }
        }

        if ($error === '') {
            try {
                $sql = 'UPDATE destinations SET
                        name = :name,
                        region = :region,
                        description = :description,
                        image = :image,
                        status = :status
                        WHERE id = :id';
                $statement = $dbconnection->prepare($sql);
                $statement->execute([
                    ':name' => $name,
                    ':region' => $region,
                    ':description' => $description,
                    ':image' => $newImage,
                    ':status' => $status,
                    ':id' => $id,
                ]);

                if ($newImage !== $oldImage) {
                    delete_uploaded_image($oldImage, 'destinations');
                }

                set_flash('success', 'Destination updated successfully!');
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                if ($newImage !== $oldImage) {
                    delete_uploaded_image($newImage, 'destinations');
                }
                $error = 'Database error. Unable to update destination.';
            }
        }
    }

    $destination['name'] = $name;
    $destination['region'] = $region;
    $destination['description'] = $description;
    $destination['status'] = $status;
    $destination['image'] = $oldImage;
}

$imgUrl = upload_url($destination['image'] ?? '', 'destinations');
$pageTitle = 'Edit Destination';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Edit Destination</h3>
    <p class="text-muted mb-0">Update destination details and image.</p>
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
                           value="<?= e($destination['name']) ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Region</label>
                    <input type="text" name="region" class="form-control"
                           value="<?= e($destination['region']) ?>" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="5" required><?= e($destination['description']) ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label d-block">Current Destination Image</label>
                <?php if ($imgUrl !== ''): ?>
                    <img src="<?= e($imgUrl) ?>" class="preview-thumb mb-2" alt="Current destination image">
                <?php else: ?>
                    <p class="text-muted small mb-2">No image uploaded.</p>
                <?php endif; ?>

                <label class="form-label d-block">Choose New Image (Optional)</label>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">Leave empty to keep the current image. Maximum size: 2MB.</small>
            </div>

            <div class="mb-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="active" <?= $destination['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $destination['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-arrow-repeat"></i> Update Destination
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
