<?php
session_start();

// Part 1: Data Structure & Initialization
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// Pre-load sample books
$books = [
    [
        "id" => 1,
        "title" => "The Great Gatsby",
        "author" => "F. Scott Fitzgerald",
        "genre" => "Fiction",
        "year" => 1925,
        "pages" => 180
    ],
    [
        "id" => 2,
        "title" => "Sapiens: A Brief History of Humankind",
        "author" => "Yuval Noah Harari",
        "genre" => "History",
        "year" => 2011,
        "pages" => 512
    ],
    [
        "id" => 3,
        "title" => "Clean Code",
        "author" => "Robert C. Martin",
        "genre" => "Technology",
        "year" => 2008,
        "pages" => 464
    ]
];

$submittedData = [];
$errors = [];
$successMessage = '';
$editId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
$isEditMode = $editId > 0;
$currentBook = null;

// Part 2: Form Handling & Validation Logic
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Sanitize all inputs
    $submittedData = [
        "title" => trim(htmlspecialchars($_POST["title"] ?? '', ENT_QUOTES, 'UTF-8')),
        "author" => trim(htmlspecialchars($_POST["author"] ?? '', ENT_QUOTES, 'UTF-8')),
        "genre" => trim(htmlspecialchars($_POST["genre"] ?? '', ENT_QUOTES, 'UTF-8')),
        "year" => trim(htmlspecialchars($_POST["year"] ?? '', ENT_QUOTES, 'UTF-8')),
        "pages" => trim(htmlspecialchars($_POST["pages"] ?? '', ENT_QUOTES, 'UTF-8'))
    ];

    // Validation
    if (empty($submittedData["title"]) || strlen($submittedData["title"]) < 3 || strlen($submittedData["title"]) > 120) {
        $errors["title"] = "Title is required and must be between 3 and 120 characters.";
    }

    if (empty($submittedData["author"]) || !preg_match('/\s+/', $submittedData["author"])) {
        $errors["author"] = "Author is required and must contain at least two words (first + last name).";
    }

    if (empty($submittedData["genre"]) || !in_array($submittedData["genre"], $genres)) {
        $errors["genre"] = "Please select a valid genre.";
    }

    if (empty($submittedData["year"]) || !preg_match('/^\d{4}$/', $submittedData["year"]) || 
        (int)$submittedData["year"] < 1000 || (int)$submittedData["year"] > (int)date("Y")) {
        $errors["year"] = "Year is required. Must be a 4-digit integer between 1000 and " . date("Y") . ".";
    }

    if (empty($submittedData["pages"]) || !is_numeric($submittedData["pages"]) || (int)$submittedData["pages"] <= 0) {
        $errors["pages"] = "Pages must be a positive integer greater than 0.";
    }

    // Handle Edit or Add
    if (empty($errors)) {
        $maxId = 0;
        foreach ($books as $book) {
            if ($book["id"] > $maxId) {
                $maxId = $book["id"];
            }
        }
        $newId = $maxId + 1;

        $bookData = [
            "id" => $isEditMode ? $editId : $newId,
            "title" => $submittedData["title"],
            "author" => $submittedData["author"],
            "genre" => $submittedData["genre"],
            "year" => (int)$submittedData["year"],
            "pages" => (int)$submittedData["pages"]
        ];

        if ($isEditMode) {
            // Update existing book
            foreach ($books as $index => $book) {
                if ($book["id"] == $editId) {
                    $books[$index] = $bookData;
                    break;
                }
            }
            $_SESSION["success"] = "Book updated successfully!";
        } else {
            // Add new book
            $books[] = $bookData;
            $_SESSION["success"] = "Book added successfully!";
        }

        // Clear form data and redirect (PRG pattern)
        $submittedData = [];
        header("Location: index.php" . ($isEditMode ? "?edit_id=$editId" : ""));
        exit;
    }
}

