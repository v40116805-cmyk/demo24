<?php
require_once "db.php";

/* =========================================================
   DATABASE CONNECTION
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
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function file_url($name)
{
    if (empty($name)) {
        return "";
    }

    return "uploads/" .
        rawurlencode(
            basename($name)
        );
}

function get_notice_year($row)
{
    if (
        isset($row["deadline"]) &&
        trim($row["deadline"]) !== ""
    ) {
        $date = strtotime(
            $row["deadline"]
        );

        if ($date !== false) {
            return date("Y", $date);
        }
    }

    if (
        isset($row["upload_time"]) &&
        trim($row["upload_time"]) !== ""
    ) {
        $date = strtotime(
            $row["upload_time"]
        );

        if ($date !== false) {
            return date("Y", $date);
        }
    }

    return "";
}


/* =========================================================
   NOTIFICATION DATA ENDPOINT
========================================================= */

if (
    isset($_GET["notification_data"])
) {

    $notificationNotices = array();

    $result = $db->query(
        "SELECT *
         FROM notices
         ORDER BY upload_time DESC, id DESC"
    );

    if ($result) {

        while (
            $row = $result->fetch_assoc()
        ) {

            $notificationData = array(
                "id" =>
                    isset($row["id"])
                    ? (string)$row["id"]
                    : "",

                "title" =>
                    isset($row["title"])
                    ? $row["title"]
                    : "",

                "category" =>
                    isset($row["category"])
                    ? $row["category"]
                    : "",

                "department" =>
                    isset($row["department"])
                    ? $row["department"]
                    : "",

                "faculty_name" =>
                    isset($row["faculty_name"])
                    ? $row["faculty_name"]
                    : "",

                "study_year" =>
                    isset($row["study_year"])
                    ? $row["study_year"]
                    : "",

                "target_year" =>
                    isset($row["target_year"])
                    ? $row["target_year"]
                    : "",

                "semester" =>
                    isset($row["semester"])
                    ? $row["semester"]
                    : "",

                "deadline" =>
                    isset($row["deadline"])
                    ? $row["deadline"]
                    : "",

                "upload_time" =>
                    isset($row["upload_time"])
                    ? $row["upload_time"]
                    : "",

                "updated_at" =>
                    isset($row["updated_at"])
                    ? $row["updated_at"]
                    : "",

                "description" =>
                    isset($row["description"])
                    ? $row["description"]
                    : "",

                "content" =>
                    isset($row["content"])
                    ? $row["content"]
                    : "",

                "notice" =>
                    isset($row["notice"])
                    ? $row["notice"]
                    : "",

                "file_name" =>
                    isset($row["file_name"])
                    ? $row["file_name"]
                    : ""
            );

            $notificationData["signature"] =
                hash(
                    "sha256",
                    json_encode(
                        $notificationData,
                        JSON_UNESCAPED_UNICODE
                    )
                );

            $notificationNotices[] =
                $notificationData;
        }
    }

    header(
        "Content-Type: application/json; charset=utf-8"
    );

    echo json_encode(
        array(
            "success" => true,
            "notices" =>
                $notificationNotices
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/* =========================================================
   CATEGORIES
========================================================= */

$categories = array(
    "Placement"   => "💼",
    "Scholarship" => "🎓",
    "Exams"       => "📄",
    "Hackathon"   => "🏆",
    "Events"      => "🎉",
    "Workshops"   => "👥",
    "Circulars"   => "📜",
    "Holidays"    => "🏝️"
);

$category_classes = array(
    "Placement"   => "placement",
    "Scholarship" => "scholarship",
    "Exams"       => "exams",
    "Hackathon"   => "hackathon",
    "Events"      => "events",
    "Workshops"   => "workshops",
    "Circulars"   => "circulars",
    "Holidays"   => "holidays"
);


/* =========================================================
   FILTER OPTIONS
========================================================= */

$departments = array(
    "AIDS",
    "CSE-AIML",
    "CSE",
    "EEE",
    "ECE",
    "ISE",
    "All Departments"
);

$examYears = array(
    "1st Year",
    "2nd Year",
    "3rd Year",
    "4th Year"
);

$semesters = array(
    "1st Semester",
    "2nd Semester",
    "3rd Semester",
    "4th Semester",
    "5th Semester",
    "6th Semester",
    "7th Semester",
    "8th Semester",
    "All Semesters"
);

$scholarshipCategories = array(
    "SC",
    "ST",
    "OBC",
    "General"
);


/* =========================================================
   SEARCH SHORTCUTS
========================================================= */

$shortcuts = array(
    "p" => "Placement",
    "s" => "Scholarship",
    "e" => "Exams",
    "h" => "Hackathon",
    "v" => "Events",
    "w" => "Workshops",
    "c" => "Circulars",
    "f" => "Holidays"
);


/* =========================================================
   GET VALUES
========================================================= */

$q = isset($_GET["q"])
    ? trim($_GET["q"])
    : "";

$selectedCategory =
    isset($_GET["category"])
    ? trim($_GET["category"])
    : "";

$selectedYear =
    isset($_GET["year"])
    ? trim($_GET["year"])
    : "";

$selectedSemester =
    isset($_GET["semester"])
    ? trim($_GET["semester"])
    : "";

$selectedDepartment =
    isset($_GET["department"])
    ? trim($_GET["department"])
    : "";

$selectedScholarship =
    isset($_GET["scholarship"])
    ? trim($_GET["scholarship"])
    : "";

$archiveYear =
    isset($_GET["archive_year"])
    ? trim($_GET["archive_year"])
    : "";


/* =========================================================
   SHORTCUT SEARCH
========================================================= */

if (
    $q !== "" &&
    strlen($q) === 1 &&
    isset(
        $shortcuts[
            strtolower($q)
        ]
    )
) {
    $selectedCategory =
        $shortcuts[
            strtolower($q)
        ];
}


/* =========================================================
   VALIDATE CATEGORY
========================================================= */

if (
    $selectedCategory !== "" &&
    !isset(
        $categories[
            $selectedCategory
        ]
    )
) {
    $selectedCategory = "";
}


/* =========================================================
   GET ALL NOTICES
========================================================= */

$allNotices = array();

$result = $db->query(
    "SELECT *
     FROM notices
     ORDER BY upload_time DESC, id DESC"
);

if ($result) {

    while (
        $row = $result->fetch_assoc()
    ) {
        $allNotices[] = $row;
    }
}


/* =========================================================
   FILTER NOTICES
========================================================= */

$filtered = array();

foreach (
    $allNotices as $row
) {

    $match = true;


    /* CATEGORY */

    if (
        $selectedCategory !== ""
    ) {

        $rowCategory =
            isset($row["category"])
            ? trim($row["category"])
            : "";

        if (
            strcasecmp(
                $rowCategory,
                $selectedCategory
            ) !== 0
        ) {
            $match = false;
        }
    }


    /* EXAM YEAR */

    if (
        $selectedYear !== "" &&
        $selectedCategory === "Exams"
    ) {

        $rowYear = "";

        if (
            isset($row["study_year"]) &&
            trim($row["study_year"]) !== ""
        ) {

            $rowYear =
                trim(
                    $row["study_year"]
                );

        } elseif (
            isset($row["target_year"]) &&
            trim($row["target_year"]) !== ""
        ) {

            $rowYear =
                trim(
                    $row["target_year"]
                );
        }

        if (
            strcasecmp(
                $rowYear,
                $selectedYear
            ) !== 0
        ) {
            $match = false;
        }
    }


    /* SEMESTER */

    if (
        $selectedSemester !== "" &&
        $selectedCategory === "Exams"
    ) {

        $rowSemester =
            isset($row["semester"])
            ? trim($row["semester"])
            : "";

        if (
            strcasecmp(
                $rowSemester,
                $selectedSemester
            ) !== 0
        ) {
            $match = false;
        }
    }


    /* DEPARTMENT */

    if (
        $selectedDepartment !== "" &&
        $selectedCategory === "Exams"
    ) {

        $rowDepartment =
            isset($row["department"])
            ? trim($row["department"])
            : "";

        if (
            strcasecmp(
                $rowDepartment,
                $selectedDepartment
            ) !== 0
        ) {
            $match = false;
        }
    }


    /* SCHOLARSHIP */

    if (
        $selectedScholarship !== "" &&
        $selectedCategory === "Scholarship"
    ) {

        $rowScholarship =
            isset(
                $row[
                    "scholarship_category"
                ]
            )
            ? trim(
                $row[
                    "scholarship_category"
                ]
            )
            : "";

        if (
            strcasecmp(
                $rowScholarship,
                $selectedScholarship
            ) !== 0
        ) {
            $match = false;
        }
    }


    /* TEXT SEARCH */

    if ($q !== "") {

        $isShortcut =
            strlen($q) === 1 &&
            isset(
                $shortcuts[
                    strtolower($q)
                ]
            );

        if (!$isShortcut) {

            $searchText = "";

            $searchFields = array(
                "title",
                "category",
                "faculty_name",
                "department",
                "study_year",
                "target_year",
                "semester",
                "scholarship_category",
                "description",
                "notice",
                "content",
                "deadline"
            );

            foreach (
                $searchFields as $field
            ) {

                if (
                    isset($row[$field])
                ) {
                    $searchText .=
                        " " .
                        $row[$field];
                }
            }

            if (
                stripos(
                    $searchText,
                    $q
                ) === false
            ) {
                $match = false;
            }
        }
    }


    if ($match) {
        $filtered[] = $row;
    }
}


/* =========================================================
   CATEGORY COUNTS
========================================================= */

$counts = array();

foreach (
    $categories as $cat => $icon
) {

    $counts[$cat] = 0;

    foreach (
        $allNotices as $row
    ) {

        if (
            isset($row["category"]) &&
            strcasecmp(
                trim($row["category"]),
                $cat
            ) === 0
        ) {
            $counts[$cat]++;
        }
    }
}


/* =========================================================
   TODAY
========================================================= */

$today = new DateTime("today");


/* =========================================================
   UPCOMING DEADLINES
========================================================= */

$upcoming = array();

foreach (
    $allNotices as $row
) {

    if (
        !isset($row["deadline"]) ||
        empty($row["deadline"])
    ) {
        continue;
    }

    $deadlineDate =
        DateTime::createFromFormat(
            "Y-m-d",
            $row["deadline"]
        );

    if (!$deadlineDate) {
        continue;
    }

    $days =
        (int)$today
        ->diff($deadlineDate)
        ->format("%r%a");

    if ($days >= 0) {

        $row["_days"] = $days;

        $upcoming[] = $row;
    }
}

usort(
    $upcoming,
    function ($a, $b) {

        return
            intval($a["_days"])
            -
            intval($b["_days"]);
    }
);

$upcoming =
    array_slice(
        $upcoming,
        0,
        4
    );


/* =========================================================
   PREVIOUS YEAR NOTICES
========================================================= */

$currentYear =
    date("Y");

$previousNotices =
    array();

foreach (
    $allNotices as $row
) {

    $noticeYear =
        get_notice_year($row);

    if (
        $noticeYear === ""
    ) {
        continue;
    }

    if (
        intval($noticeYear) <
        intval($currentYear)
    ) {

        if (
            !isset(
                $previousNotices[
                    $noticeYear
                ]
            )
        ) {

            $previousNotices[
                $noticeYear
            ] = array();
        }

        $previousNotices[
            $noticeYear
        ][] = $row;
    }
}

krsort(
    $previousNotices,
    SORT_NUMERIC
);


/* =========================================================
   SELECTED ARCHIVE
========================================================= */

$selectedArchiveNotices =
    array();

if (
    $archiveYear !== "" &&
    isset(
        $previousNotices[
            $archiveYear
        ]
    )
) {

    $selectedArchiveNotices =
        $previousNotices[
            $archiveYear
        ];
}


/* =========================================================
   TOTAL
========================================================= */

$totalShown =
    count($filtered);


/* =========================================================
   NOTIFICATION INITIAL DATA
========================================================= */

$initialNotificationData =
    array();

foreach (
    $allNotices as $row
) {

    $notificationData = array(

        "id" =>
            isset($row["id"])
            ? (string)$row["id"]
            : "",

        "title" =>
            isset($row["title"])
            ? $row["title"]
            : "",

        "category" =>
            isset($row["category"])
            ? $row["category"]
            : "",

        "department" =>
            isset($row["department"])
            ? $row["department"]
            : "",

        "faculty_name" =>
            isset($row["faculty_name"])
            ? $row["faculty_name"]
            : "",

        "study_year" =>
            isset($row["study_year"])
            ? $row["study_year"]
            : "",

        "target_year" =>
            isset($row["target_year"])
            ? $row["target_year"]
            : "",

        "semester" =>
            isset($row["semester"])
            ? $row["semester"]
            : "",

        "deadline" =>
            isset($row["deadline"])
            ? $row["deadline"]
            : "",

        "upload_time" =>
            isset($row["upload_time"])
            ? $row["upload_time"]
            : "",

        "updated_at" =>
            isset($row["updated_at"])
            ? $row["updated_at"]
            : "",

        "description" =>
            isset($row["description"])
            ? $row["description"]
            : "",

        "content" =>
            isset($row["content"])
            ? $row["content"]
            : "",

        "notice" =>
            isset($row["notice"])
            ? $row["notice"]
            : "",

        "file_name" =>
            isset($row["file_name"])
            ? $row["file_name"]
            : ""
    );

    $notificationData[
        "signature"
    ] =
        hash(
            "sha256",
            json_encode(
                $notificationData,
                JSON_UNESCAPED_UNICODE
            )
        );

    $initialNotificationData[] =
        $notificationData;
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

<title>
GSSSIETW Digital Notice Board
</title>


<style>

/* =========================================================
   BASIC
========================================================= */

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #fff8fb;

    color: #171717;
}

a {
    text-decoration: none;
    color: inherit;
}


/* =========================================================
   HEADER
========================================================= */

.header {

    background:
        linear-gradient(
            135deg,
            #d50062,
            #a90052
        );

    color: white;

    padding: 18px 28px;
}

.header-inner {

    max-width: 1400px;

    margin: auto;

    display: flex;

    align-items: center;

    justify-content:
        space-between;

    gap: 20px;
}

.brand {

    display: flex;

    align-items: center;

    gap: 16px;
}

.logo {

    width: 76px;
    height: 76px;

    border: 3px solid white;

    border-radius: 50%;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 28px;

    font-weight: bold;

    background:
        rgba(
            255,
            255,
            255,
            0.15
        );
}

.brand h1 {

    margin: 0;

    font-size: 30px;

    line-height: 1.08;
}

.brand p {

    margin: 8px 0 0;

    font-size: 14px;
}

.header-right {

    text-align: right;

    min-width: 310px;
}

.faculty-btn {

    display: inline-block;

    margin-top: 10px;

    background: white;

    color: #b40057;

    padding: 11px 20px;

    border-radius: 10px;

    font-weight: bold;
}

.live {

    color: white;

    margin-top: 8px;

    font-size: 14px;
}

.live-dot {

    color: #2ecc71;

    font-size: 20px;

    vertical-align: middle;
}


/* =========================================================
   NOTIFICATION BELL
========================================================= */

.notification-area {

    display: inline-flex;

    align-items: center;

    gap: 12px;

    vertical-align: middle;
}

.notification-wrapper {

    position: relative;

    display: inline-block;
}

.notification-bell {

    width: 50px;
    height: 50px;

    border: none;

    border-radius: 50%;

    background: white;

    cursor: pointer;

    font-size: 27px;

    display: flex;

    align-items: center;

    justify-content: center;

    box-shadow:
        0 2px 8px
        rgba(
            0,
            0,
            0,
            0.15
        );

    position: relative;

    transition: 0.15s;
}

.notification-bell:hover {

    transform:
        translateY(-2px);

    box-shadow:
        0 4px 12px
        rgba(
            0,
            0,
            0,
            0.20
        );
}

.notification-badge {

    position: absolute;

    top: -5px;
    right: -5px;

    min-width: 22px;
    height: 22px;

    padding: 0 6px;

    border-radius: 20px;

    background: #e51b23;

    color: white;

    border: 2px solid white;

    font-size: 11px;

    font-weight: bold;

    display: flex;

    align-items: center;

    justify-content: center;

    z-index: 10;
}

.notification-badge.hidden {
    display: none;
}


/* =========================================================
   NOTIFICATION PANEL
========================================================= */

.notification-panel {

    display: none;

    position: absolute;

    top: 60px;
    right: 0;

    width: 390px;

    max-width:
        calc(100vw - 25px);

    background: white;

    color: #222;

    border-radius: 13px;

    box-shadow:
        0 8px 30px
        rgba(
            0,
            0,
            0,
            0.20
        );

    border:
        1px solid #eadfe5;

    overflow: hidden;

    z-index: 9999;

    text-align: left;
}

.notification-panel.show {
    display: block;
}

.notification-panel-head {

    background: #fff0f6;

    color: #c00059;

    padding: 15px 17px;

    font-size: 16px;

    font-weight: bold;

    border-bottom:
        1px solid #eadfe5;
}

.notification-list {

    max-height: 420px;

    overflow-y: auto;
}

.notification-item {

    display: block;

    padding: 13px 16px;

    border-bottom:
        1px solid #eee;

    background: white;

    transition: 0.15s;
}

.notification-item:hover {

    background: #fff8fb;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-item-title {

    font-weight: bold;

    color: #222;

    font-size: 14px;

    line-height: 1.35;

    margin-bottom: 6px;
}

.notification-item-meta {

    color: #666;

    font-size: 11px;

    line-height: 1.6;
}

.notification-type {

    display: inline-block;

    padding: 3px 7px;

    border-radius: 6px;

    background: #fff0f6;

    color: #c00059;

    font-size: 10px;

    font-weight: bold;

    margin-bottom: 5px;
}

.notification-empty {

    padding: 25px 15px;

    text-align: center;

    color: #777;

    font-size: 13px;
}

.notification-new-label {

    float: right;

    color: #2f9e44;

    font-size: 10px;

    font-weight: bold;
}


/* =========================================================
   CONTAINER
========================================================= */

.container {

    max-width: 1400px;

    margin: 14px auto;

    padding: 0 20px;
}


/* =========================================================
   CARD
========================================================= */

.card {

    background: white;

    border:
        1px solid #eadfe5;

    border-radius: 12px;

    box-shadow:
        0 2px 8px
        rgba(
            60,
            20,
            40,
            0.07
        );

    padding: 16px;

    margin-bottom: 16px;
}


/* =========================================================
   SEARCH
========================================================= */

.search-row {

    display: flex;

    gap: 10px;
}

.search-row input {

    flex: 1;

    padding: 14px;

    border:
        1px solid #d9d1d6;

    border-radius: 9px;

    font-size: 15px;

    min-width: 0;
}

.search-btn {

    border: 0;

    background: #d50062;

    color: white;

    border-radius: 9px;

    padding: 0 24px;

    font-weight: bold;

    font-size: 15px;

    cursor: pointer;
}

.clear-btn {

    display: flex;

    align-items: center;

    justify-content: center;

    background: #777;

    color: white;

    padding: 0 18px;

    border-radius: 9px;

    font-weight: bold;

    font-size: 14px;
}

.tip {

    font-size: 13px;

    margin-top: 12px;

    color: #555;

    line-height: 1.5;
}


/* =========================================================
   FILTERS
========================================================= */

.filter-title {

    font-size: 14px;

    font-weight: bold;

    color: #b40057;

    margin-top: 16px;

    margin-bottom: 8px;
}

.filter-row {

    display: flex;

    flex-wrap: wrap;

    gap: 8px;
}

.filter-link {

    display: inline-block;

    padding: 8px 12px;

    border-radius: 8px;

    background: #fff0f6;

    color: #b40057;

    border:
        1px solid #f0d0df;

    font-size: 12px;

    font-weight: bold;
}

.filter-link:hover {

    background: #d50062;

    color: white;
}

.filter-link.active {

    background: #d50062;

    color: white;

    border-color: #d50062;
}


/* =========================================================
   SECTION HEAD
========================================================= */

.section-head {

    display: flex;

    align-items: center;

    justify-content:
        space-between;

    gap: 12px;

    margin-bottom: 12px;
}

.section-head h2 {

    font-size: 17px;

    margin: 0;
}

.section-head a {

    color: #c4005b;

    font-weight: bold;

    font-size: 13px;
}


/* =========================================================
   DEADLINES
========================================================= */

.deadline-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 12px;
}

.deadline-card {

    border:
        1px solid #ddd;

    border-radius: 10px;

    padding: 13px;

    min-width: 0;
}

.deadline-card.urgent {

    background: #fff5f5;

    border-color: #f1b8b8;
}

.deadline-card.soon {

    background: #fffaf0;

    border-color: #efd89d;
}

.deadline-card.new {

    background: #f5fff7;

    border-color: #c6dfca;
}

.badge {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 7px;

    font-size: 12px;

    font-weight: bold;

    margin-bottom: 7px;
}

.urgent .badge {

    background: #e51b23;

    color: white;
}

.soon .badge {

    background: #f3a600;

    color: white;
}

.new .badge {

    background: #2f9e44;

    color: white;
}

.deadline-title {

    font-weight: bold;

    line-height: 1.35;

    margin-bottom: 5px;
}

.meta {

    font-size: 12px;

    color: #555;

    margin-top: 7px;

    line-height: 1.4;
}

.days {

    display: inline-block;

    margin-top: 9px;

    padding: 5px 8px;

    border-radius: 7px;

    font-size: 12px;

    font-weight: bold;

    background: #eee;
}

.urgent .days {

    background: #e51b23;

    color: white;
}

.soon .days {

    background: #f3a600;

    color: white;
}

.new .days {

    background: #2f9e44;

    color: white;
}

.upcoming-view {

    display: inline-block;

    margin-top: 10px;

    background: #fff0f6;

    color: #c00059;

    padding: 7px 11px;

    border-radius: 7px;

    font-size: 12px;

    font-weight: bold;
}


/* =========================================================
   CATEGORY
========================================================= */

.category-grid {

    display: grid;

    grid-template-columns:
        repeat(8, 1fr);

    gap: 10px;
}

.cat {

    border:
        1px solid #ddd;

    border-radius: 9px;

    padding: 12px 6px;

    text-align: center;

    min-height: 105px;

    display: flex;

    flex-direction: column;

    justify-content: center;

    gap: 6px;

    transition: 0.15s;
}

.cat:hover {

    transform:
        translateY(-2px);
}

.cat .icon {

    font-size: 27px;
}

.cat .name {

    font-weight: bold;

    font-size: 14px;
}

.cat .count {

    font-size: 20px;

    font-weight: bold;
}

.cat.placement {

    background: #f3f7ff;

    border-color: #cddbf4;
}

.cat.scholarship {

    background: #f3fbf2;

    border-color: #d0e5cc;
}

.cat.exams {

    background: #faf3ff;

    border-color: #e4d2ef;
}

.cat.hackathon {

    background: #fff9ed;

    border-color: #f0dfbd;
}

.cat.events {

    background: #effbfb;

    border-color: #cfe7e7;
}

.cat.workshops {

    background: #f2f6ff;

    border-color: #cedaf0;
}

.cat.circulars {

    background: #fbf6ef;

    border-color: #e6d8c9;
}

.cat.holidays {

    background: #fff1f7;

    border-color: #eccddc;
}

.cat.active {

    outline:
        3px solid #d50062;
}


/* =========================================================
   TABLE
========================================================= */

.table-wrap {

    overflow-x: auto;
}

table {

    width: 100%;

    border-collapse: collapse;

    min-width: 950px;
}

th {

    background: #fff0f6;

    padding: 11px;

    text-align: left;

    font-size: 13px;

    border-bottom:
        2px solid #e8d4df;
}

td {

    padding: 11px;

    border-bottom:
        1px solid #eee;

    font-size: 13px;

    vertical-align: middle;
}

tr:hover {

    background: #fff9fc;
}


/* =========================================================
   PILLS
========================================================= */

.pill {

    display: inline-block;

    padding: 5px 9px;

    border-radius: 7px;

    font-weight: bold;

    font-size: 12px;
}

.pill.placement {

    color: #1454a4;

    background: #eaf1ff;
}

.pill.scholarship {

    color: #287a31;

    background: #edf8ed;
}

.pill.exams {

    color: #7134a6;

    background: #f5edfb;
}

.pill.hackathon {

    color: #c87800;

    background: #fff4dd;
}

.pill.events {

    color: #167b80;

    background: #e9f8f8;
}

.pill.workshops {

    color: #2453a0;

    background: #edf2ff;
}

.pill.circulars {

    color: #71451f;

    background: #f7efe7;
}

.pill.holidays {

    color: #bd1764;

    background: #fff0f6;
}


/* =========================================================
   STATUS
========================================================= */

.status {

    font-weight: bold;

    white-space: nowrap;
}

.status-dot {

    display: inline-block;

    width: 10px;
    height: 10px;

    border-radius: 50%;

    margin-right: 5px;
}

.status.urgent {

    color: #d71920;
}

.status.urgent .status-dot {

    background: #e51b23;
}

.status.soon {

    color: #d68a00;
}

.status.soon .status-dot {

    background: #f3a600;
}

.status.new {

    color: #2f8e43;
}

.status.new .status-dot {

    background: #2f9e44;
}

.status.expired {

    color: #777;
}

.status.expired .status-dot {

    background: #777;
}


/* =========================================================
   VIEW BUTTON
========================================================= */

.view-btn {

    display: inline-block;

    padding: 7px 12px;

    border-radius: 7px;

    color: #c00059;

    background: #fff0f6;

    font-weight: bold;

    font-size: 12px;
}

.view-btn:hover {

    background: #d50062;

    color: white;
}


/* =========================================================
   ARCHIVE
========================================================= */

.archive-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 14px;

    margin-top: 10px;
}

.archive-card {

    border:
        1px solid #eadfe5;

    border-radius: 12px;

    padding: 18px;

    background:
        linear-gradient(
            135deg,
            #fff8fb,
            #ffffff
        );

    text-align: center;

    transition: 0.15s;
}

.archive-card:hover {

    transform:
        translateY(-3px);

    box-shadow:
        0 4px 12px
        rgba(
            60,
            20,
            40,
            0.10
        );
}

.archive-card.active {

    border:
        2px solid #d50062;
}

.archive-year {

    font-size: 26px;

    font-weight: bold;

    color: #b40057;

    margin-bottom: 8px;
}

.archive-count {

    font-size: 14px;

    color: #555;

    margin-bottom: 13px;
}

.archive-view {

    display: inline-block;

    background: #d50062;

    color: white;

    padding: 8px 18px;

    border-radius: 8px;

    font-size: 12px;

    font-weight: bold;
}

.archive-view:hover {

    background: #a90052;
}

.archive-notice-card {

    margin-top: 18px;

    border:
        1px solid #eadfe5;

    border-radius: 10px;

    overflow: hidden;
}

.archive-notice-head {

    background: #fff0f6;

    color: #b40057;

    padding: 13px 15px;

    display: flex;

    justify-content:
        space-between;

    align-items: center;

    gap: 10px;

    font-weight: bold;
}

.archive-notice-body {

    overflow-x: auto;
}

.archive-table {

    min-width: 950px;

    margin: 0;
}

.archive-table th {

    background: #fff8fb;
}


/* =========================================================
   EMPTY
========================================================= */

.empty {

    padding: 30px;

    text-align: center;

    color: #777;
}


/* =========================================================
   FOOTER
========================================================= */

.footer {

    background: #c9005d;

    color: white;

    padding: 14px 20px;

    display: flex;

    justify-content:
        space-between;

    gap: 15px;

    font-size: 13px;

    margin-top: 20px;
}


/* =========================================================
   TABLET
========================================================= */

@media(max-width:900px) {

    .header-inner {

        align-items:
            flex-start;
    }

    .brand h1 {

        font-size: 24px;
    }

    .logo {

        width: 62px;
        height: 62px;

        font-size: 22px;
    }

    .deadline-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .category-grid {

        grid-template-columns:
            repeat(4, 1fr);
    }

    .archive-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }
}


