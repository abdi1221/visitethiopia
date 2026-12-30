<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('danger', 'Invalid adventure ID.');
    header('Location: index.php');
    exit();
}

$statement = $dbconnection->prepare('SELECT * FROM adventures WHERE id = :id');
$statement->execute([':id' => $id]);
$adventure = $statement->fetch();

if (!$adventure) {
    set_flash('danger', 'Adventure not found.');
    header('Location: index.php');
    exit();
}

$error = '';
$oldImage = $adventure['image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $difficulty = $_POST['difficulty'] ?? '';
    $duration = trim($_POST['duration'] ?? '');
    $price = $_POST['price'] ?? '';
    $status = $_POST['status'] ?? '';
    $newImage = $oldImage;

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif (
        $title === '' ||
        $description === '' ||
        $location === '' ||
        $duration === '' ||
        !is_numeric($price) ||
        (float)$price < 0 ||
        !in_array($difficulty, ['Easy', 'Moderate', 'Hard'], true) ||
        !in_array($status, ['active', 'inactive'], true)
    ) {
        $error = 'Please enter valid information in all required fields.';
    } else {
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['image'], 'adventures');
            if (!$upload['success']) {
                $error = $upload['error'];
            } else {
                $newImage = $upload['filename'];
            }
        }

        if ($error === '') {
            try {
                $sql = 'UPDATE adventures SET
                        title = :title,
                        description = :description,
                        location = :location,
                        difficulty = :difficulty,
                        duration = :duration,
                        price = :price,
                        image = :image,
                        status = :status
                        WHERE id = :id';
                $statement = $dbconnection->prepare($sql);
                $statement->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':location' => $location,
                    ':difficulty' => $difficulty,
                    ':duration' => $duration,
                    ':price' => number_format((float)$price, 2, '.', ''),
                    ':image' => $newImage,
                    ':status' => $status,
                    ':id' => $id,
                ]);

                if ($newImage !== $oldImage) {
                    delete_uploaded_image($oldImage, 'adventures');
                }

                set_flash('success', 'Adventure updated successfully!');
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                if ($newImage !== $oldImage) {
                    delete_uploaded_image($newImage, 'adventures');
                }
                $error = 'Database error. The adventure could not be updated.';
            }
        }
    }

    $adventure['title'] = $title;
    $adventure['description'] = $description;
    $adventure['location'] = $location;
    $adventure['difficulty'] = $difficulty;
    $adventure['duration'] = $duration;
    $adventure['price'] = $price;
    $adventure['status'] = $status;
    $adventure['image'] = $oldImage;
}

$imgUrl = upload_url($adventure['image'] ?? '', 'adventures');
$pageTitle = 'Edit Adventure';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Edit Adventure</h3>
    <p class="text-muted mb-0">Update adventure activity details.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Adventure Information</h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">Adventure Name</label>
                <input type="text" name="title" class="form-control"
                       value="<?= e($adventure['title']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4" required><?= e($adventure['description']) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control"
                           value="<?= e($adventure['location']) ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Difficulty</label>
                    <select name="difficulty" class="form-select">
                        <option value="Easy" <?= $adventure['difficulty'] === 'Easy' ? 'selected' : '' ?>>Easy</option>
                        <option value="Moderate" <?= $adventure['difficulty'] === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                        <option value="Hard" <?= $adventure['difficulty'] === 'Hard' ? 'selected' : '' ?>>Hard</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Duration</label>
                    <input type="text" name="duration" class="form-control"
                           value="<?= e($adventure['duration']) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Price (<?= e(CURRENCY_SYMBOL) ?>)</label>
                    <input type="number" name="price" class="form-control"
                           step="0.01" min="0" value="<?= e((string)$adventure['price']) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $adventure['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $adventure['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label d-block">Current Image</label>
                <?php if ($imgUrl !== ''): ?>
                    <img src="<?= e($imgUrl) ?>" class="preview-thumb mb-2" alt="Current adventure image">
                <?php else: ?>
                    <p class="text-muted small mb-2">No image available.</p>
                <?php endif; ?>

                <label class="form-label d-block">Choose New Image (Optional)</label>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">JPG, PNG or WEBP. Maximum 2 MB.</small>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-arrow-repeat"></i> Update Adventure
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
