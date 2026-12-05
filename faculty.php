<?php
require_once "db.php";

/* =========================================================
   DATABASE
========================================================= */

if (isset($conn) && $conn instanceof mysqli) {
    $db = $conn;
} elseif (isset($mysqli) && $mysqli instanceof mysqli) {
    $db = $mysqli;
} else {
    die("Database connection error. Please check db.php");
}

$db->set_charset("utf8mb4");


/* =========================================================
   HELPERS
========================================================= */

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function file_url($filename)
{
    if (empty($filename)) {
        return "";
    }

    return "uploads/" . rawurlencode(basename($filename));
}

function column_exists($db, $column)
{
    $column = $db->real_escape_string($column);

    $result = $db->query(
        "SHOW COLUMNS FROM notices LIKE '$column'"
    );

    return $result && $result->num_rows > 0;
}


/* =========================================================
   AUTOMATICALLY ADD FACULTY DEPARTMENT COLUMN
   This does NOT remove/change your existing department column.
========================================================= */

if (!column_exists($db, "faculty_department")) {

    $db->query(
        "ALTER TABLE notices
         ADD COLUMN faculty_department VARCHAR(100) NULL
         AFTER faculty_name"
    );
}


/* =========================================================
   UPLOAD DIRECTORY
========================================================= */

$uploadDir = __DIR__ . "/uploads/";

if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0777, true);
}


/* =========================================================
   MESSAGES
========================================================= */

$message = "";
$messageType = "";


/* =========================================================
   DELETE NOTICE
========================================================= */

if (
    isset($_GET["delete"]) &&
    intval($_GET["delete"]) > 0
) {

    $deleteId = intval($_GET["delete"]);

    $stmt = $db->prepare(
        "SELECT file_name FROM notices WHERE id = ?"
    );

    if ($stmt) {

        $stmt->bind_param("i", $deleteId);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {

            $old = $result->fetch_assoc();

            if (
                !empty($old["file_name"]) &&
                file_exists(
                    $uploadDir . basename($old["file_name"])
                )
            ) {

                @unlink(
                    $uploadDir . basename($old["file_name"])
                );
            }
        }

        $stmt->close();
    }


    $stmt = $db->prepare(
        "DELETE FROM notices WHERE id = ?"
    );

    if ($stmt) {

        $stmt->bind_param("i", $deleteId);

        if ($stmt->execute()) {

            $message = "Notice deleted successfully.";
            $messageType = "success";

        } else {

            $message = "Unable to delete notice.";
            $messageType = "error";
        }

        $stmt->close();
    }
}


/* =========================================================
   EDIT NOTICE
========================================================= */

$editId = 0;
$editNotice = null;

if (
    isset($_GET["edit"]) &&
    intval($_GET["edit"]) > 0
) {

    $editId = intval($_GET["edit"]);

    $stmt = $db->prepare(
        "SELECT * FROM notices WHERE id = ?"
    );

    if ($stmt) {

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $result = $stmt->get_result();

        if (
            $result &&
            $result->num_rows > 0
        ) {

            $editNotice = $result->fetch_assoc();

        } else {

            $editId = 0;
        }

        $stmt->close();
    }
}


/* =========================================================
   FORM VALUES
========================================================= */

$facultyName = "";
$facultyDepartment = "";
$department = "";
$category = "";
$title = "";
$deadline = "";
$semester = "";
$studyYear = "";
$scholarshipCategory = "";


/* =========================================================
   LOAD EDIT VALUES
========================================================= */

if ($editNotice) {

    $facultyName =
        $editNotice["faculty_name"] ?? "";

    $facultyDepartment =
        $editNotice["faculty_department"] ?? "";

    $department =
        $editNotice["department"] ?? "";

    $category =
        $editNotice["category"] ?? "";

    $title =
        $editNotice["title"] ?? "";

    $deadline =
        $editNotice["deadline"] ?? "";

    /*
       Prevent old invalid zero dates from appearing
       in the date input.
    */

    if (
        $deadline === "0000-00-00" ||
        $deadline === "0001-11-30" ||
        $deadline === "0001-01-01"
    ) {
        $deadline = "";
    }

    $semester =
        $editNotice["semester"] ?? "";

    $studyYear =
        $editNotice["study_year"] ?? "";

    $scholarshipCategory =
        $editNotice["scholarship_category"] ?? "";
}