/* =========================================================
   MOBILE
========================================================= */

@media(max-width:600px) {

    .header {

        padding: 14px;
    }

    .header-inner {

        display: block;
    }

    .brand {

        gap: 10px;
    }

    .logo {

        width: 52px;
        height: 52px;

        font-size: 19px;

        flex-shrink: 0;
    }

    .brand h1 {

        font-size: 19px;
    }

    .brand p {

        font-size: 11px;

        margin-top: 5px;
    }

    .header-right {

        text-align: left;

        margin-top: 10px;

        min-width: 0;
    }

    .notification-panel {

        position: fixed;

        top: 75px;

        right: 10px;

        left: 10px;

        width: auto;

        max-width: none;
    }

    .container {

        padding: 0 10px;
    }

    .card {

        padding: 12px;
    }

    .search-row {

        display: block;
    }

    .search-btn {

        width: 100%;

        padding: 12px;

        margin-top: 8px;
    }

    .clear-btn {

        width: 100%;

        padding: 12px;

        margin-top: 8px;
    }

    .deadline-grid {

        grid-template-columns:
            1fr;
    }

    .category-grid {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .archive-grid {

        grid-template-columns:
            1fr;
    }

    .section-head {

        align-items:
            flex-start;

        flex-direction:
            column;
    }

    .footer {

        flex-direction:
            column;

        text-align: center;
    }
}

</style>

</head>


<body>


<!-- =========================================================
     HEADER
========================================================= -->

<header class="header">

<div class="header-inner">


<div class="brand">

<div class="logo">
G
</div>

<div>

<h1>
GSSSIETW, MYSORE
<br>
DIGITAL NOTICE BOARD
</h1>

<p>
Real-time Updates
&nbsp;•&nbsp;
Stay Informed
&nbsp;•&nbsp;
Never Miss Important Notices
</p>

</div>

</div>


<div class="header-right">

<div>

📅
<?php echo date("l, d M Y"); ?>

&nbsp;|&nbsp;

<?php echo date("h:i A"); ?>

</div>


<div class="live">

<span class="live-dot">
●
</span>

Live

</div>


<div class="notification-area">


<div
    class="notification-wrapper"
    id="notificationWrapper"
>

<button
    type="button"
    class="notification-bell"
    id="notificationBell"
    aria-label="Notifications"
>

🔔

<span
    class="notification-badge hidden"
    id="notificationBadge"
>
0
</span>

</button>


<div
    class="notification-panel"
    id="notificationPanel"
>

<div
    class="notification-panel-head"
>
🔔 New Notifications
</div>


<div
    class="notification-list"
    id="notificationList"
>

<div class="notification-empty">
No new notifications
</div>

</div>

</div>

</div>
</div>

</div>

</div>

</header>


<!-- =========================================================
     MAIN
========================================================= -->

<div class="container">


<!-- =========================================================
     SEARCH
========================================================= -->

<div class="card">

<form
    method="GET"
    action="index.php"
>

<div class="search-row">

<input
    type="text"
    name="q"
    value="<?php echo e($q); ?>"
    placeholder="Search notice, placement, exam, CSE, AI&ML, faculty, department..."
>

<button
    type="submit"
    class="search-btn"
>
🔍 Search
</button>


<?php if (
    $q !== "" ||
    $selectedCategory !== "" ||
    $selectedYear !== "" ||
    $selectedSemester !== "" ||
    $selectedDepartment !== "" ||
    $selectedScholarship !== ""
) { ?>

<a
    href="index.php"
    class="clear-btn"
>
✕ Clear
</a>

<?php } ?>

</div>

</form>


<div class="tip">

💡 Smart Search:

<b>p</b> = Placement,

<b>s</b> = Scholarship,

<b>e</b> = Exams,

<b>h</b> = Hackathon.

You can also search

<b>CSE</b>,

<b>AI&ML</b>,

department,

faculty name,

year,

semester

or notice keywords.

</div>


<!-- =========================================================
     EXAM FILTERS
========================================================= -->

<?php if (
    $selectedCategory === "Exams" ||
    $selectedYear !== "" ||
    $selectedSemester !== "" ||
    $selectedDepartment !== ""
) { ?>

<div class="filter-title">
📄 EXAM FILTERS
</div>


<div class="filter-row">

<a
    href="index.php?category=Exams"
    class="filter-link <?php

    echo (
        $selectedCategory === "Exams" &&
        $selectedYear === "" &&
        $selectedSemester === "" &&
        $selectedDepartment === ""
    )
    ? "active"
    : "";

?>"
>
All Exams
</a>


<?php foreach (
    $examYears as $year
) { ?>

<a
    href="index.php?category=Exams&year=<?php echo urlencode($year); ?>"
    class="filter-link <?php

    echo
        $selectedYear === $year
        ? "active"
        : "";

?>"
>
<?php echo e($year); ?>
</a>

<?php } ?>

</div>


<div class="filter-title">
📚 Semester
</div>


<div class="filter-row">

<?php foreach (
    $semesters as $sem
) { ?>

<a
    href="index.php?category=Exams&semester=<?php echo urlencode($sem); ?>"
    class="filter-link <?php

    echo
        $selectedSemester === $sem
        ? "active"
        : "";

?>"
>
<?php echo e($sem); ?>
</a>

<?php } ?>

</div>


<div class="filter-title">
🏫 Department
</div>


<div class="filter-row">

<?php foreach (
    $departments as $dept
) { ?>

<a
    href="index.php?category=Exams&department=<?php echo urlencode($dept); ?>"
    class="filter-link <?php

    echo
        $selectedDepartment === $dept
        ? "active"
        : "";

?>"
>
<?php echo e($dept); ?>
</a>

<?php } ?>

</div>

<?php } ?>


<!-- =========================================================
     SCHOLARSHIP FILTERS
========================================================= -->

<?php if (
    $selectedCategory === "Scholarship" ||
    $selectedScholarship !== ""
) { ?>

<div class="filter-title">
🎓 SCHOLARSHIP CATEGORY
</div>


<div class="filter-row">

<a
    href="index.php?category=Scholarship"
    class="filter-link <?php

    echo (
        $selectedCategory === "Scholarship" &&
        $selectedScholarship === ""
    )
    ? "active"
    : "";

?>"
>
All Scholarships
</a>


<?php foreach (
    $scholarshipCategories
    as $scholarship
) { ?>

<a
    href="index.php?category=Scholarship&scholarship=<?php echo urlencode($scholarship); ?>"
    class="filter-link <?php

    echo
        $selectedScholarship ===
        $scholarship
        ? "active"
        : "";

?>"
>
<?php echo e($scholarship); ?>
</a>

<?php } ?>

</div>

<?php } ?>

</div>


<!-- =========================================================
     UPCOMING DEADLINES
========================================================= -->

<div class="card">

<div class="section-head">

<h2>
🔔 UPCOMING DEADLINES
</h2>

<a href="index.php">
View All →
</a>

</div>


<?php if (
    count($upcoming) > 0
) { ?>

<div class="deadline-grid">

<?php foreach (
    $upcoming as $notice
) {

$days =
    intval(
        $notice["_days"]
    );


if ($days == 0) {

    $class = "urgent";
    $label = "TODAY";

} elseif ($days <= 3) {

    $class = "urgent";
    $label = "URGENT";

} elseif ($days <= 7) {

    $class = "soon";
    $label = "SOON";

} else {

    $class = "new";
    $label = "UPCOMING";
}


$title =
    !empty($notice["title"])
    ? $notice["title"]
    : (
        isset($notice["category"])
        ? $notice["category"] .
          " Notice"
        : "Notice"
    );


$category =
    isset($notice["category"])
    ? trim(
        $notice["category"]
    )
    : "";


$faculty =
    isset($notice["faculty_name"])
    ? trim(
        $notice["faculty_name"]
    )
    : "";


/*
   IMPORTANT:
   department = NOTICE FOR DEPARTMENT

   faculty_department is NOT used here.
*/

$noticeForDepartment =
    isset($notice["department"])
    ? trim(
        $notice["department"]
    )
    : "";


$file =
    isset($notice["file_name"])
    ? file_url(
        $notice["file_name"]
    )
    : "";

?>

<div
    class="deadline-card <?php echo e($class); ?>"
>


<span class="badge">
<?php echo e($label); ?>
</span>


<div class="deadline-title">
<?php echo e($title); ?>
</div>


<div class="meta">
📂
<?php echo e($category); ?>
</div>


<?php if (
    $noticeForDepartment !== ""
) { ?>

<div class="meta">

🏫 Notice For:
<?php echo e(
    $noticeForDepartment
); ?>

</div>

<?php } ?>


<?php if (
    $faculty !== ""
) { ?>

<div class="meta">

👤
<?php echo e($faculty); ?>

</div>

<?php } ?>


<div class="meta">

📅

<?php

echo date(
    "d M Y",
    strtotime(
        $notice["deadline"]
    )
);

?>

</div>


<div class="days">

<?php

if ($days == 0) {

    echo "Today";

} else {

    echo $days .
        " day" .
        (
            $days == 1
            ? ""
            : "s"
        ) .
        " left";
}

?>

</div>


<?php if (
    $file !== ""
) { ?>

<br>

<a
    href="<?php echo e($file); ?>"
    target="_blank"
    class="upcoming-view"
>
👁 View File
</a>

<?php } ?>


</div>

<?php } ?>

</div>

<?php } else { ?>

<div class="empty">

🎉 No upcoming deadlines.

</div>

<?php } ?>

</div>


<!-- =========================================================
     BROWSE BY CATEGORY
========================================================= -->

<div class="card">

<div class="section-head">

<h2>
📚 BROWSE BY CATEGORY
</h2>

</div>


<div class="category-grid">

<?php foreach (
    $categories
    as $cat => $icon
) {

$class =
    $category_classes[
        $cat
    ];

$active =
    strcasecmp(
        $selectedCategory,
        $cat
    ) === 0
    ? "active"
    : "";

?>

<a
    href="index.php?category=<?php echo urlencode($cat); ?>"
    class="cat <?php echo e($class); ?> <?php echo e($active); ?>"
>

<div class="icon">
<?php echo $icon; ?>
</div>

<div class="name">
<?php echo e($cat); ?>
</div>

<div class="count">
<?php echo $counts[$cat]; ?>
</div>

</a>

<?php } ?>

</div>

</div>


<!-- =========================================================
     CURRENT FILTER
========================================================= -->

<?php if (
    $selectedCategory !== "" ||
    $selectedYear !== "" ||
    $selectedSemester !== "" ||
    $selectedDepartment !== "" ||
    $selectedScholarship !== "" ||
    $q !== ""
) { ?>

<div class="card">

<div class="section-head">

<h2>
🔎 Current Filter
</h2>

<a href="index.php">
Clear All ✕
</a>

</div>


<div class="filter-row">


<?php if (
    $q !== ""
) { ?>

<span class="filter-link active">
Search:
<?php echo e($q); ?>
</span>

<?php } ?>


<?php if (
    $selectedCategory !== ""
) { ?>

<span class="filter-link active">
Category:
<?php echo e(
    $selectedCategory
); ?>
</span>

<?php } ?>


<?php if (
    $selectedYear !== ""
) { ?>

<span class="filter-link active">
Year:
<?php echo e(
    $selectedYear
); ?>
</span>

<?php } ?>


<?php if (
    $selectedSemester !== ""
) { ?>

<span class="filter-link active">
Semester:
<?php echo e(
    $selectedSemester
); ?>
</span>

<?php } ?>


<?php if (
    $selectedDepartment !== ""
) { ?>

<span class="filter-link active">
Department:
<?php echo e(
    $selectedDepartment
); ?>
</span>

<?php } ?>


<?php if (
    $selectedScholarship !== ""
) { ?>

<span class="filter-link active">
Scholarship:
<?php echo e(
    $selectedScholarship
); ?>
</span>

<?php } ?>


</div>

</div>

<?php } ?>


<!-- =========================================================
     LATEST NOTICES
========================================================= -->

<div class="card">

<div class="section-head">

<h2>
📢 LATEST NOTICES
</h2>

<span>

Total:

<b>
<?php echo $totalShown; ?>
</b>

</span>

</div>


<?php if (
    count($filtered) > 0
) { ?>

<div class="table-wrap">

<table>

<thead>

<tr>

<th>#</th>

<th>Notice</th>

<th>Category</th>

<th>Department</th>

<th>Year</th>

<th>Semester</th>

<th>Scholarship</th>

<th>Deadline</th>

<th>Status</th>

<th>File</th>

</tr>

</thead>


<tbody>

<?php

$number = 1;

foreach (
    $filtered as $notice
) {

$category =
    isset($notice["category"])
    ? trim(
        $notice["category"]
    )
    : "";


$class =
    isset(
        $category_classes[
            $category
        ]
    )
    ? $category_classes[
        $category
    ]
    : "";


$title =
    !empty($notice["title"])
    ? $notice["title"]
    : $category .
      " Notice";


$department =
    isset($notice["department"])
    ? trim(
        $notice["department"]
    )
    : "";


/*
   FACULTY DEPARTMENT
*/

$facultyDepartment = "";

if (
    isset(
        $notice[
            "faculty_department"
        ]
    ) &&
    trim(
        $notice[
            "faculty_department"
        ]
    ) !== ""
) {

    $facultyDepartment =
        trim(
            $notice[
                "faculty_department"
            ]
        );

} elseif (
    isset(
        $notice[
            "faculty_dept"
        ]
    ) &&
    trim(
        $notice[
            "faculty_dept"
        ]
    ) !== ""
) {

    $facultyDepartment =
        trim(
            $notice[
                "faculty_dept"
            ]
        );

} elseif (
    isset(
        $notice[
            "faculty_department_name"
        ]
    ) &&
    trim(
        $notice[
            "faculty_department_name"
        ]
    ) !== ""
) {

    $facultyDepartment =
        trim(
            $notice[
                "faculty_department_name"
            ]
        );
}


$studyYear = "";

if (
    isset(
        $notice["study_year"]
    ) &&
    trim(
        $notice["study_year"]
    ) !== ""
) {

    $studyYear =
        trim(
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

    $studyYear =
        trim(
            $notice["target_year"]
        );
}


$semester =
    isset($notice["semester"])
    ? trim(
        $notice["semester"]
    )
    : "";


$scholarship =
    isset(
        $notice[
            "scholarship_category"
        ]
    )
    ? trim(
        $notice[
            "scholarship_category"
        ]
    )
    : "";


$file =
    isset($notice["file_name"])
    ? file_url(
        $notice["file_name"]
    )
    : "";


/* STATUS */

$status = "NEW";

$statusClass = "new";

if (
    !empty(
        $notice["deadline"]
    )
) {

    $deadline =
        DateTime::createFromFormat(
            "Y-m-d",
            $notice["deadline"]
        );

    if ($deadline) {

        $days =
            (int)$today
            ->diff($deadline)
            ->format("%r%a");

        if ($days < 0) {

            $status = "EXPIRED";

            $statusClass =
                "expired";

        } elseif (
            $days == 0
        ) {

            $status = "TODAY";

            $statusClass =
                "urgent";

        } elseif (
            $days <= 3
        ) {

            $status = "URGENT";

            $statusClass =
                "urgent";

        } elseif (
            $days <= 7
        ) {

            $status = "SOON";

            $statusClass =
                "soon";
        }
    }
}

?>

<tr>


<td>
<?php echo $number++; ?>
</td>


<td>

<strong>
<?php echo e($title); ?>
</strong>


<?php if (
    !empty(
        $notice[
            "faculty_name"
        ]
    )
) { ?>

<div
style="
font-size:11px;
color:#777;
margin-top:4px;
"
>

By:

<?php echo e(
    $notice[
        "faculty_name"
    ]
); ?>

</div>


<?php if (
    $facultyDepartment !== ""
) { ?>

<div
style="
font-size:11px;
color:#777;
margin-top:2px;
"
>

🏫

<?php echo e(
    $facultyDepartment
); ?>

</div>

<?php } ?>


<?php if (
    !empty(
        $notice[
            "upload_time"
        ]
    )
) { ?>

<div
style="
font-size:11px;
color:#777;
margin-top:2px;
"
>

🕒 Published:

<?php

$publishedTime =
    strtotime(
        $notice[
            "upload_time"
        ]
    );

if (
    $publishedTime !== false
) {

    echo e(
        date(
            "d M Y, h:i A",
            $publishedTime
        )
    );

} else {

    echo e(
        $notice[
            "upload_time"
        ]
    );
}

?>

</div>

<?php } ?>

<?php } ?>

</td>


<td>

<span
class="pill <?php echo e($class); ?>"
>

<?php echo e(
    $category
); ?>

</span>

</td>


<td>

<?php

echo $department !== ""
    ? e($department)
    : "—";

?>

</td>


<td>

<?php

echo $studyYear !== ""
    ? e($studyYear)
    : "—";

?>

</td>


<td>

<?php

echo $semester !== ""
    ? e($semester)
    : "—";

?>

</td>


<td>

<?php

echo $scholarship !== ""
    ? e($scholarship)
    : "—";

?>

</td>


<td>

<?php

if (
    !empty(
        $notice["deadline"]
    )
) {

    echo date(
        "d M Y",
        strtotime(
            $notice["deadline"]
        )
    );

} else {

    echo "—";
}

?>

</td>


<td>

<span
class="status <?php echo e($statusClass); ?>"
>

<span
class="status-dot"
></span>

<?php echo e($status); ?>

</span>

</td>


<td>

<?php if (
    $file !== ""
) { ?>

<a
    href="<?php echo e($file); ?>"
    target="_blank"
    class="view-btn"
>
👁 View
</a>

<?php } else { ?>

—

<?php } ?>

</td>


</tr>

<?php } ?>

</tbody>

</table>

</div>


<?php } else { ?>

<div class="empty">

📭 No notices found.

<br><br>

Try another keyword,
department,
category
or year.

</div>

<?php } ?>

</div>


<!-- =========================================================
     PREVIOUS YEAR NOTICES
========================================================= -->

<div class="card">

<div class="section-head">

<h2>
📚 PREVIOUS YEAR NOTICES
</h2>

<span>
Year-wise Archive
</span>

</div>


<?php if (
    count($previousNotices) > 0
) { ?>

<div class="archive-grid">

<?php foreach (
    $previousNotices
    as $year =>
    $yearNotices
) { ?>

<div
class="archive-card <?php

echo (
    $archiveYear ===
    (string)$year
)
? "active"
: "";

?>"
>

<div class="archive-year">

📅

<?php echo e($year); ?>

</div>


<div class="archive-count">

Total Notices:

<strong>

<?php

echo count(
    $yearNotices
);

?>

</strong>

</div>


<a
href="index.php?archive_year=<?php echo urlencode($year); ?>#archive-details"
class="archive-view"
>
👁 View Notices
</a>

</div>

<?php } ?>

</div>


<?php if (
    $archiveYear !== ""
) { ?>


<?php if (
    count(
        $selectedArchiveNotices
    ) > 0
) { ?>

<div
class="archive-notice-card"
id="archive-details"
>

<div class="archive-notice-head">

<span>

📅

<?php echo e(
    $archiveYear
); ?>

NOTICES

</span>

<span>

Total:

<?php echo count(
    $selectedArchiveNotices
); ?>

</span>

</div>


<div class="archive-notice-body">

<table class="archive-table">

<thead>

<tr>

<th>#</th>

<th>Notice</th>

<th>Category</th>

<th>Department</th>

<th>Year</th>

<th>Semester</th>

<th>Scholarship</th>

<th>Deadline</th>

<th>Uploaded</th>

<th>View</th>

</tr>

</thead>


<tbody>

<?php

$archiveNumber = 1;

foreach (
    $selectedArchiveNotices
    as $oldNotice
) {

$oldTitle =
    !empty(
        $oldNotice["title"]
    )
    ? $oldNotice["title"]
    : (
        isset(
            $oldNotice[
                "category"
            ]
        )
        ? $oldNotice[
            "category"
        ] . " Notice"
        : "Notice"
    );


$oldCategory =
    isset(
        $oldNotice[
            "category"
        ]
    )
    ? trim(
        $oldNotice[
            "category"
        ]
    )
    : "";


$oldDepartment =
    isset(
        $oldNotice[
            "department"
        ]
    )
    ? trim(
        $oldNotice[
            "department"
        ]
    )
    : "";


$oldStudyYear = "";

if (
    isset(
        $oldNotice[
            "study_year"
        ]
    ) &&
    trim(
        $oldNotice[
            "study_year"
        ]
    ) !== ""
) {

    $oldStudyYear =
        trim(
            $oldNotice[
                "study_year"
            ]
        );

} elseif (
    isset(
        $oldNotice[
            "target_year"
        ]
    ) &&
    trim(
        $oldNotice[
            "target_year"
        ]
    ) !== ""
) {

    $oldStudyYear =
        trim(
            $oldNotice[
                "target_year"
            ]
        );
}


$oldSemester =
    isset(
        $oldNotice[
            "semester"
        ]
    )
    ? trim(
        $oldNotice[
            "semester"
        ]
    )
    : "";


$oldScholarship =
    isset(
        $oldNotice[
            "scholarship_category"
        ]
    )
    ? trim(
        $oldNotice[
            "scholarship_category"
        ]
    )
    : "";


$oldFile =
    isset(
        $oldNotice[
            "file_name"
        ]
    )
    ? file_url(
        $oldNotice[
            "file_name"
        ]
    )
    : "";


$oldClass =
    isset(
        $category_classes[
            $oldCategory
        ]
    )
    ? $category_classes[
        $oldCategory
    ]
    : "";

?>

<tr>

<td>

<?php

echo $archiveNumber++;

?>

</td>


<td>

<strong>

<?php echo e(
    $oldTitle
); ?>

</strong>


<?php if (
    !empty(
        $oldNotice[
            "faculty_name"
        ]
    )
) { ?>

<div
style="
font-size:11px;
color:#777;
margin-top:4px;
"
>

By:

<?php echo e(
    $oldNotice[
        "faculty_name"
    ]
); ?>

</div>

<?php } ?>

</td>


<td>

<span
class="pill <?php echo e(
    $oldClass
); ?>"
>

<?php echo e(
    $oldCategory
); ?>

</span>

</td>


<td>

<?php

echo $oldDepartment !== ""
    ? e($oldDepartment)
    : "—";

?>

</td>


<td>

<?php

echo $oldStudyYear !== ""
    ? e($oldStudyYear)
    : "—";

?>

</td>


<td>

<?php

echo $oldSemester !== ""
    ? e($oldSemester)
    : "—";

?>

</td>


<td>

<?php

echo $oldScholarship !== ""
    ? e($oldScholarship)
    : "—";

?>

</td>


<td>

<?php

if (
    !empty(
        $oldNotice[
            "deadline"
        ]
    )
) {

    echo date(
        "d M Y",
        strtotime(
            $oldNotice[
                "deadline"
            ]
        )
    );

} else {

    echo "—";
}

?>

</td>


<td>

<?php

echo !empty(
    $oldNotice[
        "upload_time"
    ]
)

? date(
    "d M Y",
    strtotime(
        $oldNotice[
            "upload_time"
        ]
    )
)

: "—";

?>

</td>


<td>

<?php if (
    $oldFile !== ""
) { ?>

<a
    href="<?php echo e(
        $oldFile
    ); ?>"
    target="_blank"
    class="view-btn"
>
👁 View
</a>

<?php } else { ?>

—

<?php } ?>

</td>

</tr>

<?php } ?>

</tbody>

</table>

</div>

</div>

<?php } ?>

<?php } ?>

<?php } else { ?>

<div class="empty">

📭 No previous year notices available yet.

</div>

<?php } ?>

