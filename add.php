<?php

// ========================================
// STEP 1: DATABASE CONNECTION
// ========================================

// KEEP: Connects PHP to the database.
// CHANGE: Filename only if your connection file has a different name.

require __DIR__ . '/connect.php';

// REMOVE IF NOT NEEDED:
// Only required if this page uses functions from functions.php.

require __DIR__ . '/functions.php';


// ========================================
// STEP 2: VARIABLES
// ========================================

// Stores validation errors.

$errors = [];


// CHANGE: Variables according to your exam question.
//
// BOOKS:
// $title, $author, $price
//
// PRODUCTS:
// $productName, $price, $quantity
//
// STUDENTS:
// $studentName, $email, $age

$title = '';
$resourceType = '';
$courseId = false;


// ========================================
// STEP 3: GET DROPDOWN DATA
// ========================================

// WHEN NEEDED:
// Use this when the form needs to select
// an existing record from another table.
//
// CHANGE:
// Course = database table name
// CourseID = primary key
// Title = column displayed in dropdown
//
// REMOVE IF NOT NEEDED:
// If the question doesn't require a
// relationship with another table.

$courses = $pdo->query(
    'SELECT CourseID, Title AS CourseName
     FROM Course
     ORDER BY Title'
)->fetchAll();


// ========================================
// STEP 4: CHECK FORM SUBMISSION
// ========================================