/* =========================================================
   PUBLISH / UPDATE NOTICE
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["save_notice"])
) {

    $postedId =
        intval($_POST["notice_id"] ?? 0);


    $facultyName =
        trim($_POST["faculty_name"] ?? "");


    /*
       NEW:
       Department to which faculty belongs
    */

    $facultyDepartment =
        trim($_POST["faculty_department"] ?? "");


    /*
       EXISTING:
       Department for which notice is published
    */

    $department =
        trim($_POST["department"] ?? "");


    $category =
        trim($_POST["category"] ?? "");


    $title =
        trim($_POST["title"] ?? "");


    $deadline =
        trim($_POST["deadline"] ?? "");


    /*
       Empty deadline becomes NULL.
       This prevents random dates such as
       30 Nov -0001.
    */

    if ($deadline === "") {
        $deadline = null;
    }


    $semester =
        trim($_POST["semester"] ?? "");


    $studyYear =
        trim($_POST["study_year"] ?? "");


    $scholarshipCategory =
        trim($_POST["scholarship_category"] ?? "");


    /* =====================================================
       VALIDATION
    ===================================================== */

    if ($facultyName === "") {

        $message = "Please enter faculty name.";
        $messageType = "error";

    } elseif ($facultyDepartment === "") {

        $message = "Please select faculty department.";
        $messageType = "error";

    } elseif ($department === "") {

        $message = "Please select notice department.";
        $messageType = "error";

    } elseif ($category === "") {

        $message = "Please select category.";
        $messageType = "error";

    } else {

        if ($category !== "Scholarship") {
            $scholarshipCategory = "";
        }


        /* =================================================
           FILE UPLOAD
        ================================================= */

        $newFileName = "";
        $newFileType = "";

        if (
            isset($_FILES["notice_file"]) &&
            $_FILES["notice_file"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            $uploadError =
                intval($_FILES["notice_file"]["error"]);


            if ($uploadError !== UPLOAD_ERR_OK) {

                $message =
                    "File upload failed. Error code: " .
                    $uploadError;

                $messageType = "error";

            } elseif (
                !is_uploaded_file(
                    $_FILES["notice_file"]["tmp_name"]
                )
            ) {

                $message =
                    "Invalid uploaded file.";

                $messageType = "error";

            } else {

                $originalName =
                    basename(
                        $_FILES["notice_file"]["name"]
                    );


                $extension =
                    strtolower(
                        pathinfo(
                            $originalName,
                            PATHINFO_EXTENSION
                        )
                    );


                $allowed = array(
                    "pdf",
                    "jpg",
                    "jpeg",
                    "png",
                    "gif",
                    "webp",
                    "mp4",
                    "webm",
                    "mov"
                );


                if (
                    !in_array(
                        $extension,
                        $allowed,
                        true
                    )
                ) {

                    $message =
                        "File type is not allowed. Use PDF, JPG, PNG, WEBP, MP4, WEBM or MOV.";

                    $messageType = "error";

                } else {

                    if (!is_dir($uploadDir)) {

                        @mkdir(
                            $uploadDir,
                            0777,
                            true
                        );
                    }


                    if (
                        !is_dir($uploadDir) ||
                        !is_writable($uploadDir)
                    ) {

                        $message =
                            "Upload folder is not writable.";

                        $messageType = "error";

                    } else {

                        $newFileName =
                            date("YmdHis") .
                            "_" .
                            mt_rand(10000, 99999) .
                            "." .
                            $extension;


                        $destination =
                            $uploadDir .
                            $newFileName;


                        if (
                            move_uploaded_file(
                                $_FILES["notice_file"]["tmp_name"],
                                $destination
                            )
                        ) {

                            if (
                                in_array(
                                    $extension,
                                    array(
                                        "jpg",
                                        "jpeg",
                                        "png",
                                        "gif",
                                        "webp"
                                    ),
                                    true
                                )
                            ) {

                                $newFileType = "image";

                            } elseif (
                                $extension === "pdf"
                            ) {

                                $newFileType = "pdf";

                            } else {

                                $newFileType = "video";
                            }

                        } else {

                            $newFileName = "";

                            $message =
                                "Unable to save uploaded file.";

                            $messageType = "error";
                        }
                    }
                }
            }
        }


        /* =================================================
           CONTINUE
        ================================================= */

        if ($messageType !== "error") {


            /* =============================================
               UPDATE EXISTING NOTICE
            ============================================= */

            if ($postedId > 0) {

                $oldFile = "";


                $stmt = $db->prepare(
                    "SELECT file_name
                     FROM notices
                     WHERE id = ?"
                );


                if ($stmt) {

                    $stmt->bind_param(
                        "i",
                        $postedId
                    );

                    $stmt->execute();

                    $result =
                        $stmt->get_result();


                    if (
                        $result &&
                        $result->num_rows > 0
                    ) {

                        $old =
                            $result->fetch_assoc();

                        $oldFile =
                            $old["file_name"] ?? "";
                    }

                    $stmt->close();
                }


                /*
                   All existing fields are retained.
                */

                $setParts = array();
                $values = array();
                $types = "";


                $fields = array(

                    "category" =>
                        $category,

                    "title" =>
                        $title,

                    "faculty_name" =>
                        $facultyName,

                    "faculty_department" =>
                        $facultyDepartment,

                    "department" =>
                        $department,

                    "deadline" =>
                        $deadline,

                    "semester" =>
                        $semester,

                    "study_year" =>
                        $studyYear,

                    "scholarship_category" =>
                        $scholarshipCategory
                );


                foreach (
                    $fields as $field => $value
                ) {

                    if (
                        column_exists(
                            $db,
                            $field
                        )
                    ) {

                        $setParts[] =
                            $field . " = ?";

                        $values[] =
                            $value;

                        $types .= "s";
                    }
                }


                /*
                   Replace uploaded file only if
                   a new file was selected.
                */

                if (
                    $newFileName !== "" &&
                    column_exists(
                        $db,
                        "file_name"
                    )
                ) {

                    $setParts[] =
                        "file_name = ?";

                    $values[] =
                        $newFileName;

                    $types .= "s";
                }


                if (
                    $newFileType !== "" &&
                    column_exists(
                        $db,
                        "file_type"
                    )
                ) {

                    $setParts[] =
                        "file_type = ?";

                    $values[] =
                        $newFileType;

                    $types .= "s";
                }


                /*
                   Automatically update published time
                   when notice is edited.
                */

                if (
                    column_exists(
                        $db,
                        "upload_time"
                    )
                ) {

                    $setParts[] =
                        "upload_time = NOW()";
                }


                $sql =
                    "UPDATE notices SET " .
                    implode(
                        ", ",
                        $setParts
                    ) .
                    " WHERE id = ?";


                $values[] =
                    $postedId;

                $types .= "i";


                $stmt =
                    $db->prepare($sql);


                if ($stmt) {

                    $bind =
                        array($types);


                    foreach (
                        $values as $key => $value
                    ) {

                        $bind[] =
                            &$values[$key];
                    }


                    call_user_func_array(
                        array(
                            $stmt,
                            "bind_param"
                        ),
                        $bind
                    );


                    if ($stmt->execute()) {

                        /*
                           Delete old file only after
                           successful update.
                        */

                        if (
                            $newFileName !== "" &&
                            $oldFile !== "" &&
                            file_exists(
                                $uploadDir .
                                basename($oldFile)
                            )
                        ) {

                            @unlink(
                                $uploadDir .
                                basename($oldFile)
                            );
                        }


                        $message =
                            "Notice updated successfully.";

                        $messageType =
                            "success";


                        $editId = 0;
                        $editNotice = null;

                    } else {

                        if (
                            $newFileName !== "" &&
                            file_exists(
                                $uploadDir .
                                $newFileName
                            )
                        ) {

                            @unlink(
                                $uploadDir .
                                $newFileName
                            );
                        }


                        $message =
                            "Database error: " .
                            $stmt->error;

                        $messageType =
                            "error";
                    }


                    $stmt->close();

                } else {

                    $message =
                        "Unable to prepare update: " .
                        $db->error;

                    $messageType =
                        "error";
                }


            /*
               =============================================
               INSERT NEW NOTICE
               =============================================
            */

            } else {

                $columns = array();
                $placeholders = array();
                $values = array();
                $types = "";


                $fields = array(

                    "category" =>
                        $category,

                    "title" =>
                        $title,

                    "faculty_name" =>
                        $facultyName,

                    "faculty_department" =>
                        $facultyDepartment,

                    "department" =>
                        $department,

                    "deadline" =>
                        $deadline,

                    "semester" =>
                        $semester,

                    "study_year" =>
                        $studyYear,

                    "scholarship_category" =>
                        $scholarshipCategory
                );


                foreach (
                    $fields as $field => $value
                ) {

                    if (
                        column_exists(
                            $db,
                            $field
                        )
                    ) {

                        $columns[] =
                            $field;

                        $placeholders[] =
                            "?";

                        $values[] =
                            $value;

                        $types .= "s";
                    }
                }


                if (
                    column_exists(
                        $db,
                        "file_name"
                    )
                ) {

                    $columns[] =
                        "file_name";

                    $placeholders[] =
                        "?";

                    $values[] =
                        $newFileName;

                    $types .= "s";
                }


                if (
                    column_exists(
                        $db,
                        "file_type"
                    )
                ) {

                    $columns[] =
                        "file_type";

                    $placeholders[] =
                        "?";

                    $values[] =
                        $newFileType;

                    $types .= "s";
                }


                if (
                    column_exists(
                        $db,
                        "upload_time"
                    )
                ) {

                    $columns[] =
                        "upload_time";

                    $placeholders[] =
                        "NOW()";
                }


                $sql =
                    "INSERT INTO notices (" .
                    implode(
                        ", ",
                        $columns
                    ) .
                    ") VALUES (" .
                    implode(
                        ", ",
                        $placeholders
                    ) .
                    ")";


                $stmt =
                    $db->prepare($sql);


                if ($stmt) {

                    if (count($values) > 0) {

                        $bind =
                            array($types);


                        foreach (
                            $values as $key => $value
                        ) {

                            $bind[] =
                                &$values[$key];
                        }


                        call_user_func_array(
                            array(
                                $stmt,
                                "bind_param"
                            ),
                            $bind
                        );
                    }


                    if ($stmt->execute()) {

                        $message =
                            "Notice published successfully.";

                        $messageType =
                            "success";

                    } else {

                        if (
                            $newFileName !== "" &&
                            file_exists(
                                $uploadDir .
                                $newFileName
                            )
                        ) {

                            @unlink(
                                $uploadDir .
                                $newFileName
                            );
                        }


                        $message =
                            "Database error: " .
                            $stmt->error;

                        $messageType =
                            "error";
                    }


                    $stmt->close();

                } else {

                    $message =
                        "Unable to prepare query: " .
                        $db->error;

                    $messageType =
                        "error";
                }
            }
        }
    }
}


