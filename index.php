<?php
session_start();

// Helper functions for escaping output and sanitizing form input.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function cleanInput($value)
{
    return htmlspecialchars(trim((string) $value), ENT_QUOTES, 'UTF-8');
}

// Initial data source
function getInitialBooks()
{
    return [
        [
            "id" => 1,
            "title" => "Clean Code",
            "author" => "Robert Martin",
            "genre" => "Technology",
            "year" => 2008,
            "pages" => 464,
        ],
        [
            "id" => 2,
            "title" => "A Brief History of Time",
            "author" => "Stephen Hawking",
            "genre" => "Science",
            "year" => 1988,
            "pages" => 256,
        ],
        [
            "id" => 3,
            "title" => "The Diary of a Young Girl",
            "author" => "Anne Frank",
            "genre" => "Biography",
            "year" => 1947,
            "pages" => 283,
        ],
    ];
}

// Finds the largest current id and returns the next available id.
function generateNextId($books)
{
    $maxId = 0;

    foreach ($books as $book) {
        if ($book["id"] > $maxId) {
            $maxId = $book["id"];
        }
    }

    return $maxId + 1;
}

// Locates a single book by id when the user opens edit mode.
function findBookById($books, $id)
{
    foreach ($books as $book) {
        if ((int) $book["id"] === (int) $id) {
            return $book;
        }
    }

    return null;
}

// Validates all submitted book fields and returns field-specific error messages.
function validateBookData($submittedData, $genres)
{
    $errors = [];
    $currentYear = (int) date("Y");

    if ($submittedData["title"] === "") {
        $errors["title"] = "Title is required.";
    } elseif (strlen($submittedData["title"]) < 3 || strlen($submittedData["title"]) > 120) {
        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    if ($submittedData["author"] === "") {
        $errors["author"] = "Author is required.";
    } else {
        $authorWords = preg_split('/\s+/', $submittedData["author"]);
        if (count($authorWords) < 2) {
            $errors["author"] = "Author must contain at least two words.";
        }
    }

    if ($submittedData["genre"] === "") {
        $errors["genre"] = "Genre is required.";
    } elseif (!in_array($submittedData["genre"], $genres)) {
        $errors["genre"] = "Please select a valid genre.";
    }

    if ($submittedData["year"] === "") {
        $errors["year"] = "Year is required.";
    } elseif (!preg_match('/^\d{4}$/', $submittedData["year"])) {
        $errors["year"] = "Year must be a 4-digit number.";
    } elseif ((int) $submittedData["year"] < 1000 || (int) $submittedData["year"] > $currentYear) {
        $errors["year"] = "Year must be between 1000 and " . $currentYear . ".";
    }

    if ($submittedData["pages"] === "") {
        $errors["pages"] = "Pages are required.";
    } elseif (!filter_var($submittedData["pages"], FILTER_VALIDATE_INT) || (int) $submittedData["pages"] <= 0) {
        $errors["pages"] = "Pages must be a positive integer greater than 0.";
    }

    return $errors;
}

// "genres" are store array and reused for validation and the dropdown.
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// Store the book list in the session.
if (!isset($_SESSION["books"])) {
    $_SESSION["books"] = getInitialBooks();
}

// Default page state used before handling add, update, delete, or validation errors.
$books = $_SESSION["books"];
$errors = [];
$submittedData = [
    "title" => "",
    "author" => "",
    "genre" => "",
    "year" => "",
    "pages" => "",
];

$editMode = false;
$editBookId = null;

// Delete request: remove the selected book, re-index the array, then redirect.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["action"]) && $_POST["action"] === "delete") {
    $deleteId = isset($_POST["book_id"]) ? (int) $_POST["book_id"] : 0;

    $books = array_filter($books, function ($book) use ($deleteId) {
        return (int) $book["id"] !== $deleteId;
    });

    $_SESSION["books"] = array_values($books);
    $_SESSION["success"] = "Book deleted successfully.";

    header("Location: index.php");
    exit;
}

