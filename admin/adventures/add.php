<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$error = '';
$title = '';
$description = '';
$location = '';
$difficulty = 'Easy';
$duration = '';
$price = '';
$status = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $difficulty = $_POST['difficulty'] ?? '';
    $duration = trim($_POST['duration'] ?? '');
    $price = $_POST['price'] ?? '';
    $status = $_POST['status'] ?? '';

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
        $imageName = null;

        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['image'], 'adventures');
            if (!$upload['success']) {
                $error = $upload['error'];
            } else {
                $imageName = $upload['filename'];
            }
        }

        if ($error === '') {
            try {
                $sql = 'INSERT INTO adventures
                        (title, description, location, difficulty, duration, price, image, status)
                        VALUES
                        (:title, :description, :location, :difficulty, :duration, :price, :image, :status)';
                $statement = $dbconnection->prepare($sql);
                $statement->execute([
                    ':title' => $title,
                    ':description' => $description,
                    ':location' => $location,
                    ':difficulty' => $difficulty,
                    ':duration' => $duration,
                    ':price' => number_format((float)$price, 2, '.', ''),
                    ':image' => $imageName,
                    ':status' => $status,
                ]);

                set_flash('success', 'Adventure added successfully!');
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                delete_uploaded_image($imageName, 'adventures');
                $error = 'Database error. The adventure could not be saved.';
            }
        }
    }
}

$pageTitle = 'Add New Adventure';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Add New Adventure</h3>
    <p class="text-muted mb-0">Create a new adventure activity for visitors.</p>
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
                       placeholder="Example: Danakil Depression Expedition"
                       value="<?= e($title) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="4" required><?= e($description) ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control"
                           placeholder="Example: Afar Region"
                           value="<?= e($location) ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Difficulty</label>
                    <select name="difficulty" class="form-select" required>
                        <option value="Easy" <?= $difficulty === 'Easy' ? 'selected' : '' ?>>Easy</option>
                        <option value="Moderate" <?= $difficulty === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                        <option value="Hard" <?= $difficulty === 'Hard' ? 'selected' : '' ?>>Hard</option>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Duration</label>
                    <input type="text" name="duration" class="form-control"
                           placeholder="Example: 3 Days" value="<?= e($duration) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Price (<?= e(CURRENCY_SYMBOL) ?>)</label>
                    <input type="number" name="price" class="form-control"
                           step="0.01" min="0" value="<?= e((string)$price) ?>" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Adventure Image</label>
                <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">JPG, PNG or WEBP. Maximum 2 MB.</small>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Save Adventure
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