/* =========================================================
   GET ALL NOTICES
========================================================= */

$notices = array();

$result = $db->query(
    "SELECT *
     FROM notices
     ORDER BY upload_time DESC, id DESC"
);

if ($result) {

    while (
        $row = $result->fetch_assoc()
    ) {

        $notices[] = $row;
    }
}


$totalNotices =
    count($notices);


/* =========================================================
   PUBLISHED NOTICE SEARCH
========================================================= */

$publishedSearch =
    isset($_GET["published_search"])
    ? trim($_GET["published_search"])
    : "";


$displayNotices = array();


foreach (
    $notices as $notice
) {

    if ($publishedSearch === "") {

        $displayNotices[] =
            $notice;

        continue;
    }


    /*
       Search all useful fields.
    */

    $searchFields = array(

        "title",
        "category",
        "faculty_name",
        "faculty_department",
        "department",
        "study_year",
        "target_year",
        "semester",
        "scholarship_category",
        "deadline",
        "description",
        "notice",
        "content",
        "file_name"
    );


    $searchText = "";


    foreach (
        $searchFields as $field
    ) {

        if (
            isset($notice[$field])
        ) {

            $searchText .=
                " " .
                $notice[$field];
        }
    }


    if (
        stripos(
            $searchText,
            $publishedSearch
        ) !== false
    ) {

        $displayNotices[] =
            $notice;
    }
}