// Add/update request: sanitize input first, validate it, then save only valid data.
if ($_SERVER["REQUEST_METHOD"] === "POST" && (!isset($_POST["action"]) || $_POST["action"] !== "delete")) {
    $action = isset($_POST["action"]) ? cleanInput($_POST["action"]) : "add";

    $submittedData = [
        "title" => isset($_POST["title"]) ? cleanInput($_POST["title"]) : "",
        "author" => isset($_POST["author"]) ? cleanInput($_POST["author"]) : "",
        "genre" => isset($_POST["genre"]) ? cleanInput($_POST["genre"]) : "",
        "year" => isset($_POST["year"]) ? cleanInput($_POST["year"]) : "",
        "pages" => isset($_POST["pages"]) ? cleanInput($_POST["pages"]) : "",
    ];

    $errors = validateBookData($submittedData, $genres);

    if ($action === "update") {
        $editMode = true;
        $editBookId = isset($_POST["book_id"]) ? (int) $_POST["book_id"] : 0;
    }

    if (empty($errors)) {
        if ($action === "update") {
            $bookId = isset($_POST["book_id"]) ? (int) $_POST["book_id"] : 0;
            $bookWasUpdated = false;

            foreach ($books as $index => $book) {
                if ((int) $book["id"] === $bookId) {
                    $books[$index] = [
                        "id" => $bookId,
                        "title" => $submittedData["title"],
                        "author" => $submittedData["author"],
                        "genre" => $submittedData["genre"],
                        "year" => (int) $submittedData["year"],
                        "pages" => (int) $submittedData["pages"],
                    ];

                    $bookWasUpdated = true;
                    break;
                }
            }

            $_SESSION["books"] = $books;
            $_SESSION["success"] = $bookWasUpdated ? "Book updated successfully." : "Book was not found.";
        } else {
            $books[] = [
                "id" => generateNextId($books),
                "title" => $submittedData["title"],
                "author" => $submittedData["author"],
                "genre" => $submittedData["genre"],
                "year" => (int) $submittedData["year"],
                "pages" => (int) $submittedData["pages"],
            ];

            $_SESSION["books"] = $books;
            $_SESSION["success"] = "Book added successfully.";
        }

        $submittedData = [
            "title" => "",
            "author" => "",
            "genre" => "",
            "year" => "",
            "pages" => "",
        ];

        header("Location: index.php");
        exit;
    }
}

// Edit mode: load the selected book into the form when ?edit_id= is present.
if ($_SERVER["REQUEST_METHOD"] !== "POST" && isset($_GET["edit_id"])) {
    $editBookId = (int) $_GET["edit_id"];
    $bookToEdit = findBookById($books, $editBookId);

    if ($bookToEdit !== null) {
        $editMode = true;
        $submittedData = [
            "title" => $bookToEdit["title"],
            "author" => $bookToEdit["author"],
            "genre" => $bookToEdit["genre"],
            "year" => $bookToEdit["year"],
            "pages" => $bookToEdit["pages"],
        ];
    }
}

// Search and sorting parameters are read from the query string.
$searchTerm = isset($_GET["search"]) ? cleanInput($_GET["search"]) : "";
$sortColumn = isset($_GET["sort"]) ? cleanInput($_GET["sort"]) : "";
$sortDirection = isset($_GET["direction"]) ? cleanInput($_GET["direction"]) : "asc";

$allowedSortColumns = ["id", "title", "author", "genre", "year", "pages"];
$displayBooks = $books;

// Filter the displayed books by title or author when a search term is entered.
if ($searchTerm !== "") {
    $displayBooks = [];

    foreach ($books as $book) {
        if (
            stripos($book["title"], $searchTerm) !== false ||
            stripos($book["author"], $searchTerm) !== false
        ) {
            $displayBooks[] = $book;
        }
    }
}