// KEEP:
// This checks whether the form was submitted.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    // ====================================
    // STEP 5: COLLECT FORM DATA
    // ====================================

    // CHANGE:
    // $_POST names must match HTML input names.
    //
    // Example:
    // <input name="title">
    // $_POST['title']
    //
    // For products:
    // $name = $_POST['product_name'] ?? '';

    $title = trim($_POST['title'] ?? '');

    $resourceType = trim(
        $_POST['resource_type'] ?? ''
    );

    $courseId = filter_var(
        $_POST['course_id'] ?? '',
        FILTER_VALIDATE_INT
    );


    // ====================================
    // STEP 6: VALIDATION
    // ====================================

    // CHANGE:
    // Validate fields according to the question.
    //
    // Example:
    // Product name cannot be empty.
    // Price must be numeric.
    // Age must be a valid integer.


    // Validate title.

    if ($title === '' || mb_strlen($title) > 100) {

        $errors[] =
            'Title is required and must be 100 characters or less.';

    }


    // Validate resource type.
    // REMOVE if not required.

    if (mb_strlen($resourceType) > 50) {

        $errors[] =
            'Resource type must be 50 characters or less.';

    }


    // ====================================
    // STEP 7: VALIDATE DROPDOWN
    // ====================================

    // WHEN NEEDED:
    // Checks whether a selected course exists.
    //
    // REMOVE:
    // If the new application has no CourseID.
    //
    // CHANGE:
    // Course and CourseID if using another table.

    if ($courseId === false || $courseId < 1) {

        $errors[] = 'Please select a valid course.';

    } else {

        $check = $pdo->prepare(
            'SELECT COUNT(*)
             FROM Course
             WHERE CourseID = :id'
        );

        $check->execute([
            'id' => $courseId
        ]);

        if (!$check->fetchColumn()) {

            $errors[] =
                'Please select an existing course.';

        }
    }


    // ====================================
    // STEP 8: IMAGE UPLOAD
    // ====================================

    // REMOVE IF NOT NEEDED.
    //
    // IMPORTANT:
    // Your lecturer said image/file upload
    // is NOT included in the 90-minute mock.
    //
    // If no upload is required, remove:
    // 1. This image-upload section.
    // 2. The HTML file input.
    // 3. enctype="multipart/form-data".
    // 4. ThumbnailFile from the INSERT query.

    $maxSize = 2 * 1024 * 1024;

    // Maximum file size = 2 MB.


    // CHANGE:
    // Allowed file types if the question differs.

    $allowed = [

        'image/jpeg' => 'jpg',

        'image/png' => 'png',

        'image/webp' => 'webp'

    ];


    $thumbnailFile = null;

    $uploadedPath = null;

    $mime = null;


    // IMPORTANT:
    // 'file' must match name="file"
    // in the HTML input.

    $file = $_FILES['file'] ?? null;


    // ====================================
    // STEP 9: VALIDATE IMAGE
    // ====================================

    if (
        $file !== null &&
        $file['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $errors[] =
                'The upload failed. Please try again.';

        } elseif ($file['size'] > $maxSize) {

            $errors[] =
                'File is too large (maximum 2 MB).';

        } else {

            // Checks the actual file type.

            $finfo = new finfo(
                FILEINFO_MIME_TYPE
            );

            $mime = $finfo->file(
                $file['tmp_name']
            );

            if (!isset($allowed[$mime])) {

                $errors[] =
                    'Only JPG, PNG or WEBP images are allowed.';

                $mime = null;

            }
        }
    }


    // ====================================
    // STEP 10: SAVE IMAGE
    // ====================================

    // REMOVE IF NO IMAGE UPLOAD IS REQUIRED.

    if (!$errors && $mime !== null) {

        // Creates a random filename.

        $thumbnailFile =
            bin2hex(random_bytes(16))
            . '.'
            . $allowed[$mime];


        // CHANGE:
        // uploads/ if a different folder is required.

        $uploadedPath =
            __DIR__ . '/uploads/' . $thumbnailFile;


        if (
            !move_uploaded_file(
                $file['tmp_name'],
                $uploadedPath
            )
        ) {

            $errors[] =
                'The image could not be saved.';

            $thumbnailFile = null;

            $uploadedPath = null;

        }
    }


    // ====================================
    // STEP 11: CREATE / INSERT DATA
    // ====================================

    // MOST IMPORTANT PART FOR YOUR EXAM!
    //
    // CHANGE:
    //
    // Resource = table name
    //
    // Title = column name
    // ResourceType = column name
    // CourseID = column name
    // ThumbnailFile = column name
    //
    // The SQL columns must match
    // your phpMyAdmin database table.
    //
    // The execute() values must correspond
    // to the SQL placeholders.

    if (!$errors) {

        try {

            $stmt = $pdo->prepare(

                'INSERT INTO Resource

                (
                    Title,
                    ResourceType,
                    CourseID,
                    ThumbnailFile
                )

                VALUES

                (
                    :title,
                    :resource_type,
                    :course_id,
                    :thumbnail
                )'

            );


            // CHANGE:
            // Values according to your form fields.

            $stmt->execute([

                'title' => $title,

                'resource_type' => $resourceType,

                'course_id' => $courseId,

                'thumbnail' => $thumbnailFile

            ]);


            // =================================
            // STEP 12: REDIRECT
            // =================================

            // CHANGE:
            // index.php to the page that
            // displays your saved records.

            header('Location: index.php');

            exit;


        } catch (PDOException $e) {

            // REMOVE this cleanup block
            // if your project has no file uploads.

            if (
                $uploadedPath !== null &&
                is_file($uploadedPath)
            ) {

                unlink($uploadedPath);

            }

            error_log($e->getMessage());

            $errors[] =
                'The resource could not be saved. Please try again.';

        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >


    <!-- CHANGE: Page title according to question -->

    <title>Add Resource - LearnHub</title>


    <!-- KEEP: Connects your CSS file -->

    <link rel="stylesheet" href="style.css">

</head>

<body>


<!-- ================================= -->
<!-- HEADER SECTION -->
<!-- ================================= -->

<header>

    <!-- CHANGE: Website/project name -->

    <h1>LearnHub</h1>


    <!-- CHANGE or REMOVE navigation -->
    <!-- according to the question -->

    <nav>

        <a href="index.php">Home</a>

        <a href="index.php#courses">Courses</a>

        <a href="index.php#resources">Resources</a>

    </nav>

</header>



<!-- ================================= -->
<!-- MAIN CONTENT -->
<!-- ================================= -->

<main>

<section>


    <!-- CHANGE: Heading according to question -->
    <!-- Example: Add Book, Add Product -->

    <h2>Add Learning Resource</h2>


    <p>
        Fill in the form below to add a new learning resource.
    </p>



    <!-- ================================= -->
    <!-- DISPLAY VALIDATION ERRORS -->
    <!-- ================================= -->

    <!-- KEEP if your PHP validates input -->

    <?php if ($errors): ?>

        <ul class="errors">

            <?php foreach ($errors as $error): ?>

                <li>

                    <?= htmlspecialchars($error) ?>

                </li>

            <?php endforeach; ?>

        </ul>

    <?php endif; ?>



    <!-- ================================= -->
    <!-- HTML ADD FORM -->
    <!-- ================================= -->

    <!-- KEEP method="post" for INSERT -->
    <!-- REMOVE enctype if no file upload -->

    <form
        method="post"
        enctype="multipart/form-data"
    >


        <!-- ============================= -->
        <!-- INPUT 1: TITLE -->
        <!-- ============================= -->

        <!-- CHANGE:
             Label, ID and name according
             to the examiner's question.

             name="title" must match
             $_POST['title'] in PHP.
        -->

        <p>

            <label for="title">
                Resource Title:
            </label>

            <input
                type="text"
                id="title"
                name="title"
                maxlength="100"
                required
                value="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
            >

        </p>



        <!-- ============================= -->
        <!-- INPUT 2: RESOURCE TYPE -->
        <!-- ============================= -->

        <!-- CHANGE:
             Resource Type to the new field.

             Example:
             Author, Product Name, Email.

             Update the PHP variable and
             SQL INSERT query too.
        -->

        <p>

            <label for="resource_type">
                Resource Type:
            </label>

            <input
                type="text"
                id="resource_type"
                name="resource_type"
                maxlength="50"
                value="<?= htmlspecialchars($resourceType, ENT_QUOTES, 'UTF-8') ?>"
            >

        </p>



        <!-- ============================= -->
        <!-- INPUT 3: COURSE DROPDOWN -->
        <!-- ============================= -->

        <!-- WHEN NEEDED:
             Use this dropdown when selecting
             a record from another table.

             CHANGE:
             Course to the required entity.

             Remove this entire section if
             the question doesn't need it.
        -->

        <p>

            <label for="course_id">
                Select Course:
            </label>

            <select
                id="course_id"
                name="course_id"
                required
            >

                <option value="">
                    -- Select Course --
                </option>


                <?php foreach ($courses as $course): ?>

                    <option

                        value="<?= (int) $course['CourseID'] ?>"

                        <?= (int) $course['CourseID'] === $courseId
                            ? 'selected'
                            : '' ?>

                    >

                        <?= htmlspecialchars($course['CourseName']) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </p>



        <!-- ============================= -->
        <!-- INPUT 4: IMAGE -->
        <!-- ============================= -->

        <!-- REMOVE IF NOT NEEDED.
             File upload is excluded
             from your 90-minute mock.
        -->

        <p>

            <label for="file">
                Image (JPG, PNG or WEBP, maximum 2 MB):
            </label>

            <input
                type="file"
                id="file"
                name="file"
                accept="image/jpeg,image/png,image/webp"
            >

        </p>



        <!-- ============================= -->
        <!-- SUBMIT BUTTON -->
        <!-- ============================= -->

        <!-- CHANGE button text according
             to the project name -->

        <button type="submit">

            Add Resource

        </button>

    </form>



    <!-- ================================= -->
    <!-- BACK LINK -->
    <!-- ================================= -->

    <!-- CHANGE:
         index.php if the records page
         has a different filename.
    -->

    <p>

        <a href="index.php">
            Back to LearnHub
        </a>

    </p>


</section>

</main>



<!-- ================================= -->
<!-- FOOTER -->
<!-- ================================= -->

<!-- CHANGE or REMOVE as required -->

<footer>

    <p>
        &copy; 2026 LearnHub Student Learning Resource Platform
    </p>

</footer>

</body>

</html>