$displayNoticeCount =
    count($displayNotices);


/* =========================================================
   OPTIONS
========================================================= */

$categories = array(

    "Placement",
    "Scholarship",
    "Exams",
    "Hackathon",
    "Events",
    "Workshops",
    "Circulars",
    "Holidays"
);


/*
   These departments are used for:
   1. Faculty Department
   2. Notice For Department
*/

$departments = array(

    "CSE",
    "CSE (AI & ML)",
    "AIDS",
    "ISE",
    "ECE",
    "EEE",
    "ME",
    "CIVIL",
    "MBA",
    "MCA"
);


/*
   Notice target department needs
   All Departments as well.
*/

$noticeDepartments = array(

    "All Departments",
    "CSE",
    "CSE (AI & ML)",
    "AIDS",
    "ISE",
    "ECE",
    "EEE",
    "ME",
    "CIVIL",
    "MBA",
    "MCA"
);


$scholarshipCategories = array(

    "Everyone",
    "SC",
    "ST",
    "OBC",
    "GM"
);


$studyYears = array(

    "All Years",
    "1st Year",
    "2nd Year",
    "3rd Year",
    "4th Year"
);


$semesters = array(

    "All Semesters",
    "1st Semester",
    "2nd Semester",
    "3rd Semester",
    "4th Semester",
    "5th Semester",
    "6th Semester",
    "7th Semester",
    "8th Semester"
);

?>
<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
Faculty Dashboard - GSSSIETW
</title>


<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #fff8fb;

    color: #222;
}


/* =====================================================
   HEADER
===================================================== */

.header {

    background:
        linear-gradient(
            135deg,
            #d50062,
            #a90052
        );

    color: white;

    padding: 20px;
}


.header-inner {

    max-width: 1200px;

    margin: auto;

    display: flex;

    justify-content:
        space-between;

    align-items:
        center;

    gap: 20px;
}


.header h1 {

    margin: 0;

    font-size: 27px;
}


.header p {

    margin: 7px 0 0;

    font-size: 13px;
}


.home-btn {

    background: white;

    color: #b40057;

    padding:
        10px 15px;

    border-radius: 8px;

    font-weight: bold;

    text-decoration: none;
}


/* =====================================================
   CONTAINER
===================================================== */

.container {

    max-width: 1200px;

    margin:
        20px auto;

    padding:
        0 15px;
}


/* =====================================================
   CARD
===================================================== */

.card {

    background: white;

    border:
        1px solid #eadfe5;

    border-radius: 12px;

    padding: 18px;

    margin-bottom: 18px;

    box-shadow:
        0 3px 10px
        rgba(0,0,0,0.06);
}


.card h2 {

    margin-top: 0;

    color: #b40057;
}


/* =====================================================
   MESSAGE
===================================================== */

.message {

    padding: 13px;

    border-radius: 8px;

    margin-bottom: 15px;

    font-weight: bold;
}


.message.success {

    background: #e9f8ee;

    color: #207a38;

    border:
        1px solid #b7dfc2;
}


.message.error {

    background: #fff0f0;

    color: #b00020;

    border:
        1px solid #efb4b4;
}


/* =====================================================
   FORM
===================================================== */

.form-grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 15px;
}


.form-group {

    display: flex;

    flex-direction:
        column;
}


.form-group.full {

    grid-column:
        1 / -1;
}


label {

    font-weight: bold;

    margin-bottom: 6px;

    font-size: 14px;
}


input,
select {

    width: 100%;

    padding: 11px;

    border:
        1px solid #d8cfd5;

    border-radius: 8px;

    font-size: 14px;

    background: white;
}