// Sort the displayed books by the selected column and direction.
if (in_array($sortColumn, $allowedSortColumns)) {
    usort($displayBooks, function ($firstBook, $secondBook) use ($sortColumn, $sortDirection) {
        if ($firstBook[$sortColumn] == $secondBook[$sortColumn]) {
            return 0;
        }

        $result = ($firstBook[$sortColumn] < $secondBook[$sortColumn]) ? -1 : 1;

        return $sortDirection === "desc" ? -$result : $result;
    });
}

// Flash success message: show it once after redirect, then remove it from the session.
$successMessage = null;

if (isset($_SESSION["success"])) {
    $successMessage = $_SESSION["success"];
    unset($_SESSION["success"]);
}

// Builds a sortable table header links while preserving the search term.
function sortLink($column, $label, $currentSort, $currentDirection, $searchTerm)
{
    $nextDirection = ($currentSort === $column && $currentDirection === "asc") ? "desc" : "asc";
    $query = http_build_query([
        "sort" => $column,
        "direction" => $nextDirection,
        "search" => $searchTerm,
    ]);

    return '<a class="text-decoration-none text-dark" href="index.php?' . e($query) . '">' . e($label) . '</a>';
}

// view page: HTML With Bootstrap
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Book Library</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="fw-bold">Personal Book Library</h1>
                <p class="text-muted mb-0">Manage your books using PHP arrays, forms, validation, and Bootstrap 5.</p>
            </div>
        </div>

        <?php if ($successMessage !== null): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo e($successMessage); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h2 class="h5 mb-0"><?php echo $editMode ? "Edit Book" : "Add New Book"; ?></h2>
                    </div>

                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger" role="alert">
                                Please fix the errors below and submit the form again.
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="index.php">
                            <input type="hidden" name="action" value="<?php echo $editMode ? "update" : "add"; ?>">

                            <?php if ($editMode): ?>
                                <input type="hidden" name="book_id" value="<?php echo e($editBookId); ?>">
                            <?php endif; ?>

                            <div class="mb-3">
                                <label for="title" class="form-label">Title</label>
                                <input
                                    type="text"
                                    class="form-control <?php echo isset($errors["title"]) ? "is-invalid" : ""; ?>"
                                    id="title"
                                    name="title"
                                    value="<?php echo e($submittedData["title"]); ?>"
                                >
                                <?php if (isset($errors["title"])): ?>
                                    <div class="invalid-feedback"><?php echo e($errors["title"]); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="author" class="form-label">Author</label>
                                <input
                                    type="text"
                                    class="form-control <?php echo isset($errors["author"]) ? "is-invalid" : ""; ?>"
                                    id="author"
                                    name="author"
                                    value="<?php echo e($submittedData["author"]); ?>"
                                >
                                <?php if (isset($errors["author"])): ?>
                                    <div class="invalid-feedback"><?php echo e($errors["author"]); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="genre" class="form-label">Genre</label>
                                <select
                                    class="form-select <?php echo isset($errors["genre"]) ? "is-invalid" : ""; ?>"
                                    id="genre"
                                    name="genre"
                                >
                                    <option value="">Choose genre</option>
                                    <?php foreach ($genres as $genre): ?>
                                        <option
                                            value="<?php echo e($genre); ?>"
                                            <?php echo $submittedData["genre"] === $genre ? "selected" : ""; ?>
                                        >
                                            <?php echo e($genre); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors["genre"])): ?>
                                    <div class="invalid-feedback"><?php echo e($errors["genre"]); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="year" class="form-label">Year</label>
                                <input
                                    type="text"
                                    class="form-control <?php echo isset($errors["year"]) ? "is-invalid" : ""; ?>"
                                    id="year"
                                    name="year"
                                    value="<?php echo e($submittedData["year"]); ?>"
                                >
                                <?php if (isset($errors["year"])): ?>
                                    <div class="invalid-feedback"><?php echo e($errors["year"]); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="pages" class="form-label">Pages</label>
                                <input
                                    type="text"
                                    class="form-control <?php echo isset($errors["pages"]) ? "is-invalid" : ""; ?>"
                                    id="pages"
                                    name="pages"
                                    value="<?php echo e($submittedData["pages"]); ?>"
                                >
                                <?php if (isset($errors["pages"])): ?>
                                    <div class="invalid-feedback"><?php echo e($errors["pages"]); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <?php echo $editMode ? "Update Book" : "Add Book"; ?>
                                </button>

                                <?php if ($editMode): ?>
                                    <a href="index.php" class="btn btn-outline-secondary">Cancel Edit</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-5">
                                <h2 class="h5 mb-0">Book List</h2>
                            </div>

                            <div class="col-md-7">
                                <form method="GET" action="index.php" class="d-flex gap-2">
                                    <input
                                        type="text"
                                        class="form-control"
                                        name="search"
                                        placeholder="Search by title or author"
                                        value="<?php echo e($searchTerm); ?>"
                                    >
                                    <button type="submit" class="btn btn-outline-primary">Search</button>
                                    <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-bordered align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th><?php echo sortLink("id", "#", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                        <th><?php echo sortLink("title", "Title", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                        <th><?php echo sortLink("author", "Author", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                        <th><?php echo sortLink("genre", "Genre", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                        <th><?php echo sortLink("year", "Year", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                        <th><?php echo sortLink("pages", "Pages", $sortColumn, $sortDirection, $searchTerm); ?></th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php if (empty($displayBooks)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                No books found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($displayBooks as $book): ?>
                                        <tr>
                                            <td><?php echo e($book["id"]); ?></td>
                                            <td><?php echo e($book["title"]); ?></td>
                                            <td><?php echo e($book["author"]); ?></td>
                                            <td><?php echo e($book["genre"]); ?></td>
                                            <td><?php echo e((int) $book["year"]); ?></td>
                                            <td><?php echo e((int) $book["pages"]); ?></td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <a
                                                        href="index.php?edit_id=<?php echo e($book["id"]); ?>"
                                                        class="btn btn-sm btn-warning"
                                                    >
                                                        Edit
                                                    </a>

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-danger"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteModal<?php echo e($book["id"]); ?>"
                                                    >
                                                        Delete
                                                    </button>
                                                </div>

                                                <div
                                                    class="modal fade"
                                                    id="deleteModal<?php echo e($book["id"]); ?>"
                                                    tabindex="-1"
                                                    aria-labelledby="deleteModalLabel<?php echo e($book["id"]); ?>"
                                                    aria-hidden="true"
                                                >
                                                    <div class="modal-dialog">
                                                        <div class="modal-content">
                                                            <div class="modal-header">
                                                                <h5
                                                                    class="modal-title"
                                                                    id="deleteModalLabel<?php echo e($book["id"]); ?>"
                                                                >
                                                                    Confirm Delete
                                                                </h5>
                                                                <button
                                                                    type="button"
                                                                    class="btn-close"
                                                                    data-bs-dismiss="modal"
                                                                    aria-label="Close"
                                                                ></button>
                                                            </div>

                                                            <div class="modal-body">
                                                                Are you sure you want to delete
                                                                <strong><?php echo e($book["title"]); ?></strong>?
                                                            </div>

                                                            <div class="modal-footer">
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-secondary"
                                                                    data-bs-dismiss="modal"
                                                                >
                                                                    Cancel
                                                                </button>

                                                                <form method="POST" action="index.php">
                                                                    <input type="hidden" name="action" value="delete">
                                                                    <input type="hidden" name="book_id" value="<?php echo e($book["id"]); ?>">
                                                                    <button type="submit" class="btn btn-danger">
                                                                        Delete Book
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <p class="text-muted small mb-0">
                            Tip: Click table headers to sort the list.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