</div>


</div>


<!-- =========================================================
     FOOTER
========================================================= -->

<footer class="footer">

<div>
© GSSSIETW, Mysore
</div>

<div>
Digital Notice Board
</div>

</footer>


<!-- =========================================================
     NOTIFICATION JAVASCRIPT
========================================================= -->

<script>

const initialNotifications =
<?php

echo json_encode(
    $initialNotificationData,
    JSON_UNESCAPED_UNICODE
);

?>;


const notificationBell =
    document.getElementById(
        "notificationBell"
    );

const notificationBadge =
    document.getElementById(
        "notificationBadge"
    );

const notificationPanel =
    document.getElementById(
        "notificationPanel"
    );

const notificationList =
    document.getElementById(
        "notificationList"
    );

const notificationWrapper =
    document.getElementById(
        "notificationWrapper"
    );


const storageKey =
    "gsssi_etw_notice_notifications_v3";


function getSeenNotifications()
{

    try {

        const saved =
            localStorage.getItem(
                storageKey
            );

        if (!saved) {
            return {};
        }

        return JSON.parse(
            saved
        );

    } catch (error) {

        return {};
    }
}


function saveSeenNotifications(
    data
)
{

    try {

        localStorage.setItem(
            storageKey,
            JSON.stringify(data)
        );

    } catch (error) {

        console.log(
            "Notification storage unavailable."
        );
    }
}