input:focus,
select:focus {

    outline: none;

    border-color: #d50062;

    box-shadow:
        0 0 0 2px
        rgba(213,0,98,0.08);
}


.optional {

    font-size: 11px;

    color: #777;

    font-weight: normal;
}


/* =====================================================
   NEW FACULTY DEPARTMENT INFORMATION
===================================================== */

.field-note {

    margin-top: 5px;

    font-size: 11px;

    color: #777;
}


/* =====================================================
   BUTTONS
===================================================== */

.buttons {

    display: flex;

    gap: 10px;

    margin-top: 15px;

    flex-wrap: wrap;
}


.btn {

    border: 0;

    padding:
        11px 20px;

    border-radius: 8px;

    font-weight: bold;

    cursor: pointer;

    text-decoration: none;

    display: inline-block;
}


.publish-btn {

    background: #d50062;

    color: white;
}


.clear-btn {

    background: #eeeeee;

    color: #333;
}


.edit-btn {

    background: #fff0c7;

    color: #805900;
}


.delete-btn {

    background: #ffe8e8;

    color: #b00020;
}


.view-btn {

    background: #fff0f6;

    color: #b40057;
}


/* =====================================================
   SCHOLARSHIP
===================================================== */

.scholarship-box {

    background: #fff8fb;

    border:
        1px solid #efd9e4;

    border-radius: 9px;

    padding: 12px;

    margin-top: 5px;
}


/* =====================================================
   PUBLISHED SEARCH
===================================================== */

.published-search-box {

    background: #fff8fb;

    border:
        1px solid #efd9e4;

    border-radius: 10px;

    padding: 12px;

    margin-bottom: 15px;
}


.published-search-row {

    display: flex;

    gap: 9px;

    align-items:
        stretch;
}


.published-search-row input {

    flex: 1;

    min-width: 0;

    padding:
        12px 13px;

    border:
        1px solid #d9d1d6;

    border-radius: 8px;

    font-size: 14px;
}


.published-search-row input:focus {

    border-color: #d50062;

    box-shadow:
        0 0 0 2px
        rgba(213,0,98,0.08);
}


.published-search-btn {

    border: 0;

    background: #d50062;

    color: white;

    border-radius: 8px;

    padding:
        0 18px;

    font-weight: bold;

    cursor: pointer;
}


.published-search-clear {

    display: flex;

    align-items:
        center;

    justify-content:
        center;

    background: #eeeeee;

    color: #333;

    padding:
        0 16px;

    border-radius: 8px;

    font-weight: bold;

    text-decoration: none;
}


.published-search-help {

    margin-top: 8px;

    font-size: 12px;

    color: #666;
}


.published-search-result {

    margin-top: 8px;

    font-size: 12px;

    color: #b40057;

    font-weight: bold;
}


/* =====================================================
   TABLE
===================================================== */

.table-wrap {

    width: 100%;

    overflow-x: auto;
}


table {

    width: 100%;

    min-width: 1200px;

    border-collapse:
        collapse;
}


th {

    background: #fff0f6;

    padding: 11px;

    text-align: left;

    font-size: 13px;
}


td {

    padding: 11px;

    border-bottom:
        1px solid #eeeeee;

    font-size: 13px;

    vertical-align:
        middle;
}


tr:hover {

    background: #fff9fc;
}


/* =====================================================
   CATEGORY
===================================================== */

.category {

    display: inline-block;

    padding:
        5px 9px;

    border-radius: 7px;

    background: #fff0f6;

    color: #b40057;

    font-weight: bold;

    font-size: 12px;
}


/* =====================================================
   FILE
===================================================== */

.file-link {

    color: #d50062;

    font-weight: bold;

    text-decoration: none;
}


.file-link:hover {

    text-decoration:
        underline;
}


/* =====================================================
   FACULTY DETAILS IN TABLE
===================================================== */

.faculty-name {

    font-weight: bold;

    color: #222;
}


.faculty-dept {

    display: block;

    margin-top: 4px;

    font-size: 11px;

    color: #777;
}


.faculty-time {

    display: block;

    margin-top: 3px;

    font-size: 10px;

    color: #999;
}


/* =====================================================
   EMPTY
===================================================== */

.empty {

    text-align: center;

    padding: 30px;

    color: #777;
}


/* =====================================================
   MOBILE
===================================================== */

@media(max-width:750px) {

    .header-inner {

        display: block;
    }


    .header h1 {

        font-size: 22px;
    }


    .home-btn {

        display: inline-block;

        margin-top: 12px;
    }


    .form-grid {

        grid-template-columns:
            1fr;
    }


    .form-group.full {

        grid-column:
            auto;
    }


    .published-search-row {

        display: grid;

        grid-template-columns:
            1fr;
    }


    .published-search-btn,
    .published-search-clear {

        width: 100%;

        min-height: 42px;

        padding: 10px;

        text-align: center;
    }


    .card {

        padding: 13px;
    }


    .buttons {

        display: grid;

        grid-template-columns:
            1fr;
    }


    .btn {

        text-align: center;

        width: 100%;
    }
}

</style>

</head>


<body>


