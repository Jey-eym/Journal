<?php
require_once 'connection.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Add new entry
                $stmt = $pdo->prepare("INSERT INTO journal_entries (title, content) VALUES (?, ?)");
                $stmt->execute([$_POST['title'], $_POST['content']]);
                header('Location: index.php?success=added');
                exit;
                
            case 'update':
                // Update existing entry
                $stmt = $pdo->prepare("UPDATE journal_entries SET title = ?, content = ? WHERE id = ?");
                $stmt->execute([$_POST['title'], $_POST['content'], $_POST['id']]);
                header('Location: index.php?success=updated');
                exit;
        }
    }
}

// Handle delete requests
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM journal_entries WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: index.php?success=deleted');
    exit;
}

// Fetch entry for editing
$editEntry = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM journal_entries WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $editEntry = $stmt->fetch();
}

// Fetch all journal entries
$stmt = $pdo->query("SELECT * FROM journal_entries ORDER BY entry_date DESC");
$entries = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Journal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="container py-5">
        <!-- Header -->
        <div class="text-center mb-5">
            <h1 class="display-4"><i class="bi bi-journal-text"></i> My Personal Journal</h1>
            <p class="text-muted">Document your thoughts and experiences</p>
        </div>

        <!-- Success Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php
                switch ($_GET['success']) {
                    case 'added':
                        echo 'Journal entry added successfully!';
                        break;
                    case 'updated':
                        echo 'Journal entry updated successfully!';
                        break;
                    case 'deleted':
                        echo 'Journal entry deleted successfully!';
                        break;
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Add Entry Button -->
        <div class="text-center mb-5">
            <button class="btn btn-primary btn-lg" data-bs-toggle="modal" data-bs-target="#addEntryModal">
                <i class="bi bi-plus-circle"></i> New Journal Entry
            </button>
        </div>

        <!-- Display Entries -->
        <h3 class="mb-4"><i class="bi bi-book"></i> Journal Entries</h3>
        
        <?php if (empty($entries)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No journal entries yet. Start writing your first entry above!
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 g-4">
                <?php foreach ($entries as $entry): ?>
                    <div class="col">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0"><?= htmlspecialchars($entry['title']) ?></h5>
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> 
                                    <?= date('F j, Y g:i A', strtotime($entry['entry_date'])) ?>
                                </small>
                            </div>
                            <div class="card-body">
                                <p class="card-text entry-preview">
                                    <?= htmlspecialchars(substr($entry['content'], 0, 150)) ?>
                                    <?= strlen($entry['content']) > 150 ? '...' : '' ?>
                                </p>
                            </div>
                            <div class="card-footer bg-white border-top-0">
                                <div class="d-flex gap-2 justify-content-center">
                                    <button class="btn btn-sm btn-outline-success read-btn" 
                                            data-id="<?= $entry['id'] ?>"
                                            data-title="<?= htmlspecialchars($entry['title']) ?>"
                                            data-content="<?= htmlspecialchars($entry['content']) ?>"
                                            data-date="<?= date('F j, Y g:i A', strtotime($entry['entry_date'])) ?>">
                                        <i class="bi bi-book-open"></i> Read
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary edit-btn"
                                            data-id="<?= $entry['id'] ?>"
                                            data-title="<?= htmlspecialchars($entry['title']) ?>"
                                            data-content="<?= htmlspecialchars($entry['content']) ?>">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-btn"
                                            data-id="<?= $entry['id'] ?>"
                                            data-title="<?= htmlspecialchars($entry['title']) ?>">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Entry Modal -->
    <div class="modal fade" id="addEntryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> New Journal Entry</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="addEntryForm" method="POST" action="index.php">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="addTitle" class="form-label">Title</label>
                            <input type="text" class="form-control" id="addTitle" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="addContent" class="form-label">Content</label>
                            <textarea class="form-control" id="addContent" name="content" rows="8" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Save Entry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Read Entry Modal -->
    <div class="modal fade" id="readEntryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="readModalTitle"><i class="bi bi-book-open"></i> </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <small class="text-muted" id="readModalDate"></small>
                    </div>
                    <div id="readModalContent" class="journal-content"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Entry Modal -->
    <div class="modal fade" id="editEntryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title"><i class="bi bi-pencil"></i> Edit Journal Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="editEntryForm" method="POST" action="index.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" id="editEntryId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="editTitle" class="form-label">Title</label>
                            <input type="text" class="form-control" id="editTitle" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="editContent" class="form-label">Content</label>
                            <textarea class="form-control" id="editContent" name="content" rows="8" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-save"></i> Update Entry
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteEntryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Confirm Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this journal entry?</p>
                    <p class="fw-bold" id="deleteModalTitle"></p>
                    <p class="text-muted small">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Cancel
                    </button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                        <i class="bi bi-trash"></i> Delete
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Read button click
            $('.read-btn').click(function() {
                const title = $(this).data('title');
                const content = $(this).data('content');
                const date = $(this).data('date');
                
                $('#readModalTitle').html('<i class="bi bi-book-open"></i> ' + title);
                $('#readModalDate').html('<i class="bi bi-calendar"></i> ' + date);
                $('#readModalContent').html(content.replace(/\n/g, '<br>'));
                
                const modal = new bootstrap.Modal(document.getElementById('readEntryModal'));
                modal.show();
            });

            // Edit button click
            $('.edit-btn').click(function() {
                const id = $(this).data('id');
                const title = $(this).data('title');
                const content = $(this).data('content');
                
                $('#editEntryId').val(id);
                $('#editTitle').val(title);
                $('#editContent').val(content);
                
                const modal = new bootstrap.Modal(document.getElementById('editEntryModal'));
                modal.show();
            });

            // Delete button click
            $('.delete-btn').click(function() {
                const id = $(this).data('id');
                const title = $(this).data('title');
                
                $('#deleteModalTitle').text(title);
                $('#confirmDeleteBtn').attr('href', 'index.php?delete=' + id);
                
                const modal = new bootstrap.Modal(document.getElementById('deleteEntryModal'));
                modal.show();
            });

            // Auto-hide success alerts after 3 seconds
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 3000);

            // Add smooth transitions to modals
            $('.modal').on('show.bs.modal', function() {
                $(this).find('.modal-dialog').css({
                    'transform': 'scale(0.8)',
                    'opacity': '0'
                });
                setTimeout(() => {
                    $(this).find('.modal-dialog').css({
                        'transform': 'scale(1)',
                        'opacity': '1',
                        'transition': 'all 0.3s ease-out'
                    });
                }, 10);
            });
        });
    </script>
</body>
</html>