// Handle Delete
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $deleteId = (int)$_POST["delete_id"];
    $books = array_values(array_filter($books, function($book) use ($deleteId) {
        return $book["id"] != $deleteId;
    }));
    $_SESSION["success"] = "Book deleted successfully!";
    header("Location: index.php");
    exit;
}

// Load edit data
if ($isEditMode) {
    foreach ($books as $book) {
        if ($book["id"] == $editId) {
            $currentBook = $book;
            $submittedData = [
                "title" => $book["title"],
                "author" => $book["author"],
                "genre" => $book["genre"],
                "year" => $book["year"],
                "pages" => $book["pages"]
            ];
            break;
        }
    }
}

// Display success message
if (isset($_SESSION["success"])) {
    $successMessage = $_SESSION["success"];
    unset($_SESSION["success"]);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Book Library</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row">
            <div class="col-md-4 mb-4">
                <!-- Success Alert -->
                <?php if ($successMessage): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($successMessage) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Section -->
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <?= $isEditMode ? 'Edit Book' : 'Add New Book' ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                Please fix the following errors:
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <!-- Title -->
                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                                       id="title" name="title" value="<?= htmlspecialchars($submittedData['title'] ?? '') ?>" 
                                       maxlength="120" required>
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Author -->
                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input type="text" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" 
                                       id="author" name="author" value="<?= htmlspecialchars($submittedData['author'] ?? '') ?>" required>
                                <?php if (isset($errors['author'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['author']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Genre -->
                            <div class="mb-3">
                                <label for="genre" class="form-label">Genre</label>
                                <select class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>" 
                                        id="genre" name="genre" required>
                                    <option value="">Select Genre</option>
                                    <?php foreach ($genres as $genre): ?>
                                        <option value="<?= htmlspecialchars($genre) ?>" 
                                                <?= ($submittedData['genre'] ?? '') === $genre ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($genre) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['genre'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['genre']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Year -->
                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input type="number" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>" 
                                       id="year" name="year" min="1000" max="<?= date('Y') ?>" 
                                       value="<?= htmlspecialchars($submittedData['year'] ?? '') ?>" required>
                                <?php if (isset($errors['year'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['year']) ?></div>
                                <?php endif; ?>
                            </div>

                            <!-- Pages -->
                            <div class="mb-3">
                                <label for="pages" class="form-label">Pages</label>
                                <input type="number" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>" 
                                       id="pages" name="pages" min="1" 
                                       value="<?= htmlspecialchars($submittedData['pages'] ?? '') ?>" required>
                                <?php if (isset($errors['pages'])): ?>
                                    <div class="invalid-feedback"><?= htmlspecialchars($errors['pages']) ?></div>
                                <?php endif; ?>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <?= $isEditMode ? 'Update Book' : 'Add Book' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <!-- Books Table -->
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Book Library (<?= count($books) ?> books)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>#</th>
                                        <th>Title</th>
                                        <th>Author</th>
                                        <th>Genre</th>
                                        <th>Year</th>
                                        <th>Pages</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($books)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">No books found.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($books as $book): ?>
                                            <tr>
                                                <td><?= $book['id'] ?></td>
                                                <td><?= htmlspecialchars($book['title']) ?></td>
                                                <td><?= htmlspecialchars($book['author']) ?></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?= htmlspecialchars($book['genre']) ?></span>
                                                </td>
                                                <td><?= $book['year'] ?></td>
                                                <td><?= $book['pages'] ?></td>
                                                <td>
                                                    <a href="?edit_id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-primary me-1">Edit</a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#deleteModal<?= $book['id'] ?>">
                                                        Delete
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Delete Confirmation Modal (Required) -->
                                            <div class="modal fade" id="deleteModal<?= $book['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Confirm Delete</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Are you sure you want to delete "<strong><?= htmlspecialchars($book['title']) ?></strong>" by <?= htmlspecialchars($book['author']) ?>?
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="delete_id" value="<?= $book['id'] ?>">
                                                                <button type="submit" class="btn btn-danger">Delete Book</button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>