<!-- =====================================================
     HEADER
===================================================== -->

<header class="header">

<div class="header-inner">

<div>

<h1>
👤 Faculty Dashboard
</h1>

<p>
GSSSIETW, Mysore -
Digital Notice Board
</p>

</div>


<a
    href="index.php"
    class="home-btn"
>
🏠 Student Dashboard
</a>

</div>

</header>


<div class="container">


<?php if ($message !== "") { ?>

<div
    class="message <?php echo e($messageType); ?>"
>
<?php echo e($message); ?>
</div>

<?php } ?>


<!-- =====================================================
     PUBLISH / EDIT NOTICE
===================================================== -->

<div class="card">

<h2>

<?php

if ($editId > 0) {

    echo "✏️ Edit Notice";

} else {

    echo "📢 Publish New Notice";
}

?>

</h2>


<form
    method="POST"
    enctype="multipart/form-data"
>


<input
    type="hidden"
    name="save_notice"
    value="1"
>


<input
    type="hidden"
    name="notice_id"
    value="<?php echo $editId; ?>"
>


<div class="form-grid">


<!-- =====================================================
     FACULTY NAME
===================================================== -->

<div class="form-group">

<label>
Faculty Name *
</label>

<input
    type="text"
    name="faculty_name"
    required
    value="<?php echo e($facultyName); ?>"
    placeholder="Enter faculty name"
>

</div>


<!-- =====================================================
     FACULTY DEPARTMENT - NEW
===================================================== -->

<div class="form-group">

<label>
Faculty Department *
</label>

<select
    name="faculty_department"
    required
>

<option value="">
Select Faculty Department
</option>


<?php foreach (
    $departments as $dept
) { ?>

<option
    value="<?php echo e($dept); ?>"
    <?php

    echo
        $facultyDepartment === $dept
        ? "selected"
        : "";

    ?>
>

<?php echo e($dept); ?>

</option>

<?php } ?>

</select>


<div class="field-note">
Department where the faculty member belongs.
</div>

</div>


<!-- =====================================================
     NOTICE FOR DEPARTMENT - EXISTING FEATURE
===================================================== -->

<div class="form-group">

<label>
Notice For Department *
</label>

<select
    name="department"
    required
>

<option value="">
Select Department
</option>


<?php foreach (
    $noticeDepartments as $dept
) { ?>

<option
    value="<?php echo e($dept); ?>"
    <?php

    echo
        $department === $dept
        ? "selected"
        : "";

    ?>
>

<?php echo e($dept); ?>

</option>

<?php } ?>

</select>


<div class="field-note">
Department of students who should see this notice.
</div>

</div>


<!-- =====================================================
     CATEGORY
===================================================== -->

<div class="form-group">

<label>
Category *
</label>

<select
    name="category"
    id="category"
    required
>

<option value="">
Select Category
</option>


<?php foreach (
    $categories as $cat
) { ?>

<option
    value="<?php echo e($cat); ?>"
    <?php

    echo
        $category === $cat
        ? "selected"
        : "";

    ?>
>

<?php echo e($cat); ?>

</option>

<?php } ?>

</select>

</div>


<!-- =====================================================
     TITLE
===================================================== -->

<div class="form-group">

<label>
Notice Title
<span class="optional">
(Optional)
</span>
</label>

<input
    type="text"
    name="title"
    value="<?php echo e($title); ?>"
    placeholder="Optional notice title"
>

</div>


<!-- =====================================================
     YEAR
===================================================== -->

<div class="form-group">

<label>
Year
<span class="optional">
(Optional)
</span>
</label>

<select
    name="study_year"
>

<option value="">
Select Year
</option>


<?php foreach (
    $studyYears as $year
) { ?>

<option
    value="<?php echo e($year); ?>"
    <?php

    echo
        $studyYear === $year
        ? "selected"
        : "";

    ?>
>

<?php echo e($year); ?>

</option>

<?php } ?>

</select>

</div>


<!-- =====================================================
     SEMESTER
===================================================== -->

<div class="form-group">

<label>
Semester
<span class="optional">
(Optional)
</span>
</label>

<select
    name="semester"
>

<option value="">
Select Semester
</option>


<?php foreach (
    $semesters as $sem
) { ?>

<option
    value="<?php echo e($sem); ?>"
    <?php

    echo
        $semester === $sem
        ? "selected"
        : "";

    ?>
>

<?php echo e($sem); ?>

</option>

<?php } ?>

</select>

</div>


<!-- =====================================================
     DEADLINE
===================================================== -->

<div class="form-group">

<label>
Deadline
<span class="optional">
(Optional)
</span>
</label>

<input
    type="date"
    name="deadline"
    value="<?php echo e($deadline); ?>"
>

<div class="field-note">
Leave empty if the notice has no deadline.
</div>

</div>


<!-- =====================================================
     SCHOLARSHIP
===================================================== -->

<div
    class="form-group"
    id="scholarshipBox"
>

<label>

Scholarship Category

<span class="optional">
(Optional for scholarship notices)
</span>

</label>


<select
    name="scholarship_category"
>

<option value="">
Select Category
</option>