let seenNotifications =
    getSeenNotifications();

let currentNotifications =
    [];

let bellOpened =
    false;


function getNoticeTitle(
    notice
)
{

    if (
        notice.title &&
        String(
            notice.title
        ).trim() !== ""
    ) {

        return String(
            notice.title
        );
    }

    if (
        notice.category &&
        String(
            notice.category
        ).trim() !== ""
    ) {

        return (
            String(
                notice.category
            ) +
            " Notice"
        );
    }

    return "New Notice";
}


function getNoticeDate(
    notice
)
{

    if (
        notice.upload_time
    ) {

        const date =
            new Date(
                notice.upload_time
            );

        if (
            !isNaN(
                date.getTime()
            )
        ) {

            return date.toLocaleDateString(
                "en-GB",
                {
                    day: "2-digit",
                    month: "short",
                    year: "numeric"
                }
            );
        }
    }

    return "";
}


function getNotificationType(
    notice
)
{

    const id =
        String(
            notice.id
        );

    const oldSignature =
        seenNotifications[id];

    if (
        oldSignature &&
        oldSignature !==
        notice.signature
    ) {

        return "UPDATED";
    }

    return "NEW";
}


function findNewNotifications(
    notices
)
{

    const result = [];

    notices.forEach(
        function(notice)
        {

            const id =
                String(
                    notice.id
                );

            const currentSignature =
                notice.signature;

            const oldSignature =
                seenNotifications[id];


            if (
                !oldSignature
            ) {

                result.push(
                    notice
                );

                return;
            }


            if (
                oldSignature !==
                currentSignature
            ) {

                result.push(
                    notice
                );
            }

        }
    );

    return result;
}


