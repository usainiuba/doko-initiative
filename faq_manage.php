<?php
session_start();
include "includes/db.php";
include "includes/functions.php";
include "includes/lang.php";

requireAuth('faq_manage.php', 'chairman');

$message = "";
$editing = null;

// ---------- Create or Update ----------
if (isset($_POST['save_faq'])) {

    csrfCheck();

    $id = (int) ($_POST['id'] ?? 0);
    $question_en = trim($_POST['question_en']);
    $answer_en = trim($_POST['answer_en']);
    $question_ha = trim($_POST['question_ha']);
    $answer_ha = trim($_POST['answer_ha']);
    $category = trim($_POST['category']) ?: 'General';
    $sort_order = (int) ($_POST['sort_order'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

    if ($question_en === '' || $answer_en === '' || $question_ha === '' || $answer_ha === '') {

        $message = "<div class='error'>Please fill in the question and answer in both English and Hausa.</div>";

    } elseif ($id > 0) {

        $stmt = $conn->prepare("UPDATE faqs SET question_en=?, answer_en=?, question_ha=?, answer_ha=?, category=?, sort_order=?, status=? WHERE id=?");
        $stmt->bind_param("sssssisi", $question_en, $answer_en, $question_ha, $answer_ha, $category, $sort_order, $status, $id);
        $stmt->execute();
        $stmt->close();
        $message = "<div class='success'>FAQ updated.</div>";

    } else {

        $stmt = $conn->prepare("INSERT INTO faqs (question_en, answer_en, question_ha, answer_ha, category, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssis", $question_en, $answer_en, $question_ha, $answer_ha, $category, $sort_order, $status);
        $stmt->execute();
        $stmt->close();
        $message = "<div class='success'>FAQ added.</div>";
    }
}

// ---------- Delete ----------
if (isset($_GET['delete'])) {

    csrfCheckGet();

    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM faqs WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: faq_manage.php");
    exit;
}

// ---------- Toggle active/inactive ----------
if (isset($_GET['toggle'])) {

    csrfCheckGet();

    $id = (int) $_GET['toggle'];
    $stmt = $conn->prepare("UPDATE faqs SET status = IF(status='active','inactive','active') WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: faq_manage.php");
    exit;
}

// ---------- Load one FAQ for editing ----------
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM faqs WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editing = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$allFaqs = $conn->query("SELECT * FROM faqs ORDER BY category, sort_order, id");

$pageTitle = "FAQ Management";
$pageIcon = "❓";
include "includes/dash_header.php";
?>

<?php echo $message; ?>

<a href="chairman.php" class="auth-back" style="display:inline-block;margin-bottom:16px;"><?php echo e($lang['back_to_dashboard']); ?></a>

<div class="dash-card form-card">
<h3><?php echo $editing ? 'Edit FAQ' : 'Add New FAQ'; ?></h3>

<form method="POST">
<?php echo csrfField(); ?>
<input type="hidden" name="id" value="<?php echo $editing ? (int) $editing['id'] : 0; ?>">

<label>Category</label>
<input type="text" name="category" value="<?php echo e($editing['category'] ?? 'General'); ?>" placeholder="e.g. Membership, Suggestions & Complaints, Account">

<label>Question (English)</label>
<input type="text" name="question_en" value="<?php echo e($editing['question_en'] ?? ''); ?>" required>

<label>Answer (English)</label>
<textarea name="answer_en" required><?php echo e($editing['answer_en'] ?? ''); ?></textarea>

<label>Question (Hausa)</label>
<input type="text" name="question_ha" value="<?php echo e($editing['question_ha'] ?? ''); ?>" required>

<label>Answer (Hausa)</label>
<textarea name="answer_ha" required><?php echo e($editing['answer_ha'] ?? ''); ?></textarea>

<label>Sort Order</label>
<input type="number" name="sort_order" value="<?php echo (int) ($editing['sort_order'] ?? 0); ?>">

<label>Status</label>
<select name="status">
<option value="active" <?php echo (!$editing || $editing['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
<option value="inactive" <?php echo ($editing && $editing['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
</select>

<button type="submit" name="save_faq"><?php echo $editing ? 'Update FAQ' : 'Add FAQ'; ?></button>
<?php if ($editing): ?>
<a href="faq_manage.php" style="margin-left:12px;font-size:14px;">Cancel editing</a>
<?php endif; ?>
</form>
</div>

<div class="dash-card">
<h3>All FAQ Entries (<?php echo $allFaqs->num_rows; ?>)</h3>
<div class="table-wrap">
<table class="table-card">
<thead>
<tr><th>Category</th><th>Question (EN)</th><th>Status</th><th>Actions</th></tr>
</thead>
<tbody>
<tr>
<td data-label="Category"><?php echo e($row['category']); ?></td>
<td data-label="Question"><?php echo e(mb_strimwidth($row['question_en'], 0, 70, '…')); ?></td>
<td data-label="Status"><span class="status-pill <?php echo e($row['status']); ?>"><?php echo ucfirst($row['status']); ?></span></td>
<td data-label="Actions" class="row-actions">
<a href="faq_manage.php?edit=<?php echo (int) $row['id']; ?>">Edit</a>
<a href="faq_manage.php?toggle=<?php echo (int) $row['id']; ?>&amp;csrf_token=<?php echo e(csrfToken()); ?>"><?php echo $row['status'] === 'active' ? 'Disable' : 'Enable'; ?></a>
<a href="faq_manage.php?delete=<?php echo (int) $row['id']; ?>&amp;csrf_token=<?php echo e(csrfToken()); ?>" class="link-danger" onclick="return confirm('Delete this FAQ entry? This cannot be undone.')">Delete</a>
</td>
</tr>
</tbody>
</table>
</div>
</div>

<?php include "includes/dash_footer.php"; ?>