<?php foreach (
    $scholarshipCategories as $sc
) { ?>

<option
    value="<?php echo e($sc); ?>"
    <?php

    echo
        $scholarshipCategory === $sc
        ? "selected"
        : "";

    ?>
>

<?php echo e($sc); ?>

</option>

<?php } ?>

</select>

</div>


<!-- =====================================================
     FILE
===================================================== -->

<div
    class="form-group full"
>

<label>

Upload Notice File

<span class="optional">
(PDF / Image / Video - MP4 recommended)
</span>

</label>


<input
    type="file"
    name="notice_file"
    accept="
    .pdf,
    .jpg,
    .jpeg,
    .png,
    .gif,
    .webp,
    .mp4,
    .webm,
    .mov
"
>


<?php if (
    $editNotice &&
    !empty(
        $editNotice["file_name"]
    )
) { ?>

<div
    style="
    margin-top:8px;
    font-size:12px;
    color:#555;
    "
>

Current file:

<strong>

<?php

echo e(
    $editNotice["file_name"]
);

?>

</strong>

</div>

<?php } ?>


<div
    style="
    margin-top:7px;
    font-size:11px;
    color:#777;
    "
>

Supported:

PDF, JPG, JPEG, PNG,
GIF, WEBP, MP4, WEBM and MOV.

</div>

</div>


</div>


<!-- =====================================================
     BUTTONS
===================================================== -->

<div class="buttons">

<button
    type="submit"
    class="btn publish-btn"
>

<?php

if ($editId > 0) {

    echo "✏️ Update Notice";

} else {

    echo "📢 Publish Notice";
}

?>

</button>


<a
    href="faculty.php"
    class="btn clear-btn"
>
🔄 Clear
</a>

</div>


</form>

</div>


<!-- =====================================================
     PUBLISHED NOTICES
===================================================== -->

<div class="card">


<div
    style="
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    margin-bottom:15px;
    "
>

<h2 style="margin:0;">
📋 Published Notices
</h2>


<strong>
Total:
<?php echo $totalNotices; ?>
</strong>

</div>


<!-- =====================================================
     SEARCH
===================================================== -->

<div class="published-search-box">

<form
    method="GET"
    action="faculty.php"
>


<div class="published-search-row">


<input
    type="text"
    name="published_search"
    value="<?php
        echo e($publishedSearch);
    ?>"
    placeholder="🔍 Search by title, category, department, faculty, year, semester or keyword..."
    autocomplete="off"
>


<button
    type="submit"
    class="published-search-btn"
>
🔍 Search
</button>


<?php if (
    $publishedSearch !== ""
) { ?>

<a
    href="faculty.php"
    class="published-search-clear"
>
✕ Clear
</a>

<?php } ?>


</div>


<div class="published-search-help">

Search works with:

<b>
notice title,
category,
faculty,
faculty department,
notice department,
year,
semester,
scholarship,
deadline
</b>

and notice-related keywords.

</div>


<?php if (
    $publishedSearch !== ""
) { ?>

<div class="published-search-result">

Showing

<?php echo $displayNoticeCount; ?>

result<?php

echo
    $displayNoticeCount == 1
    ? ""
    : "s";

?>

for

“<?php echo e(
    $publishedSearch
); ?>”

</div>

<?php } ?>


</form>

</div>


<!-- =====================================================
     TABLE
===================================================== -->