function updateBadge(
    notices
)
{

    const newNotices =
        findNewNotifications(
            notices
        );

    if (
        newNotices.length > 0 &&
        !bellOpened
    ) {

        notificationBadge.textContent =
            newNotices.length;

        notificationBadge.classList.remove(
            "hidden"
        );

    } else {

        notificationBadge.classList.add(
            "hidden"
        );
    }
}


function renderNotifications(
    notices,
    showAll = false
)
{

    let displayNotices = [];


    if (showAll) {

        displayNotices =
            notices.slice(
                0,
                15
            );

    } else {

        displayNotices =
            findNewNotifications(
                notices
            );
    }


    if (
        displayNotices.length === 0
    ) {

        notificationList.innerHTML =
        `
        <div class="notification-empty">
            🔔 No new notifications
        </div>
        `;

        return;
    }


    notificationList.innerHTML =
        "";


    displayNotices.forEach(
        function(notice)
        {

            const item =
                document.createElement(
                    "div"
                );

            item.className =
                "notification-item";


            const title =
                getNoticeTitle(
                    notice
                );

            const category =
                notice.category ||
                "Notice";

            const department =
                notice.department ||
                "All Departments";

            const faculty =
                notice.faculty_name ||
                "Faculty";

            const date =
                getNoticeDate(
                    notice
                );

            const type =
                getNotificationType(
                    notice
                );


            let extra = "";


            if (
                notice.semester &&
                notice.semester.trim() !== ""
            ) {

                extra =
                    " • " +
                    notice.semester;
            }


            item.innerHTML =
            `
            <div class="notification-type">
                🔔 ${type}

                <span class="notification-new-label">
                    ${
                        type === "NEW"
                        ? "NEW NOTICE"
                        : "NOTICE UPDATED"
                    }
                </span>
            </div>

            <div class="notification-item-title">
                ${escapeHtml(title)}
            </div>

            <div class="notification-item-meta">

                📂
                ${escapeHtml(category)}

                <br>

                🏫
                ${escapeHtml(department)}
                ${escapeHtml(extra)}

                <br>

                👤
                ${escapeHtml(faculty)}

                ${
                    date
                    ? "<br>📅 " +
                      escapeHtml(date)
                    : ""
                }

            </div>
            `;


            notificationList.appendChild(
                item
            );
        }
    );
}


function escapeHtml(
    value
)
{

    return String(value)

        .replace(
            /&/g,
            "&amp;"
        )

        .replace(
            /</g,
            "&lt;"
        )

        .replace(
            />/g,
            "&gt;"
        )

        .replace(
            /"/g,
            "&quot;"
        )

        .replace(
            /'/g,
            "&#039;"
        );
}


notificationBell.addEventListener(
    "click",
    function(event)
    {

        event.stopPropagation();


        const currentlyNew =
            findNewNotifications(
                currentNotifications
            );


        bellOpened =
            true;


        notificationBadge.classList.add(
            "hidden"
        );


        if (
            currentlyNew.length > 0
        ) {

            renderNotifications(
                currentlyNew,
                true
            );

        } else {

            renderNotifications(
                currentNotifications,
                true
            );
        }


        notificationPanel.classList.toggle(
            "show"
        );


        currentNotifications.forEach(
            function(notice)
            {

                seenNotifications[
                    String(
                        notice.id
                    )
                ] =
                    notice.signature;
            }
        );


        saveSeenNotifications(
            seenNotifications
        );

    }
);


document.addEventListener(
    "click",
    function(event)
    {

        if (
            !notificationWrapper.contains(
                event.target
            )
        ) {

            notificationPanel.classList.remove(
                "show"
            );
        }

    }
);


function processNotifications(
    notices,
    firstLoad = false
)
{

    currentNotifications =
        notices;


    if (firstLoad) {

        updateBadge(
            currentNotifications
        );

        renderNotifications(
            findNewNotifications(
                currentNotifications
            )
        );

        return;
    }


    updateBadge(
        currentNotifications
    );


    if (
        notificationPanel.classList.contains(
            "show"
        )
    ) {

        renderNotifications(
            findNewNotifications(
                currentNotifications
            )
        );
    }
}


processNotifications(
    initialNotifications,
    true
);


async function checkForNotifications()
{

    try {

        const response =
            await fetch(
                "index.php?notification_data=1&_=" +
                Date.now(),
                {
                    cache: "no-store"
                }
            );


        if (!response.ok) {
            return;
        }


        const data =
            await response.json();


        if (
            data.success &&
            Array.isArray(
                data.notices
            )
        ) {

            processNotifications(
                data.notices,
                false
            );
        }

    } catch (error) {

        console.log(
            "Notification check failed."
        );
    }
}


setInterval(
    checkForNotifications,
    20000
);

</script>


</body>

</html>