<?php if (
    count($displayNotices) > 0
) { ?>

<div class="table-wrap">

<table>

<thead>

<tr>

<th>#</th>

<th>Title</th>

<th>Category</th>

<th>Faculty</th>

<th>Department</th>

<th>Year</th>

<th>Semester</th>

<th>Scholarship</th>

<th>Deadline</th>

<th>File</th>

<th>Actions</th>

</tr>

</thead>


<tbody>


<?php

$count = 1;

foreach (
    $displayNotices as $notice
) {


    $noticeTitle =
        trim(
            $notice["title"] ?? ""
        );


    if ($noticeTitle === "") {

        $noticeTitle =
            "Untitled Notice";
    }

?>


<tr>


<!-- NUMBER -->

<td>

<?php echo $count++; ?>

</td>


<!-- TITLE -->

<td>

<strong>

<?php echo e(
    $noticeTitle
); ?>

</strong>

</td>


<!-- CATEGORY -->

<td>

<span class="category">

<?php echo e(
    $notice["category"] ?? ""
); ?>

</span>

</td>


<!-- =====================================================
     FACULTY
     Faculty name
     Faculty department
     Published date/time
===================================================== -->

<td>

<div class="faculty-name">

<?php echo e(
    $notice["faculty_name"] ?? ""
); ?>

</div>


<?php

$facultyDept =
    trim(
        $notice["faculty_department"] ?? ""
    );

if ($facultyDept !== "") {

?>

<span class="faculty-dept">

🏢 <?php echo e(
    $facultyDept
); ?>

</span>

<?php } ?>


<?php

$uploadTime =
    $notice["upload_time"] ?? "";

if (
    !empty($uploadTime) &&
    $uploadTime !== "0000-00-00 00:00:00"
) {

    $timestamp =
        strtotime($uploadTime);

    if ($timestamp !== false) {

?>

<span class="faculty-time">

🕒 Published:

<?php

echo date(
    "d M Y, h:i A",
    $timestamp
);

?>

</span>

<?php

    }
}

?>

</td>


<!-- =====================================================
     NOTICE FOR DEPARTMENT
===================================================== -->

<td>

<?php

$targetDepartment =
    trim(
        $notice["department"] ?? ""
    );


echo
    $targetDepartment !== ""
    ? e($targetDepartment)
    : "—";

?>

</td>


<!-- YEAR -->

<td>

<?php

if (
    isset(
        $notice["study_year"]
    ) &&
    trim(
        $notice["study_year"]
    ) !== ""
) {

    echo e(
        $notice["study_year"]
    );

} elseif (
    isset(
        $notice["target_year"]
    ) &&
    trim(
        $notice["target_year"]
    ) !== ""
) {

    echo e(
        $notice["target_year"]
    );

} else {

    echo "-";
}

?>

</td>


<!-- SEMESTER -->

<td>

<?php echo e(
    $notice["semester"] ?? "-"
); ?>

</td>


<!-- SCHOLARSHIP -->

<td>

<?php echo e(
    $notice[
        "scholarship_category"
    ] ?? "-"
); ?>

</td>


<!-- DEADLINE -->

<td>

<?php

$noticeDeadline =
    trim(
        $notice["deadline"] ?? ""
    );


if (
    $noticeDeadline !== "" &&
    $noticeDeadline !== "0000-00-00"
) {

    $deadlineTimestamp =
        strtotime($noticeDeadline);


    if (
        $deadlineTimestamp !== false &&
        $deadlineTimestamp > 0
    ) {

        echo e(
            date(
                "d M Y",
                $deadlineTimestamp
            )
        );

    } else {

        echo "—";
    }

} else {

    echo "—";
}

?>

</td>


<!-- FILE -->

<td>

<?php

if (
    !empty(
        $notice["file_name"]
    )
) {


    $fileType =
        $notice["file_type"] ?? "";


    $fileUrl =
        file_url(
            $notice["file_name"]
        );


    if (
        $fileType === "video"
    ) {

?>

<a
    class="file-link"
    target="_blank"
    href="<?php echo e(
        $fileUrl
    ); ?>"
>
🎥 View Video
</a>

<?php

    } elseif (
        $fileType === "pdf"
    ) {

?>

<a
    class="file-link"
    target="_blank"
    href="<?php echo e(
        $fileUrl
    ); ?>"
>
📄 View PDF
</a>

<?php

    } elseif (
        $fileType === "image"
    ) {

?>

<a
    class="file-link"
    target="_blank"
    href="<?php echo e(
        $fileUrl
    ); ?>"
>
🖼️ View Image
</a>

<?php

    } else {

?>

<a
    class="file-link"
    target="_blank"
    href="<?php echo e(
        $fileUrl
    ); ?>"
>
👁️ View
</a>

<?php

    }

} else {

    echo "-";
}

?>

</td>


<!-- =====================================================
     ACTIONS
===================================================== -->

<td>


<a
    href="faculty.php?edit=<?php

        echo intval(
            $notice["id"]
        );


        if (
            $publishedSearch !== ""
        ) {

            echo
                "&published_search=" .
                urlencode(
                    $publishedSearch
                );
        }

    ?>"
    class="btn edit-btn"
>
✏️ Edit
</a>


<a
    href="faculty.php?delete=<?php

        echo intval(
            $notice["id"]
        );


        if (
            $publishedSearch !== ""
        ) {

            echo
                "&published_search=" .
                urlencode(
                    $publishedSearch
                );
        }

    ?>"
    class="btn delete-btn"

    onclick="
        return confirm(
            'Are you sure you want to delete this notice?'
        );
    "
>
🗑️ Delete
</a>


</td>


</tr>


<?php } ?>


</tbody>

</table>

</div>


<?php } else { ?>


<div class="empty">

<?php

if (
    $publishedSearch !== ""
) {

    echo
        "🔎 No published notices found for \"" .
        e($publishedSearch) .
        "\".";

} else {

    echo
        "📭 No notices published yet.";
}

?>

</div>


<?php } ?>


</div>


</div>


<!-- =====================================================
     JAVASCRIPT
===================================================== -->

<script>


/* =========================================================
   SCHOLARSHIP CATEGORY
========================================================= */

function updateScholarshipBox()
{

    var category =
        document.getElementById(
            "category"
        );


    var box =
        document.getElementById(
            "scholarshipBox"
        );


    if (
        !category ||
        !box
    ) {

        return;
    }


    if (
        category.value ===
        "Scholarship"
    ) {

        box.style.display =
            "flex";

    } else {

        box.style.display =
            "none";
    }
}


document.addEventListener(
    "DOMContentLoaded",
    function()
    {

        updateScholarshipBox();


        var category =
            document.getElementById(
                "category"
            );


        if (category) {

            category.addEventListener(
                "change",
                updateScholarshipBox
            );
        }

    }
);

</script>


</body>

</html>